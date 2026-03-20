<?php

namespace Codizium\Core\Controllers\API;

use App\Models\User;
use Codizium\Core\Controllers\BaseController;
use Codizium\Core\Helpers\CoreJsonResponse;
use Codizium\Core\Enums\KycStatus;
use Codizium\Core\Managers\PaystackManager;
use Codizium\Core\Models\KycAuditLog;
use Codizium\Core\Models\Member;
use Codizium\Core\Models\Organization;
use Codizium\Core\Requests\CreateMemberRequest;
use Codizium\Core\Requests\SubmitKycRequest;
use Codizium\Core\Requests\UpdateKycRequest;
use Codizium\Core\Resources\MemberResource;
use Codizium\Core\Scopes\OrganizationScope;
use Codizium\Core\Services\MemberService;
use Codizium\Finance\Services\AccountService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Auth;

class MemberAPIController extends BaseController
{
    protected MemberService $memberService;
    protected PaystackManager  $paystackService;
    protected AccountService $accountService;
    protected CoreJsonResponse $response;

    public function __construct(MemberService $memberService, PaystackManager $paystackManager, AccountService $accountService)
    {
        parent::__construct();
        $this->middleware("auth:sanctum");
        $this->memberService = $memberService;
        $this->paystackService = $paystackManager;
        $this->accountService = $accountService;
        $this->response = new CoreJsonResponse(null, request());
    }

    public function index(Organization $org, Request $request)
    {
        // Ensure we scope to the requested organization even if container org binding differs.
        $members = Member::query()
            ->withoutGlobalScope(OrganizationScope::class)
            ->where('organization_id', $org->id)
            ->orderBy('created_at', 'desc')
            ->get();

        // Return a plain list to keep mobile clients simple (no nested `data.data` wrappers).
        $payload = $members->map(function ($member) {
            return [
                'id' => $member->id,
                'organization_id' => $member->organization_id,
                'first_name' => $member->first_name,
                'last_name' => $member->last_name,
                'email' => $member->email,
                'phone_number' => $member->phone_number,
            ];
        })->values();

        return $this->response->success($payload, "Members retrieved successfully");
    }

    /**
     * Update current user's member profile
     */
    public function updateMyProfile(Request $request): JsonResponse
    {
        try {
            $user = $request->user();
            
            if (!$user) {
                return $this->response->unauthorized('User not authenticated');
            }

            $member = $user->member;
            
            if (!$member) {
                return $this->response->error('Member profile not found', 404, 'MEMBER_NOT_FOUND');
            }

            $validated = $request->validate([
                'first_name' => 'sometimes|string|max:255',
                'last_name' => 'sometimes|string|max:255',
                'phone_number' => 'sometimes|string|max:20',
                'date_of_birth' => 'sometimes|date',
                'address' => 'sometimes|string|max:500',
                'city' => 'sometimes|string|max:255',
                'state' => 'sometimes|string|max:255',
                'country' => 'sometimes|string|max:255',
                'postal_code' => 'sometimes|string|max:20',
            ]);

            $member->update($validated);

            return $this->response->success(
                new MemberResource($member),
                'Member profile updated successfully'
            );
        } catch (\Exception $e) {
            return $this->response->error(
                'Failed to update member profile: ' . $e->getMessage(),
                500,
                'MEMBER_PROFILE_UPDATE_ERROR',
                [],
                $e
            );
        }
    }

    public function organizationMembers(Request $request)
    {
        $organizationId = $request->input('organization_id')
            ?? Auth::user()?->organization_id
            ?? Auth::user()?->member?->organization_id
            ?? (app()->bound(Organization::class) ? app(Organization::class)->id : null);

        if (!$organizationId) {
            return $this->response->error('Organization is required', 422, 'ORGANIZATION_REQUIRED');
        }

        $members = Member::query()
            ->withoutGlobalScope(OrganizationScope::class)
            ->where('organization_id', $organizationId)
            ->orderBy('created_at', 'desc')
            ->get();

        $payload = $members->map(function ($member) {
            return [
                'id' => $member->id,
                'organization_id' => $member->organization_id,
                'first_name' => $member->first_name,
                'last_name' => $member->last_name,
                'email' => $member->email,
                'phone_number' => $member->phone_number,
            ];
        })->values();

        return $this->response->success($payload, "Members retrieved successfully");
    }


    public function store(Organization $org, CreateMemberRequest $request)
    {
        DB::beginTransaction();
        try {
            $data = $request->validated();
            $hasVirtualAccount = $org->hasFeature('virtual_accounts');

            if(!$request->user_id)
            {
                $user = User::create([
                    'email' => $request->email,
                    'name' => $request->first_name.' '.$request->last_name,
                    'password' => 'password',
                    'organization_id' => $org->id,
                    'phone' => $request->phone_number
                ]);
                $user->assignRole('member');

               $data['user_id'] = $user->id;
            }else{
                $user = User::findOrFail($request->user_id);
                $user->assignRole('member');
            }

            $acc =  $this->paystackService->createDedicatedAccount([
                "customer" => $data['user_id'],
                "preferred_bank" => "wema-bank",
                ...$data
            ]);

            if ($acc && $acc['status'] ) {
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
            return $this->response->success(
                $member,
                "Member created successfully"
            );
        } catch (\Exception $e) {
            DB::rollBack();
            // throw $e;
            return $this->response->error(
                'Failed to create member: ' . $e->getMessage(),
                500,
                'MEMBER_CREATION_ERROR',
                [],
                $e
            );
        }
    }

    public function store_with_user(Organization $org, CreateMemberRequest $request)
    {
        try {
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
            } else {
                Log::error("Error creating Organization member: ".$acc['message']);
                return $this->response->error(
                    "Failed to create member: " . ($acc['message'] ?? 'Account creation failed'),
                    500,
                    'MEMBER_ACCOUNT_CREATION_ERROR'
                );
            }

            $member = $this->memberService->create_with_user($data);
            $member->account = $account;
            if ($request->hasFile('avatar')) {
                $member->attach($request->file('avatar'), 'avatar');
            }
            return $this->response->created(
                $member,
                "Member created successfully"
            );
        } catch (\Exception $e) {
            return $this->response->error(
                'Failed to create member with user: ' . $e->getMessage(),
                500,
                'MEMBER_USER_CREATION_ERROR',
                [],
                $e
            );
        }
    }

    public function show(Organization $org, $id)
    {
        try {
            $member = $this->memberService->find($id);
            return $this->response->success($member, "Member found");
        } catch (\Exception $e) {
            return $this->response->notFound('Member not found');
        }
    }

    public function update(Organization $org, $id, CreateMemberRequest $request)
    {
        try {
            $member = $this->memberService->update($id, $request->except(['status']));
            if ($request->hasFile('avatar')) {
                $member->detach('avatar');
                $member->attach($request->file('avatar'), 'avatar');
            }
            return $this->response->success($member, "Member updated successfully");
        } catch (\Exception $e) {
            return $this->response->error(
                'Failed to update member: ' . $e->getMessage(),
                500,
                'MEMBER_UPDATE_ERROR',
                [],
                $e
            );
        }
    }

    public function destroy(Organization $org, $id)
    {
        try {
            $this->memberService->delete($id);
            return $this->response->success(null, "Member deleted successfully");
        } catch (\Exception $e) {
            return $this->response->error(
                'Failed to delete member: ' . $e->getMessage(),
                500,
                'MEMBER_DELETION_ERROR',
                [],
                $e
            );
        }
    }

    // KYC Operations

    /**
     * Submit KYC documents for verification
     */
    public function submitKyc(Organization $org, SubmitKycRequest $request)
    {
        try {
            $user = user();
            $member = $user->member;

            if (!$member) {
                return $this->response->notFound("Member profile not found");
            }

            $data = $request->validated();

            // Handle file uploads
            $uploadedFiles = $this->handleKycFileUploads($user, $request);

            $previousStatus = $member->kyc_status?->value;

            $kycData = array_merge($data, $uploadedFiles, [
                'kyc_status' => KycStatus::PENDING,
                'kyc_submitted_at' => now(),
            ]);

            $member->update($kycData);

            // Log the action
            KycAuditLog::logAction(
                $member->id,
                'submitted',
                KycStatus::PENDING->value,
                $previousStatus,
                $user->id,
                'KYC documents submitted for verification',
                array_keys($kycData),
                $request->ip(),
                $request->userAgent()
            );

            return $this->response->success($member, "KYC documents submitted successfully. Status: Pending Review");
        } catch (\Exception $e) {
            return $this->response->error(
                'Failed to submit KYC documents: ' . $e->getMessage(),
                500,
                'KYC_SUBMISSION_ERROR',
                [],
                $e
            );
        }
    }

    /**
     * Update KYC information
     */
    public function updateKyc(Organization $org, UpdateKycRequest $request)
    {
        try {
            $user = user();
            $member = $user->member;

            if (!$member) {
                return $this->response->notFound("Member profile not found");
            }

            $data = $request->validated();

            // Handle file uploads (only for provided files)
            $uploadedFiles = $this->handleKycFileUploads($user, $request, false);

            $kycData = array_merge($data, $uploadedFiles);

            $previousStatus = $member->kyc_status?->value;

            // Reset status to pending if new documents are uploaded
            if (!empty($uploadedFiles)) {
                $kycData['kyc_status'] = KycStatus::PENDING;
                $kycData['kyc_submitted_at'] = now();
            }

            $member->update($kycData);

            // Log the action
            KycAuditLog::logAction(
                $member->id,
                'updated',
                $member->kyc_status->value,
                $previousStatus,
                $user->id,
                'KYC information updated',
                array_keys($kycData),
                $request->ip(),
                $request->userAgent()
            );

            return $this->response->success($member, "KYC information updated successfully");
        } catch (\Exception $e) {
            return $this->response->error(
                'Failed to update KYC information: ' . $e->getMessage(),
                500,
                'KYC_UPDATE_ERROR',
                [],
                $e
            );
        }
    }

    /**
     * Get KYC status
     */
    public function getKycStatus(Organization $org)
    {
        try {
            $user =user();
            $member = $user->member;

            if (!$member) {
                return $this->response->notFound("Member profile not found");
            }

            $kycInfo = [
                'kyc_status' => $member->kyc_status->value,
                'kyc_submitted_at' => $member->kyc_submitted_at,
                'kyc_verified_at' => $member->kyc_verified_at,
                'kyc_rejection_reason' => $member->kyc_rejection_reason,
                'is_verified' => $member->isKycVerified(),
                'is_pending' => $member->isKycPending(),
                'is_rejected' => $member->isKycRejected(),
            ];

            return $this->response->success($kycInfo, "KYC status retrieved successfully");
        } catch (\Exception $e) {
            return $this->response->error(
                'Failed to retrieve KYC status: ' . $e->getMessage(),
                500,
                'KYC_STATUS_ERROR',
                [],
                $e
            );
        }
    }

    /**
     * Admin: Verify KYC (approve/reject)
     */
    public function verifyKyc(Organization $org, Request $request, $memberId)
    {
        try {
            $request->validate([
                'action' => 'required|in:approve,reject',
                'rejection_reason' => 'required_if:action,reject|string|max:500',
            ]);

            $member = $this->memberService->find($memberId);

            if (!$member) {
                return $this->response->notFound("Member not found");
            }

            $user = user();
            $previousStatus = $member->kyc_status?->value;

            if ($request->action === 'approve') {
                $member->update([
                    'kyc_status' => KycStatus::VERIFIED,
                    'kyc_verified_at' => now(),
                    'kyc_verified_by' => $user->id,
                    'kyc_rejection_reason' => null,
                ]);

                $action = 'approved';
                $message = "KYC verification approved successfully";
            } else {
                $member->update([
                    'kyc_status' => KycStatus::REJECTED,
                    'kyc_rejection_reason' => $request->rejection_reason,
                    'kyc_verified_by' => $user->id,
                ]);

                $action = 'rejected';
                $message = "KYC verification rejected";
            }

            // Log the action
            KycAuditLog::logAction(
                $member->id,
                $action,
                $member->kyc_status->value,
                $previousStatus,
                $user->id,
                $request->action === 'approve' ? 'KYC verification approved' : 'KYC verification rejected: ' . $request->rejection_reason,
                null,
                $request->ip(),
                $request->userAgent()
            );

            return $this->response->success($member, $message);
        } catch (\Exception $e) {
            return $this->response->error(
                'Failed to verify KYC: ' . $e->getMessage(),
                500,
                'KYC_VERIFICATION_ERROR',
                [],
                $e
            );
        }
    }

    /**
     * Admin: Submit KYC for a specific member
     */
    public function adminSubmitKyc(Organization $org, Request $request, $memberId)
    {
        try {
            $request->validate([
                'first_name' => 'required|string|max:255',
                'last_name' => 'required|string|max:255',
                'date_of_birth' => 'required|date',
                'gender' => 'required|in:male,female,other',
                'phone' => 'required|string|max:20',
                'address' => 'required|string',
                'city' => 'required|string|max:255',
                'state' => 'required|string|max:255',
                'postal_code' => 'nullable|string|max:20',
                'id_type' => 'required|string|max:50',
                'id_number' => 'required|string|max:100',
                'id_expiry_date' => 'required|date',
                'employment_status' => 'required|string|max:100',
                'monthly_income' => 'required|numeric|min:0',
                'employer_name' => 'nullable|string|max:255',
                'employer_address' => 'nullable|string',
                'next_of_kin_name' => 'required|string|max:255',
                'next_of_kin_phone' => 'required|string|max:20',
                'next_of_kin_relationship' => 'required|string|max:100',
                'id_document' => 'nullable|file|mimes:jpeg,png,jpg,pdf|max:5120', // 5MB max
                'address_proof' => 'nullable|file|mimes:jpeg,png,jpg,pdf|max:5120',
                'income_proof' => 'nullable|file|mimes:jpeg,png,jpg,pdf|max:5120',
                'photo' => 'nullable|file|mimes:jpeg,png,jpg|max:5120',
            ]);

            $member = $this->memberService->find($memberId);

            if (!$member) {
                return $this->response->notFound("Member not found");
            }

            $user =user();
            $data = $request->all();

            // Handle file uploads
            $uploadedFiles = $this->handleKycFileUploadsForMember($member, $request);

            $previousStatus = $member->kyc_status?->value;

            $kycData = array_merge($data, $uploadedFiles, [
                'kyc_status' => KycStatus::PENDING,
                'kyc_submitted_at' => now(),
            ]);

            $member->update($kycData);

            // Log the action
            KycAuditLog::logAction(
                $member->id,
                'submitted',
                KycStatus::PENDING->value,
                $previousStatus,
                $user->id,
                'KYC documents submitted by admin for verification',
                array_keys($kycData),
                $request->ip(),
                $request->userAgent()
            );

            return $this->response->success($member, "KYC documents submitted successfully for member. Status: Pending Review");
        } catch (\Exception $e) {
            return $this->response->error(
                'Failed to submit KYC documents: ' . $e->getMessage(),
                500,
                'KYC_ADMIN_SUBMISSION_ERROR',
                [],
                $e
            );
        }
    }

    /**
     * Handle KYC file uploads for a specific member
     */
    private function handleKycFileUploadsForMember(Member $member, Request $request): array
    {
        $uploadedFiles = [];

        $fileFields = [
            'id_document' => 'id_document_path',
            'address_proof' => 'proof_of_address_path',
            'income_proof' => 'bank_statement_path',
            'photo' => 'passport_photo_path',
        ];

        foreach ($fileFields as $inputName => $dbField) {
            if ($request->hasFile($inputName)) {
                $file = $request->file($inputName);
                // Store file and get path - you'll need to implement proper file storage
                $path = $file->store("kyc/{$member->id}/documents", 'public');
                $uploadedFiles[$dbField] = $path;
            }
        }

        return $uploadedFiles;
    }

    /**
     * Handle KYC file uploads
     */
    private function handleKycFileUploads( User $user, Request $request, bool $required = true): array
    {
        $uploadedFiles = [];

        $fileFields = [
            'proof_of_address_document' => 'proof_of_address_document_path',
            'id_document' => 'id_document_path',
            'utility_bill' => 'utility_bill_path',
            'bank_statement' => 'bank_statement_path',
        ];

        foreach ($fileFields as $inputName => $dbField) {
            if ($request->hasFile($inputName)) {
                $file = $request->file($inputName);
                $user->attach($file, $inputName);
            }
        }

        return $uploadedFiles;
    }
}
