<?php

namespace Codizium\CocoCore\Controllers\Web;

use Codizium\CocoCore\Controllers\BaseController;
use Codizium\CocoCore\Jobs\SendMembershipStatusJob;
use Codizium\CocoCore\Managers\PaystackManager;
use Codizium\CocoCore\Models\Organization;
use Codizium\CocoCore\Models\User;
use Codizium\CocoCore\Requests\CreateMemberRequest;
use Codizium\CocoCore\Resources\MemberResource;
use Codizium\CocoCore\Resources\UserResource;
use Codizium\CocoCore\Services\MemberService;
use Codizium\Finance\Services\AccountService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Log;

class MemberWebController extends BaseController
{
    protected MemberService $memberService;
    protected PaystackManager  $paystackService;
    protected AccountService $accountService;

    public function __construct(MemberService $memberService, PaystackManager $paystackManager, AccountService $accountService)
    {
        parent::__construct();
        $this->middleware("auth");
        $this->memberService = $memberService;
        $this->paystackService = $paystackManager;
        $this->accountService = $accountService;
    }
    public function index(Organization $org, Request $request)
    {
        $members = MemberResource::collection($org->members)->toArray($request);
        $users = UserResource::collection($org->users)->toArray($request);
        return Inertia::render('member/index', ['members' => $members, 'org' => $org, 'users' => $users]);
    }

    public function store(Organization $org, CreateMemberRequest $request, MemberService $ms)
    {

        DB::beginTransaction();
        try {
            $data = $request->validated();
            $hasVirtualAccount = $org->hasFeature('virtual_accounts');

            if (!$request->user_id) {
                $user = User::create([
                    'email' => $request->email,
                    'name' => $request->first_name . ' ' . $request->last_name,
                    'password' => 'password',
                    'organization_id' => $org->id,
                    'phone' => $request->phone_number
                ]);
                $user->assignRole('member');

                $data['user_id'] = $user->id;
            } else {
                $user = User::findOrFail($request->user_id);
                $user->assignRole('member');
            }

            $acc =  $this->paystackService->createDedicatedAccount([
                "customer" => $data['user_id'],
                "preferred_bank" => "wema-bank",
                ...$data
            ]);

            if ($acc && $acc['status']) {
                $data["account_number"] = $acc['data']['account_number'];
                $data['currency'] = $acc['data']['currency'];
                $data['name'] = $data['first_name'] . ' ' . $data['last_name'];
                $data["account_type"] = "saving";
                $data['is_dedicated'] = true;
                $data['host'] = 'paystack';
                $data['metadata'] = [
                    'bank' => $acc['data']['bank'],
                    'account_name' => $acc['data']['account_name'],
                    'id' => $acc['data']['id'],
                    "currency" => $acc['data']['currency']
                ];
                $account = $this->accountService->create_account($data);
            } else {
                $data['currency'] = "NGN";
                $data['name'] = $data['first_name'] . ' ' . $data['last_name'];
                $data["account_type"] = "saving";
                $account = $this->accountService->create_account($data);
            }

            // $data = array_intersect_key($data, array_flip(['account_number', 'currency', 'name', 'account_type', 'metadata']));

            $member = $this->memberService->create($data);
            $member->account = $account;

            if ($request->hasFile('avatar')) {
                $member->attach($request->file('avatar'), 'avatar');
            }

            DB::commit();

            return $this->response->success($member, 'Member created successfully');
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    public function update(Organization $org, $id, Request $request)
    {
        try {
            $member = $this->memberService->update($id, $request->except(['status']));
            if ($request->hasFile('avatar')) {
                $member->detach('avatar');
                $member->attach($request->file('avatar'), 'avatar');
            }
            return back()->with('success', 'Member updated');
        } catch (\Exception $e) {
            throw $e;
        }
    }

    public function memberRequests(Organization $org, Request $request)
    {
        $members = ($org->member_requests)->toArray();

        return Inertia::render('member/requests', ['requests' => $members]);
    }

    public function approveMembership(Organization $org, Request $request, $id)
    {
        DB::beginTransaction();
        try {
            $newMember = $org->member_requests->findOrFail($id);
            $data = $newMember->toArray();

            if (!$newMember->user_id) {
                $user = User::create([
                    'email' => $newMember->email,
                    'name' => $newMember->first_name . ' ' . $newMember->last_name,
                    'password' => 'password',
                    'organization_id' => $org->id,
                    'phone' => $newMember->phone_number
                ]);
                $user->assignRole('member');

                $data['user_id'] = $user->id;
            } else {
                $user = $newMember->user;
                $data['user_id'] = $user->id;
                $user->assignRole('member');
            }
            $customer = $this->paystackService->createOrUpdateCustomer($data);
            if(!$customer->status){
                Log::error(
                    "Customer creation failed",
                    ['data' => $customer]
                );
                return $this->response->error("error processing membership");
            }
            $acc =  $this->paystackService->createDedicatedAccount([
                "customer" => $customer->data->customer_code,
                "preferred_bank" => "wema-bank",
                "first_name" => $newMember->first_name,
                "last_name" => $newMember->last_name,
                "phone" => $newMember->phone_number,
                "metadata" => [
                    'organization_id' => $org->id,
                    'organization_name' => $org->name
                ]
            ]);

            if (!($acc && $acc->status)) {
                Log::info('Paystack Virtual account failed', ['data' => $acc]);
                return $this->response->error("Failed to approve membership");
            }
            $data["account_number"] = $acc->data->account_number;
                $data['currency'] = $acc->data->currency;
                $data['name'] = $data['first_name'] . ' ' . $data['last_name'];
                $data["account_type"] = "saving";
                $data['is_dedicated'] = true;
                $data['is_default'] = false;
                $data['host'] = 'paystack';
                $data['bank_name']= $acc->data->bank->name;
                $data['metadata'] = [
                    'bank' => $acc->data->bank,
                    'account_name' => $acc->data->account_name,
                    'id' => $acc->data->id,
                    "currency" => $acc->data->currency
                ];
                $account = $this->accountService->create_account($data);

            // $data = array_intersect_key($data, array_flip(['account_number', 'currency', 'name', 'account_type', 'metadata']));

            $data['status'] = 'active';

            $member = $this->memberService->create($data);
            $member->account = $account;
            $newMember->update(['status' => 'approved']);

            // Send membership approved email
            SendMembershipStatusJob::dispatch(
                $user->id,
                $org->name,
                'approved'
            );

            DB::commit();

            return back()->with('success', "Member approved");

            // return $this->response->success($member, 'Member request approved successfully');
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    public function rejectMembership(Organization $org, Request $request, $id)
    {
        $member_request = $org->member_requests->findOrFail($id);
        
        if ($member_request->status === 'rejected') {
            return $this->approveMembership($org, $request, $id);
        }

        $member_request->update(['status' => 'rejected']);

        // Send membership rejected email
        SendMembershipStatusJob::dispatch(
            $member_request->user_id,
            $org->name,
            'rejected'
        );

        return back()->with('success', 'Membership request rejected.');
    }
}
