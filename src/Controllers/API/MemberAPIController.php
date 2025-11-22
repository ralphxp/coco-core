<?php

namespace Codizium\CocoCore\Controllers\API;

use Codizium\CocoCore\Controllers\BaseController;
use Codizium\CocoCore\Managers\PaystackManager;
use Codizium\CocoCore\Models\Member;
use Codizium\CocoCore\Models\Organization;
use Codizium\CocoCore\Requests\CreateMemberRequest;
use Codizium\CocoCore\Services\MemberService;
use Codizium\Finance\Services\AccountService;

class MemberAPIController extends BaseController
{
    protected MemberService $memberService;
    protected PaystackManager  $paystackService;
    protected AccountService $accountService;
    public function __construct(MemberService $memberService, PaystackManager $paystackManager, AccountService $accountService)
    {
        $this->middleware("auth:sanctum");
        $this->memberService = $memberService;
        $this->paystackService = $paystackManager;
        $this->accountService = $accountService;
    }


    public function store(Organization $org, CreateMemberRequest $request)
    {
        $data = $request->validated();
        $acc = $this->paystackService->createDedicatedAccount([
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
        }else{
           $data['currency'] = "NGN";
            $data['name'] = $data['first_name'] . ' ' . $data['last_name'];
            $data["account_type"] = "saving";
            $account = $this->accountService->create_account($data);
        }
        $member = $this->memberService->create($data);
        $member->account = $account;
        if ($request->hasFile('avatar')) {
            $member->attach($request->file('avatar'), 'avatar');
        }
        return $this->sendResponse($member, "Member created successfully");
    }

    public function store_with_user(Organization $org, CreateMemberRequest $request)
    {
        $data = $request->validated();
        $acc = $this->paystackService->createDedicatedAccount([
            "customer" => $data['user_id'],
            "preferred_bank" => "wema-bank"
        ]);

        if ($acc && $acc['status']) {
            $data["account_number"] = $acc['data']['account_number'];
            $data['currency'] = $acc['data']['currency'];
            $data['name'] = $data['first_name'] . ' ' . $data['last_name'];
            $data["account_type"] = "saving";
            $data['metadata'] = [
                'bank' => $acc['data']['bank'],
                'account_name' => $acc['data']['account_name'],
                'id' => $acc['data']['id'],
                "currency" => $acc['data']['currency']
            ];
            $account = $this->accountService->create_account($data);
        }else{
            \Log::error("Error creating Organization member: ".$acc['message']);
            return $this->sendError("Failed to created member");
        }

        $member = $this->memberService->create_with_user($data);
        $member->account = $account;
        if ($request->hasFile('avatar')) {
            $member->attach($request->file('avatar'), 'avatar');
        }
        return $this->sendResponse($member, "Member created successfully");
    }

    public function show(Organization $org, $id)
    {
        $member = $this->memberService->find($id);
        return $this->sendResponse($member, "Member found");
    }

    public function update(Organization $org, $id, CreateMemberRequest $request)
    {
        $member = $this->memberService->update($id, $request->all());
        if ($request->hasFile('avatar')) {
            $member->detach('avatar');
            $member->attach($request->file('avatar'), 'avatar');
        }
        return $this->sendResponse($member, "Member updated successfully");
    }

    public function destroy(Organization $org, $id)
    {
        $this->memberService->delete($id);
        return $this->sendSuccess("Member deleted successfully");
    }
}
