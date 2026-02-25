<?php

namespace Codizium\Core\Controllers\Web;

use BackedEnum;
use Codizium\Core\Controllers\BaseController;
use Codizium\Core\Events\CoreEntityChanged;
use Codizium\Core\Jobs\SendMembershipStatusJob;
use Codizium\Core\Models\Member;
use Codizium\Core\Models\MemberRequest;
use Codizium\Core\Models\User;
use Codizium\Core\Scopes\OrganizationScope;
use Codizium\Core\Services\MemberService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class MemberWebController extends BaseController
{
    protected MemberService $memberService;

    public function __construct(MemberService $memberService)
    {
        parent::__construct();
        $this->middleware('auth');
        $this->memberService = $memberService;
    }

    public function index(Request $request): View
    {
        return $this->renderMembersPage($request, 'members');
    }

    public function memberRequests(Request $request): View
    {
        return $this->renderMembersPage($request, 'requests');
    }

    public function showMember(Request $request, string $id): View
    {
        return $this->renderMemberProfilePage($request, $id, 'member');
    }

    public function showMemberRequest(Request $request, string $id): View
    {
        return $this->renderMemberProfilePage($request, $id, 'request');
    }

    public function updateMemberProfileField(Request $request, string $id): JsonResponse|RedirectResponse
    {
        $this->authorizeAccess($request);

        $organizationId = $this->organizationId($request);
        $canManageAll = $this->canManageAll($request->user());
        $field = (string) $request->input('field', '');
        $rules = $this->memberEditableFieldRules($id);

        if (!array_key_exists($field, $rules)) {
            return $this->webErrorResponse($request, 'Field is not editable.', 422);
        }

        $validator = Validator::make(
            ['value' => $request->input('value')],
            ['value' => $rules[$field]]
        );

        if ($validator->fails()) {
            $message = (string) ($validator->errors()->first('value') ?: 'Invalid field value.');
            return $this->webErrorResponse($request, $message, 422);
        }

        try {
            $memberQuery = Member::query()
                ->withDeactivated()
                ->with(['user:id,name,email,phone']);
            $this->scopeByOrganization($memberQuery, $organizationId, $canManageAll);
            /** @var Member $member */
            $member = $memberQuery->findOrFail($id);

            $value = $this->normalizeEditableValue($field, $validator->validated()['value'] ?? null, $this->nullableMemberFields());

            if ($field === 'email' || $field === 'phone_number') {
                $conflictMessage = $this->ensureUserFieldUniqueness($member->user_id ? (string) $member->user_id : null, $field, $value);
                if ($conflictMessage) {
                    return $this->webErrorResponse($request, $conflictMessage, 422);
                }
            }

            DB::transaction(function () use ($member, $field, $value): void {
                $member->update([$field => $value]);
                $member->refresh();
                $this->syncMemberUserAfterFieldUpdate($member, $field, $value);
            });

            $member = $member->fresh()->load(['user:id,name,email,phone']);
            $payload = [
                'field' => $field,
                'value' => $member->{$field},
                'display' => $this->editableFieldDisplay($field, $member->{$field}),
                'member' => $this->memberViewItem($member),
            ];

            return $this->webSuccessResponse($request, 'Field updated successfully.', $payload);
        } catch (\Throwable $e) {
            Log::error('Failed to update member profile field', [
                'member_id' => $id,
                'field' => $field,
                'error' => $e->getMessage(),
            ]);

            return $this->webErrorResponse($request, 'Failed to update field: '.$e->getMessage(), 422);
        }
    }

    public function updateMemberRequestProfileField(Request $request, string $id): JsonResponse|RedirectResponse
    {
        $this->authorizeAccess($request);

        $organizationId = $this->organizationId($request);
        $canManageAll = $this->canManageAll($request->user());
        $field = (string) $request->input('field', '');
        $rules = $this->memberRequestEditableFieldRules($id);

        if (!array_key_exists($field, $rules)) {
            return $this->webErrorResponse($request, 'Field is not editable.', 422);
        }

        $validator = Validator::make(
            ['value' => $request->input('value')],
            ['value' => $rules[$field]]
        );

        if ($validator->fails()) {
            $message = (string) ($validator->errors()->first('value') ?: 'Invalid field value.');
            return $this->webErrorResponse($request, $message, 422);
        }

        try {
            $requestQuery = MemberRequest::query()
                ->withDeactivated()
                ->with(['user:id,name,email,phone']);
            $this->scopeByOrganization($requestQuery, $organizationId, $canManageAll);
            /** @var MemberRequest $memberRequest */
            $memberRequest = $requestQuery->findOrFail($id);

            $value = $this->normalizeEditableValue($field, $validator->validated()['value'] ?? null, $this->nullableMemberRequestFields());

            if ($field === 'email' || $field === 'phone_number') {
                $conflictMessage = $this->ensureUserFieldUniqueness($memberRequest->user_id ? (string) $memberRequest->user_id : null, $field, $value);
                if ($conflictMessage) {
                    return $this->webErrorResponse($request, $conflictMessage, 422);
                }
            }

            DB::transaction(function () use ($memberRequest, $field, $value): void {
                $memberRequest->update([$field => $value]);
                $memberRequest->refresh();
                $this->syncMemberRequestUserAfterFieldUpdate($memberRequest, $field, $value);
            });

            $memberRequest = $memberRequest->fresh()->load(['user:id,name,email,phone']);
            $payload = [
                'field' => $field,
                'value' => $memberRequest->{$field},
                'display' => $this->editableFieldDisplay($field, $memberRequest->{$field}),
                'request' => $this->memberRequestViewItem($memberRequest),
            ];

            return $this->webSuccessResponse($request, 'Field updated successfully.', $payload);
        } catch (\Throwable $e) {
            Log::error('Failed to update member request profile field', [
                'request_id' => $id,
                'field' => $field,
                'error' => $e->getMessage(),
            ]);

            return $this->webErrorResponse($request, 'Failed to update field: '.$e->getMessage(), 422);
        }
    }

    public function uploadMemberAvatar(Request $request, string $id): JsonResponse|RedirectResponse
    {
        $this->authorizeAccess($request);

        $organizationId = $this->organizationId($request);
        $canManageAll = $this->canManageAll($request->user());

        $request->validate([
            'avatar' => ['required', 'file', 'image', 'max:4096'],
        ]);

        try {
            $memberQuery = Member::query()->withDeactivated();
            $this->scopeByOrganization($memberQuery, $organizationId, $canManageAll);
            /** @var Member $member */
            $member = $memberQuery->findOrFail($id);

            $member->detach('avatar');
            $member->attach($request->file('avatar'), 'avatar', 'public', 'attachments/members/avatar');

            return $this->webSuccessResponse($request, 'Avatar updated successfully.', [
                'avatar_url' => $member->getAttachmentUrl('avatar'),
                'member_id' => (string) $member->id,
            ]);
        } catch (\Throwable $e) {
            Log::error('Failed to upload member avatar', [
                'member_id' => $id,
                'error' => $e->getMessage(),
            ]);

            return $this->webErrorResponse($request, 'Failed to upload avatar: '.$e->getMessage(), 422);
        }
    }

    public function uploadMemberRequestAvatar(Request $request, string $id): JsonResponse|RedirectResponse
    {
        $this->authorizeAccess($request);

        $organizationId = $this->organizationId($request);
        $canManageAll = $this->canManageAll($request->user());

        $request->validate([
            'avatar' => ['required', 'file', 'image', 'max:4096'],
        ]);

        try {
            $requestQuery = MemberRequest::query()->withDeactivated();
            $this->scopeByOrganization($requestQuery, $organizationId, $canManageAll);
            /** @var MemberRequest $memberRequest */
            $memberRequest = $requestQuery->findOrFail($id);

            $memberRequest->detach('avatar');
            $memberRequest->attach($request->file('avatar'), 'avatar', 'public', 'attachments/member-requests/avatar');

            return $this->webSuccessResponse($request, 'Avatar updated successfully.', [
                'avatar_url' => $memberRequest->getAttachmentUrl('avatar'),
                'request_id' => (string) $memberRequest->id,
            ]);
        } catch (\Throwable $e) {
            Log::error('Failed to upload member request avatar', [
                'request_id' => $id,
                'error' => $e->getMessage(),
            ]);

            return $this->webErrorResponse($request, 'Failed to upload avatar: '.$e->getMessage(), 422);
        }
    }

    public function update(Request $request, string $id): JsonResponse|RedirectResponse
    {
        $this->authorizeAccess($request);

        $validated = $request->validate([
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'email' => ['nullable', 'string', 'lowercase', 'email', 'max:150', Rule::unique('core_members', 'email')->ignore($id)],
            'phone_number' => ['nullable', 'string', 'max:20', Rule::unique('core_members', 'phone_number')->ignore($id)],
            'status' => ['required', 'string', Rule::in(['active', 'deactivated'])],
        ]);

        $organizationId = $this->organizationId($request);
        $canManageAll = $this->canManageAll($request->user());

        try {
            $query = Member::query()
                ->withDeactivated()
                ->with(['user:id,name,email,phone']);
            $this->scopeByOrganization($query, $organizationId, $canManageAll);

            /** @var Member $member */
            $member = $query->findOrFail($id);
            $previous = $this->memberPayload($member);

            DB::transaction(function () use ($member, $validated): void {
                $email = strtolower(trim((string) ($validated['email'] ?? '')));
                $phone = trim((string) ($validated['phone_number'] ?? ''));

                $member->update([
                    'first_name' => $validated['first_name'],
                    'last_name' => $validated['last_name'],
                    'email' => $email !== '' ? $email : null,
                    'phone_number' => $phone !== '' ? $phone : null,
                    'status' => $validated['status'],
                ]);

                if ($validated['status'] === 'deactivated') {
                    $member->deactivate('Updated from members management page');
                } else {
                    $member->activate('Updated from members management page');
                }

                $user = $member->user;
                if ($user) {
                    $fullName = trim($validated['first_name'].' '.$validated['last_name']);
                    $userUpdates = [
                        'name' => $fullName,
                    ];

                    if ($email !== '') {
                        $userUpdates['email'] = $email;
                    }

                    if ($phone !== '') {
                        $userUpdates['phone'] = $phone;
                    }

                    if (!empty($member->organization_id)) {
                        $userUpdates['organization_id'] = (string) $member->organization_id;
                    }

                    $user->update($userUpdates);
                }
            });

            $member = $member->fresh()->load(['user:id,name,email,phone']);
            $payload = $this->memberPayload($member);
            $payload['previous_status'] = $previous['status'] ?? null;
            $payload['previous_name'] = $previous['name'] ?? null;
            $payload['previous_email'] = $previous['email'] ?? null;
            $payload['previous_phone'] = $previous['phone'] ?? null;

            event(new CoreEntityChanged('member', 'updated', $payload));

            return $this->webSuccessResponse($request, 'Member updated successfully.', $payload);
        } catch (\Throwable $e) {
            Log::error('Failed to update member', [
                'member_id' => $id,
                'error' => $e->getMessage(),
            ]);

            return $this->webErrorResponse($request, 'Failed to update member: '.$e->getMessage(), 422);
        }
    }

    public function approveMembership(Request $request, string $id): JsonResponse|RedirectResponse
    {
        $this->authorizeAccess($request);

        $organizationId = $this->organizationId($request);
        $canManageAll = $this->canManageAll($request->user());

        DB::beginTransaction();

        try {
            $requestQuery = MemberRequest::query()
                ->withDeactivated()
                ->with(['user:id,name,email,phone,organization_id']);
            $this->scopeByOrganization($requestQuery, $organizationId, $canManageAll);

            /** @var MemberRequest $memberRequest */
            $memberRequest = $requestQuery->findOrFail($id);
            $previousRequestStatus = $this->requestStatus($memberRequest);

            if ($previousRequestStatus === 'approved') {
                DB::commit();

                return $this->webSuccessResponse(
                    $request,
                    'Member request already approved.',
                    $this->memberRequestPayload($memberRequest)
                );
            }

            $targetOrganizationId = (string) ($memberRequest->organization_id ?: $organizationId ?: $request->user()?->organization_id);

            $user = $memberRequest->user;
            if (!$user) {
                $user = $this->createUserFromMemberRequest($memberRequest, $targetOrganizationId ?: null);
            } else {
                $this->syncUserFromMemberRequest($user, $memberRequest, $targetOrganizationId ?: null);
            }

            $this->assignMemberRole($user);

            $memberQuery = Member::query()
                ->withDeactivated()
                ->with(['user:id,name,email,phone']);
            $this->scopeByOrganization($memberQuery, $organizationId, $canManageAll);

            /** @var Member|null $member */
            $member = (clone $memberQuery)
                ->where('user_id', $user->id)
                ->first();

            $memberAction = 'updated';
            $previousMemberPayload = null;

            if ($member) {
                $previousMemberPayload = $this->memberPayload($member);
                $requestEmail = strtolower(trim((string) ($memberRequest->email ?? '')));
                $requestPhone = trim((string) ($memberRequest->phone_number ?? ''));
                $member->update([
                    'first_name' => $memberRequest->first_name,
                    'last_name' => $memberRequest->last_name,
                    'email' => $requestEmail !== '' ? $requestEmail : null,
                    'phone_number' => $requestPhone !== '' ? $requestPhone : null,
                    'status' => 'active',
                ]);
            } else {
                $requestEmail = strtolower(trim((string) ($memberRequest->email ?? '')));
                $requestPhone = trim((string) ($memberRequest->phone_number ?? ''));
                $member = Member::create([
                    'organization_id' => $targetOrganizationId ?: null,
                    'user_id' => $user->id,
                    'first_name' => $memberRequest->first_name,
                    'last_name' => $memberRequest->last_name,
                    'email' => $requestEmail !== '' ? $requestEmail : null,
                    'phone_number' => $requestPhone !== '' ? $requestPhone : null,
                    'date_of_birth' => $memberRequest->date_of_birth,
                    'national_id_number' => $memberRequest->national_id_number,
                    'address' => $memberRequest->address,
                    'city' => $memberRequest->city,
                    'state' => $memberRequest->state,
                    'country' => $memberRequest->country,
                    'postal_code' => $memberRequest->postal_code,
                    'status' => 'active',
                ]);
                $memberAction = 'created';
            }

            $this->syncMemberOrganization($member, $targetOrganizationId ?: null);
            $member->activate('Membership approved');

            $memberRequest->update([
                'user_id' => $user->id,
                'status' => 'approved',
            ]);

            $member = $member->fresh()->load(['user:id,name,email,phone']);
            $memberRequest = $memberRequest->fresh()->load(['user:id,name,email,phone']);

            $memberRequestPayload = $this->memberRequestPayload($memberRequest);
            $memberRequestPayload['previous_status'] = $previousRequestStatus;
            $memberRequestPayload['meta'] = [
                'action' => 'approved',
                'member_id' => $member->id,
                'user_id' => $user->id,
            ];
            event(new CoreEntityChanged('member_request', 'updated', $memberRequestPayload));

            $memberPayload = $this->memberPayload($member);
            if ($previousMemberPayload) {
                $memberPayload['previous_status'] = $previousMemberPayload['status'] ?? null;
                $memberPayload['previous_name'] = $previousMemberPayload['name'] ?? null;
                $memberPayload['previous_email'] = $previousMemberPayload['email'] ?? null;
                $memberPayload['previous_phone'] = $previousMemberPayload['phone'] ?? null;
            }
            event(new CoreEntityChanged('member', $memberAction, $memberPayload));

            if (!empty($user->id)) {
                SendMembershipStatusJob::dispatch(
                    $user->id,
                    $this->organizationName($request),
                    'approved'
                );
            }

            DB::commit();

            return $this->webSuccessResponse($request, 'Member request approved successfully.', [
                'member' => $memberPayload,
                'request' => $memberRequestPayload,
            ]);
        } catch (\Throwable $e) {
            DB::rollBack();

            Log::error('Failed to approve membership request', [
                'request_id' => $id,
                'error' => $e->getMessage(),
            ]);

            return $this->webErrorResponse($request, 'Failed to approve member request: '.$e->getMessage(), 422);
        }
    }

    public function rejectMembership(Request $request, string $id): JsonResponse|RedirectResponse
    {
        $this->authorizeAccess($request);

        $organizationId = $this->organizationId($request);
        $canManageAll = $this->canManageAll($request->user());

        try {
            $requestQuery = MemberRequest::query()
                ->withDeactivated()
                ->with(['user:id,name,email,phone']);
            $this->scopeByOrganization($requestQuery, $organizationId, $canManageAll);

            /** @var MemberRequest $memberRequest */
            $memberRequest = $requestQuery->findOrFail($id);
            $previousStatus = $this->requestStatus($memberRequest);

            if ($previousStatus === 'rejected') {
                return $this->webSuccessResponse(
                    $request,
                    'Member request already rejected.',
                    $this->memberRequestPayload($memberRequest)
                );
            }

            $memberRequest->update(['status' => 'rejected']);
            $memberRequest = $memberRequest->fresh()->load(['user:id,name,email,phone']);

            $payload = $this->memberRequestPayload($memberRequest);
            $payload['previous_status'] = $previousStatus;
            $payload['meta'] = [
                'action' => 'rejected',
                'user_id' => $memberRequest->user_id,
            ];
            event(new CoreEntityChanged('member_request', 'updated', $payload));

            if (!empty($memberRequest->user_id)) {
                SendMembershipStatusJob::dispatch(
                    $memberRequest->user_id,
                    $this->organizationName($request),
                    'rejected'
                );
            }

            return $this->webSuccessResponse($request, 'Member request rejected successfully.', $payload);
        } catch (\Throwable $e) {
            Log::error('Failed to reject membership request', [
                'request_id' => $id,
                'error' => $e->getMessage(),
            ]);

            return $this->webErrorResponse($request, 'Failed to reject member request: '.$e->getMessage(), 422);
        }
    }

    private function renderMemberProfilePage(Request $request, string $id, string $source): View
    {
        $this->authorizeAccess($request);

        $organizationId = $this->organizationId($request);
        $canManageAll = $this->canManageAll($request->user());

        $member = null;
        $memberRequest = null;

        if ($source === 'member') {
            $memberQuery = Member::query()
                ->withDeactivated()
                ->with(['user:id,name,email,phone', 'kycVerifier:id,name']);
            $this->scopeByOrganization($memberQuery, $organizationId, $canManageAll);
            $member = $memberQuery->findOrFail($id);

            $memberRequestQuery = MemberRequest::query()
                ->withDeactivated()
                ->with(['user:id,name,email,phone'])
                ->latest();
            $this->scopeByOrganization($memberRequestQuery, $organizationId, $canManageAll);

            if (!empty($member->user_id)) {
                $memberRequestQuery->where('user_id', $member->user_id);
            } elseif (!empty($member->email)) {
                $memberRequestQuery->where('email', $member->email);
            } else {
                $memberRequestQuery->whereRaw('1 = 0');
            }

            $memberRequest = $memberRequestQuery->first();
        } else {
            $memberRequestQuery = MemberRequest::query()
                ->withDeactivated()
                ->with(['user:id,name,email,phone']);
            $this->scopeByOrganization($memberRequestQuery, $organizationId, $canManageAll);
            $memberRequest = $memberRequestQuery->findOrFail($id);

            $memberQuery = Member::query()
                ->withDeactivated()
                ->with(['user:id,name,email,phone', 'kycVerifier:id,name']);
            $this->scopeByOrganization($memberQuery, $organizationId, $canManageAll);

            if (!empty($memberRequest->user_id)) {
                $memberQuery->where('user_id', $memberRequest->user_id);
            } elseif (!empty($memberRequest->email)) {
                $memberQuery->where('email', $memberRequest->email);
            } else {
                $memberQuery->whereRaw('1 = 0');
            }

            $member = $memberQuery->first();
        }

        $resolvedOrganizationId = (string) (
            $member?->organization_id
            ?: $memberRequest?->organization_id
            ?: $organizationId
            ?: ''
        );
        $resolvedUserId = (string) (
            $member?->user_id
            ?: $memberRequest?->user_id
            ?: ''
        );
        $resolvedMemberId = (string) ($member?->id ?: '');

        $profile = $this->buildMemberProfileData($member, $memberRequest);
        $kyc = $this->buildKycData($member);

        [$accounts, $transactions] = $this->loadFinanceData($resolvedUserId, $resolvedOrganizationId);
        $loans = $this->loadLoanData($resolvedMemberId, $resolvedOrganizationId);
        $kycAuditLogs = $this->loadKycAuditLogs($resolvedMemberId, $resolvedOrganizationId);
        $activities = $this->buildActivityStream($member, $memberRequest, $accounts, $transactions, $loans, $kycAuditLogs);

        $requestStatus = $memberRequest ? $this->requestStatus($memberRequest) : null;
        $canApproveRequest = $source === 'request' && in_array($requestStatus, ['pending', 'under_review'], true);

        return view('codizium-core::pages.core.member-details', [
            'context' => [
                'source' => $source,
                'isRequest' => $source === 'request',
                'organizationId' => $resolvedOrganizationId !== '' ? $resolvedOrganizationId : null,
                'canManageAll' => $canManageAll,
                'canApproveRequest' => $canApproveRequest,
            ],
            'profile' => $profile,
            'memberItem' => $member ? $this->memberViewItem($member) : null,
            'memberRequestItem' => $memberRequest ? $this->memberRequestViewItem($memberRequest) : null,
            'kyc' => $kyc,
            'accounts' => $accounts,
            'transactions' => $transactions,
            'loans' => $loans,
            'kycAuditLogs' => $kycAuditLogs,
            'activities' => $activities,
        ]);
    }

    private function buildMemberProfileData(?Member $member, ?MemberRequest $memberRequest): array
    {
        $firstName = (string) ($member?->first_name ?: $memberRequest?->first_name ?: '');
        $lastName = (string) ($member?->last_name ?: $memberRequest?->last_name ?: '');
        $name = $this->memberName($firstName, $lastName, $member?->user?->name ?: $memberRequest?->user?->name);

        $status = $member
            ? $this->memberStatus($member)
            : ($memberRequest ? $this->requestStatus($memberRequest) : 'pending');
        $kycStatus = $member?->kyc_status;
        if ($kycStatus instanceof BackedEnum) {
            $kycStatus = $kycStatus->value;
        }

        return [
            'member_id' => $member?->id ? (string) $member->id : null,
            'request_id' => $memberRequest?->id ? (string) $memberRequest->id : null,
            'user_id' => $member?->user_id
                ? (string) $member->user_id
                : ($memberRequest?->user_id ? (string) $memberRequest->user_id : null),
            'organization_id' => $member?->organization_id
                ? (string) $member->organization_id
                : ($memberRequest?->organization_id ? (string) $memberRequest->organization_id : null),
            'name' => $name !== '' ? $name : '-',
            'first_name' => $firstName,
            'last_name' => $lastName,
            'avatar_url' => (string) (
                $member?->getAttachmentUrl('avatar')
                ?: $member?->user?->getAttachmentUrl('profile-icon')
                ?: $memberRequest?->getAttachmentUrl('avatar')
                ?: $memberRequest?->user?->getAttachmentUrl('profile-icon')
                ?: ''
            ),
            'email' => (string) ($member?->email ?: $member?->user?->email ?: $memberRequest?->email ?: $memberRequest?->user?->email ?: '-'),
            'phone' => (string) ($member?->phone_number ?: $member?->user?->phone ?: $memberRequest?->phone_number ?: $memberRequest?->user?->phone ?: '-'),
            'status' => $status,
            'kyc_status' => $member ? $this->normalizeStatus((string) ($kycStatus ?? ''), 'pending') : 'pending',
            'date_of_birth' => $member?->date_of_birth
                ? (string) $member->date_of_birth
                : ($memberRequest?->date_of_birth ? (string) $memberRequest->date_of_birth : null),
            'national_id_number' => (string) ($member?->national_id_number ?: $memberRequest?->national_id_number ?: ''),
            'address' => (string) ($member?->address ?: $memberRequest?->address ?: ''),
            'city' => (string) ($member?->city ?: $memberRequest?->city ?: ''),
            'state' => (string) ($member?->state ?: $memberRequest?->state ?: ''),
            'country' => (string) ($member?->country ?: $memberRequest?->country ?: ''),
            'postal_code' => (string) ($member?->postal_code ?: $memberRequest?->postal_code ?: ''),
            'created_at' => optional($member?->created_at ?: $memberRequest?->created_at)->toISOString(),
            'updated_at' => optional($member?->updated_at ?: $memberRequest?->updated_at)->toISOString(),
            'request_status' => $memberRequest ? $this->requestStatus($memberRequest) : null,
        ];
    }

    private function buildKycData(?Member $member): array
    {
        if (!$member) {
            return [
                'available' => false,
                'status' => 'pending',
                'submitted_at' => null,
                'verified_at' => null,
                'verified_by' => null,
                'rejection_reason' => null,
                'fields' => [],
            ];
        }

        $status = $member->kyc_status;
        if ($status instanceof BackedEnum) {
            $status = $status->value;
        }

        return [
            'available' => true,
            'status' => $this->normalizeStatus((string) ($status ?? ''), 'pending'),
            'submitted_at' => optional($member->kyc_submitted_at)->toISOString(),
            'verified_at' => optional($member->kyc_verified_at)->toISOString(),
            'verified_by' => $member->kycVerifier?->name,
            'rejection_reason' => $member->kyc_rejection_reason,
            'fields' => [
                'bvn' => $member->bvn,
                'nin' => $member->nin,
                'id_type' => $member->id_type,
                'id_number' => $member->id_number,
                'id_expiry_date' => $member->id_expiry_date,
                'employment_status' => $member->employment_status,
                'monthly_income' => $member->monthly_income,
                'employer_name' => $member->employer_name,
                'proof_of_address_type' => $member->proof_of_address_type,
                'next_of_kin_name' => $member->next_of_kin_name,
                'next_of_kin_relationship' => $member->next_of_kin_relationship,
                'next_of_kin_phone' => $member->next_of_kin_phone,
            ],
        ];
    }

    private function loadFinanceData(string $userId, string $organizationId): array
    {
        $accounts = collect();
        $transactions = collect();

        $accountClass = '\\Codizium\\Finance\\Models\\Account';
        if (
            $userId !== ''
            && class_exists($accountClass)
            && Schema::hasTable('finance_accounts')
        ) {
            $accountsQuery = $accountClass::query()->where('user_id', $userId)->latest();
            if ($organizationId !== '') {
                $accountsQuery->where('organization_id', $organizationId);
            }

            $accounts = $accountsQuery->limit(20)->get([
                'id',
                'organization_id',
                'user_id',
                'name',
                'account_number',
                'bank_name',
                'account_type',
                'currency',
                'balance',
                'available_balance',
                'hold_balance',
                'is_active',
                'created_at',
            ]);
        }

        $transactionClass = '\\Codizium\\Finance\\Models\\Transaction';
        if (
            class_exists($transactionClass)
            && Schema::hasTable('finance_transactions')
            && $accounts->isNotEmpty()
        ) {
            $accountNumbers = $accounts->pluck('account_number')->filter()->values();
            if ($accountNumbers->isNotEmpty()) {
                $transactionsQuery = $transactionClass::query()
                    ->whereIn('account_id', $accountNumbers->all())
                    ->latest();

                if ($organizationId !== '') {
                    $transactionsQuery->where('organization_id', $organizationId);
                }

                $transactions = $transactionsQuery->limit(30)->get([
                    'id',
                    'organization_id',
                    'transaction_id',
                    'account_id',
                    'type',
                    'status',
                    'amount',
                    'currency',
                    'reference',
                    'created_at',
                ]);
            }
        }

        return [$accounts, $transactions];
    }

    private function loadLoanData(string $memberId, string $organizationId): Collection
    {
        $loanClass = '\\Codizium\\LoanModule\\Models\\Loan';
        if (
            $memberId === ''
            || !class_exists($loanClass)
            || !Schema::hasTable('lm_loans')
        ) {
            return collect();
        }

        $loanQuery = $loanClass::query()
            ->where('member_id', $memberId)
            ->latest();

        if ($organizationId !== '') {
            $loanQuery->where('organization_id', $organizationId);
        }

        return $loanQuery->limit(30)->get([
            'id',
            'organization_id',
            'member_id',
            'loan_reference',
            'amount',
            'balance',
            'status_info',
            'interest_rate',
            'disbursement_date',
            'next_payment_date',
            'due_date',
            'created_at',
        ]);
    }

    private function loadKycAuditLogs(string $memberId, string $organizationId): Collection
    {
        if ($memberId === '' || !Schema::hasTable('kyc_audit_logs')) {
            return collect();
        }

        $query = \Codizium\Core\Models\KycAuditLog::query()
            ->withoutGlobalScope(OrganizationScope::class)
            ->with(['performer:id,name'])
            ->where('member_id', $memberId)
            ->latest();

        if ($organizationId !== '' && Schema::hasColumn('kyc_audit_logs', 'organization_id')) {
            $query->where('organization_id', $organizationId);
        }

        return $query->limit(30)->get([
            'id',
            'member_id',
            'performed_by',
            'action',
            'previous_status',
            'new_status',
            'notes',
            'created_at',
        ]);
    }

    private function buildActivityStream(
        ?Member $member,
        ?MemberRequest $memberRequest,
        Collection $accounts,
        Collection $transactions,
        Collection $loans,
        Collection $kycAuditLogs
    ): Collection {
        $activities = collect();

        if ($memberRequest) {
            $activities->push([
                'at' => optional($memberRequest->created_at)->toISOString(),
                'title' => 'Membership request submitted',
                'description' => 'Prospective member request created.',
                'type' => 'request',
                'status' => $this->requestStatus($memberRequest),
            ]);

            if ($memberRequest->updated_at && $memberRequest->updated_at != $memberRequest->created_at) {
                $activities->push([
                    'at' => optional($memberRequest->updated_at)->toISOString(),
                    'title' => 'Membership request updated',
                    'description' => 'Request status changed to '.Str::of($this->requestStatus($memberRequest))->replace('_', ' ')->lower().'.',
                    'type' => 'request',
                    'status' => $this->requestStatus($memberRequest),
                ]);
            }
        }

        if ($member) {
            $activities->push([
                'at' => optional($member->created_at)->toISOString(),
                'title' => 'Member record created',
                'description' => 'Member profile is active in the organization.',
                'type' => 'member',
                'status' => $this->memberStatus($member),
            ]);
        }

        foreach ($kycAuditLogs as $kycLog) {
            $activities->push([
                'at' => optional($kycLog->created_at)->toISOString(),
                'title' => 'KYC '.Str::of((string) $kycLog->action)->replace('_', ' ')->title(),
                'description' => trim((string) ($kycLog->notes ?: 'Status: '.Str::of((string) $kycLog->new_status)->replace('_', ' ')->title())),
                'type' => 'kyc',
                'status' => (string) ($kycLog->new_status ?? 'pending'),
            ]);
        }

        foreach ($accounts as $account) {
            $activities->push([
                'at' => optional($account->created_at)->toISOString(),
                'title' => 'Account created',
                'description' => trim((string) ($account->name ?: $account->account_number)),
                'type' => 'account',
                'status' => (bool) $account->is_active ? 'active' : 'inactive',
            ]);
        }

        foreach ($transactions as $transaction) {
            $activities->push([
                'at' => optional($transaction->created_at)->toISOString(),
                'title' => 'Transaction '.Str::of((string) ($transaction->type ?: 'processed'))->replace('_', ' ')->title(),
                'description' => trim((string) number_format((float) ($transaction->amount ?? 0), 2).' '.($transaction->currency ?: '')),
                'type' => 'finance',
                'status' => (string) ($transaction->status ?: 'completed'),
            ]);
        }

        foreach ($loans as $loan) {
            $activities->push([
                'at' => optional($loan->created_at)->toISOString(),
                'title' => 'Loan record created',
                'description' => trim((string) (($loan->loan_reference ?: 'Loan').' | '.number_format((float) ($loan->amount ?? 0), 2))),
                'type' => 'loan',
                'status' => (string) ($loan->status_info ?: 'pending'),
            ]);
        }

        return $activities
            ->filter(fn (array $item): bool => !empty($item['at']))
            ->sortByDesc(fn (array $item): int => Carbon::parse((string) $item['at'])->timestamp)
            ->values()
            ->take(60)
            ->values();
    }

    private function memberEditableFieldRules(string $id): array
    {
        return [
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'email' => ['nullable', 'string', 'lowercase', 'email', 'max:150', Rule::unique('core_members', 'email')->ignore($id)],
            'phone_number' => ['nullable', 'string', 'max:20', Rule::unique('core_members', 'phone_number')->ignore($id)],
            'date_of_birth' => ['nullable', 'date'],
            'national_id_number' => ['nullable', 'string', 'max:255'],
            'address' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:255'],
            'state' => ['nullable', 'string', 'max:255'],
            'country' => ['nullable', 'string', 'max:255'],
            'postal_code' => ['nullable', 'string', 'max:60'],
            'status' => ['required', 'string', Rule::in(['active', 'deactivated'])],
            'kyc_status' => ['nullable', 'string', Rule::in(['pending', 'verified', 'rejected', 'in_review'])],
            'bvn' => ['nullable', 'string', 'max:50'],
            'nin' => ['nullable', 'string', 'max:50'],
            'id_type' => ['nullable', 'string', 'max:100'],
            'id_number' => ['nullable', 'string', 'max:100'],
            'id_expiry_date' => ['nullable', 'date'],
            'employment_status' => ['nullable', 'string', 'max:100'],
            'monthly_income' => ['nullable', 'numeric', 'min:0'],
            'employer_name' => ['nullable', 'string', 'max:255'],
            'proof_of_address_type' => ['nullable', 'string', 'max:100'],
            'next_of_kin_name' => ['nullable', 'string', 'max:255'],
            'next_of_kin_relationship' => ['nullable', 'string', 'max:100'],
            'next_of_kin_phone' => ['nullable', 'string', 'max:20'],
            'next_of_kin_address' => ['nullable', 'string', 'max:255'],
        ];
    }

    private function memberRequestEditableFieldRules(string $id): array
    {
        return [
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'other_names' => ['nullable', 'string', 'max:100'],
            'title' => ['nullable', 'string', 'max:100'],
            'email' => ['nullable', 'string', 'lowercase', 'email', 'max:150', Rule::unique('core_member_request', 'email')->ignore($id)],
            'phone_number' => ['nullable', 'string', 'max:20', Rule::unique('core_member_request', 'phone_number')->ignore($id)],
            'date_of_birth' => ['nullable', 'date'],
            'national_id_number' => ['nullable', 'string', 'max:255'],
            'address' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:255'],
            'state' => ['nullable', 'string', 'max:255'],
            'country' => ['nullable', 'string', 'max:255'],
            'postal_code' => ['nullable', 'string', 'max:60'],
            'status' => ['required', 'string', Rule::in(['pending', 'under_review', 'approved', 'rejected'])],
        ];
    }

    private function nullableMemberFields(): array
    {
        return [
            'email',
            'phone_number',
            'date_of_birth',
            'national_id_number',
            'address',
            'city',
            'state',
            'country',
            'postal_code',
            'kyc_status',
            'bvn',
            'nin',
            'id_type',
            'id_number',
            'id_expiry_date',
            'employment_status',
            'monthly_income',
            'employer_name',
            'proof_of_address_type',
            'next_of_kin_name',
            'next_of_kin_relationship',
            'next_of_kin_phone',
            'next_of_kin_address',
        ];
    }

    private function nullableMemberRequestFields(): array
    {
        return [
            'other_names',
            'title',
            'email',
            'phone_number',
            'date_of_birth',
            'national_id_number',
            'address',
            'city',
            'state',
            'country',
            'postal_code',
        ];
    }

    private function normalizeEditableValue(string $field, mixed $value, array $nullableFields): mixed
    {
        if (is_string($value)) {
            $value = trim($value);
        }

        if (in_array($field, $nullableFields, true) && ($value === '' || $value === null)) {
            return null;
        }

        return $value;
    }

    private function ensureUserFieldUniqueness(?string $userId, string $field, mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        $column = $field === 'phone_number' ? 'phone' : $field;
        if (!in_array($column, ['email', 'phone'], true)) {
            return null;
        }

        $query = User::query()->where($column, (string) $value);
        if ($userId) {
            $query->where('id', '!=', $userId);
        }

        if ($query->exists()) {
            return $column === 'email'
                ? 'Email already exists on another user.'
                : 'Phone number already exists on another user.';
        }

        return null;
    }

    private function syncMemberUserAfterFieldUpdate(Member $member, string $field, mixed $value): void
    {
        $member->loadMissing('user');
        $user = $member->user;

        if (!$user) {
            return;
        }

        $updates = [];

        if (in_array($field, ['first_name', 'last_name'], true)) {
            $updates['name'] = $this->memberName(
                (string) $member->first_name,
                (string) $member->last_name,
                (string) $user->name
            );
        }

        if ($field === 'email') {
            $updates['email'] = $value;
        }

        if ($field === 'phone_number') {
            $updates['phone'] = $value;
        }

        if (!empty($member->organization_id) && !$user->organization_id) {
            $updates['organization_id'] = (string) $member->organization_id;
        }

        if (!empty($updates)) {
            $user->update($updates);
        }
    }

    private function syncMemberRequestUserAfterFieldUpdate(MemberRequest $memberRequest, string $field, mixed $value): void
    {
        $memberRequest->loadMissing('user');
        $user = $memberRequest->user;

        if (!$user) {
            return;
        }

        $updates = [];

        if (in_array($field, ['first_name', 'last_name'], true)) {
            $updates['name'] = $this->memberName(
                (string) $memberRequest->first_name,
                (string) $memberRequest->last_name,
                (string) $user->name
            );
        }

        if ($field === 'email') {
            $updates['email'] = $value;
        }

        if ($field === 'phone_number') {
            $updates['phone'] = $value;
        }

        if (!empty($memberRequest->organization_id) && !$user->organization_id) {
            $updates['organization_id'] = (string) $memberRequest->organization_id;
        }

        if (!empty($updates)) {
            $user->update($updates);
        }
    }

    private function editableFieldDisplay(string $field, mixed $value): string
    {
        if ($value === null || $value === '') {
            return '-';
        }

        if (in_array($field, ['date_of_birth', 'id_expiry_date'], true)) {
            try {
                return Carbon::parse((string) $value)->format('Y-m-d');
            } catch (\Throwable $e) {
                return (string) $value;
            }
        }

        if ($field === 'monthly_income') {
            return number_format((float) $value, 2);
        }

        if (in_array($field, ['status', 'kyc_status'], true)) {
            return (string) Str::of((string) $value)->replace('_', ' ')->title();
        }

        return (string) $value;
    }

    private function renderMembersPage(Request $request, string $defaultTab): View
    {
        $this->authorizeAccess($request);

        $organizationId = $this->organizationId($request);
        $canManageAll = $this->canManageAll($request->user());

        $activeTab = (string) $request->query('tab', $defaultTab);
        if (!in_array($activeTab, ['members', 'requests'], true)) {
            $activeTab = $defaultTab;
        }

        $membersQuery = Member::query()
            ->withDeactivated()
            ->with(['user:id,name,email,phone'])
            ->latest();
        $this->scopeByOrganization($membersQuery, $organizationId, $canManageAll);

        $requestsQuery = MemberRequest::query()
            ->withDeactivated()
            ->with(['user:id,name,email,phone'])
            ->latest();
        $this->scopeByOrganization($requestsQuery, $organizationId, $canManageAll);

        $members = $membersQuery->limit(500)->get([
            'id',
            'organization_id',
            'user_id',
            'first_name',
            'last_name',
            'email',
            'phone_number',
            'status',
            'kyc_status',
            'created_at',
            'updated_at',
        ]);

        $memberRequests = $requestsQuery->limit(500)->get([
            'id',
            'organization_id',
            'user_id',
            'first_name',
            'last_name',
            'email',
            'phone_number',
            'status',
            'created_at',
            'updated_at',
        ]);

        $memberItems = $members
            ->map(fn (Member $member): array => $this->memberViewItem($member))
            ->values();

        $memberRequestItems = $memberRequests
            ->map(fn (MemberRequest $memberRequest): array => $this->memberRequestViewItem($memberRequest))
            ->values();

        $memberStatusCounts = $memberItems->countBy(fn (array $item): string => $this->normalizeStatus($item['status'] ?? null, 'active'));
        $requestStatusCounts = $memberRequestItems->countBy(fn (array $item): string => $this->normalizeStatus($item['status'] ?? null, 'pending'));

        $totalMembers = $memberItems->count();
        $activeMembers = (int) ($memberStatusCounts->get('active') ?? 0);
        $deactivatedMembers = max(0, $totalMembers - $activeMembers);

        $totalRequests = $memberRequestItems->count();
        $pendingRequests = (int) ($requestStatusCounts->get('pending') ?? 0);
        $approvedRequests = (int) ($requestStatusCounts->get('approved') ?? 0);
        $rejectedRequests = (int) ($requestStatusCounts->get('rejected') ?? 0);

        $membersByStatus = $memberStatusCounts
            ->map(fn ($value, $label): array => [
                'label' => (string) Str::of($label)->replace('_', ' ')->title(),
                'value' => (int) $value,
            ])
            ->values();

        $requestsByStatus = $requestStatusCounts
            ->map(fn ($value, $label): array => [
                'label' => (string) Str::of($label)->replace('_', ' ')->title(),
                'value' => (int) $value,
            ])
            ->values();

        return view('codizium-core::pages.core.members', [
            'activeTab' => $activeTab,
            'organizationId' => $organizationId,
            'canManageAll' => $canManageAll,
            'items' => $memberItems,
            'memberRequests' => $memberRequestItems,
            'stats' => [
                'members' => $totalMembers,
                'activeMembers' => $activeMembers,
                'deactivatedMembers' => $deactivatedMembers,
                'memberRequests' => $totalRequests,
                'pendingMemberRequests' => $pendingRequests,
                'approvedMemberRequests' => $approvedRequests,
                'rejectedMemberRequests' => $rejectedRequests,
            ],
            'analytics' => [
                'membersByStatus' => $membersByStatus,
                'memberRequestsByStatus' => $requestsByStatus,
            ],
        ]);
    }

    private function memberViewItem(Member $member): array
    {
        $name = $this->memberName($member->first_name, $member->last_name, $member->user?->name);

        $kycStatus = $member->kyc_status;
        if ($kycStatus instanceof BackedEnum) {
            $kycStatus = $kycStatus->value;
        }

        return [
            'id' => (string) $member->id,
            'organization_id' => $member->organization_id ? (string) $member->organization_id : null,
            'user_id' => $member->user_id ? (string) $member->user_id : null,
            'first_name' => (string) ($member->first_name ?? ''),
            'last_name' => (string) ($member->last_name ?? ''),
            'name' => $name,
            'email' => (string) ($member->email ?: $member->user?->email ?: ''),
            'phone' => (string) ($member->phone_number ?: $member->user?->phone ?: ''),
            'status' => $this->memberStatus($member),
            'kyc_status' => $this->normalizeStatus((string) ($kycStatus ?? ''), 'pending'),
            'created_at' => optional($member->created_at)->toISOString(),
            'updated_at' => optional($member->updated_at)->toISOString(),
        ];
    }

    private function memberRequestViewItem(MemberRequest $memberRequest): array
    {
        return [
            'id' => (string) $memberRequest->id,
            'organization_id' => $memberRequest->organization_id ? (string) $memberRequest->organization_id : null,
            'user_id' => $memberRequest->user_id ? (string) $memberRequest->user_id : null,
            'first_name' => (string) ($memberRequest->first_name ?? ''),
            'last_name' => (string) ($memberRequest->last_name ?? ''),
            'name' => $this->memberName($memberRequest->first_name, $memberRequest->last_name, $memberRequest->user?->name),
            'email' => (string) ($memberRequest->email ?: $memberRequest->user?->email ?: ''),
            'phone' => (string) ($memberRequest->phone_number ?: $memberRequest->user?->phone ?: ''),
            'status' => $this->requestStatus($memberRequest),
            'created_at' => optional($memberRequest->created_at)->toISOString(),
            'updated_at' => optional($memberRequest->updated_at)->toISOString(),
        ];
    }

    private function memberPayload(Member $member): array
    {
        $item = $this->memberViewItem($member);

        return [
            'id' => $item['id'],
            'organization_id' => $item['organization_id'],
            'user_id' => $item['user_id'],
            'name' => $item['name'],
            'email' => $item['email'],
            'phone' => $item['phone'],
            'status' => $item['status'],
            'meta' => [
                'first_name' => $item['first_name'],
                'last_name' => $item['last_name'],
                'kyc_status' => $item['kyc_status'],
            ],
            'created_at' => $item['created_at'],
            'updated_at' => $item['updated_at'],
        ];
    }

    private function memberRequestPayload(MemberRequest $memberRequest): array
    {
        $item = $this->memberRequestViewItem($memberRequest);

        return [
            'id' => $item['id'],
            'organization_id' => $item['organization_id'],
            'user_id' => $item['user_id'],
            'name' => $item['name'],
            'email' => $item['email'],
            'phone' => $item['phone'],
            'status' => $item['status'],
            'meta' => [
                'first_name' => $item['first_name'],
                'last_name' => $item['last_name'],
            ],
            'created_at' => $item['created_at'],
            'updated_at' => $item['updated_at'],
        ];
    }

    private function createUserFromMemberRequest(MemberRequest $memberRequest, ?string $organizationId): User
    {
        $name = $this->memberName($memberRequest->first_name, $memberRequest->last_name, null);
        $email = strtolower((string) ($memberRequest->email ?? ''));

        if ($email === '') {
            $email = $this->generateUniqueEmail($name);
        }

        $existing = User::query()->where('email', $email)->first();
        if ($existing) {
            $this->syncUserFromMemberRequest($existing, $memberRequest, $organizationId);
            return $existing;
        }

        return User::create([
            'name' => $name,
            'email' => $email,
            'phone' => $memberRequest->phone_number,
            'username' => $this->generateUniqueUsername($name),
            'password' => Hash::make(Str::random(40)),
            'organization_id' => $organizationId,
        ]);
    }

    private function syncUserFromMemberRequest(User $user, MemberRequest $memberRequest, ?string $organizationId): void
    {
        $updates = [];

        $name = $this->memberName($memberRequest->first_name, $memberRequest->last_name, null);
        if ($name !== '' && $name !== (string) $user->name) {
            $updates['name'] = $name;
        }

        $email = strtolower((string) ($memberRequest->email ?? ''));
        if ($email !== '' && $email !== (string) $user->email) {
            $emailExists = User::query()
                ->where('email', $email)
                ->where('id', '!=', $user->id)
                ->exists();

            if (!$emailExists) {
                $updates['email'] = $email;
            }
        }

        $phone = (string) ($memberRequest->phone_number ?? '');
        if ($phone !== '' && $phone !== (string) $user->phone) {
            $updates['phone'] = $phone;
        }

        if ($organizationId && !$user->organization_id) {
            $updates['organization_id'] = $organizationId;
        }

        if (!empty($updates)) {
            $user->update($updates);
        }
    }

    private function generateUniqueUsername(string $name): string
    {
        $base = Str::slug($name, '.');
        $base = strtolower(trim($base, '.'));
        if ($base === '') {
            $base = 'member';
        }

        $candidate = $base.'.'.strtolower(Str::random(5));

        while (User::query()->where('username', $candidate)->exists()) {
            $candidate = $base.'.'.strtolower(Str::random(5));
        }

        return $candidate;
    }

    private function generateUniqueEmail(string $name): string
    {
        $baseEmail = function_exists('generate_email')
            ? generate_email($name)
            : strtolower(Str::slug($name !== '' ? $name : 'member', '.')).'@app.local';

        $baseEmail = strtolower(trim($baseEmail));
        if ($baseEmail === '') {
            $baseEmail = 'member@app.local';
        }

        if (!User::query()->where('email', $baseEmail)->exists()) {
            return $baseEmail;
        }

        [$localPart, $domainPart] = array_pad(explode('@', $baseEmail, 2), 2, 'app.local');
        $localPart = $localPart !== '' ? $localPart : 'member';

        do {
            $candidate = $localPart.'.'.strtolower(Str::random(5)).'@'.$domainPart;
        } while (User::query()->where('email', $candidate)->exists());

        return $candidate;
    }

    private function assignMemberRole(User $user): void
    {
        if (!method_exists($user, 'hasRole') || !method_exists($user, 'assignRole')) {
            return;
        }

        if ($user->hasRole('member')) {
            return;
        }

        try {
            $user->assignRole('member');
        } catch (\Throwable $e) {
            Log::warning('Failed to assign member role', [
                'user_id' => $user->id,
                'error' => $e->getMessage(),
            ]);
        }
    }

    private function syncMemberOrganization(Member $member, ?string $organizationId): void
    {
        if (!$organizationId || (string) $member->organization_id === (string) $organizationId) {
            return;
        }

        Member::withoutEvents(function () use ($member, $organizationId): void {
            $member->forceFill([
                'organization_id' => $organizationId,
            ])->save();
        });
    }

    private function canManageAll($user): bool
    {
        return (bool) ($user && method_exists($user, 'hasRole') && $user->hasRole('super-admin'));
    }

    private function authorizeAccess(Request $request): void
    {
        $user = $request->user();

        if (!$user) {
            abort(403);
        }

        if ($this->canManageAll($user)) {
            return;
        }

        if (method_exists($user, 'hasAnyRole') && $user->hasAnyRole(['organization-admin', 'admin'])) {
            return;
        }

        abort(403);
    }

    private function organizationId(Request $request): ?string
    {
        $organizationId = $request->user()?->organization_id
            ?? $request->user()?->member?->organization_id
            ?? (function_exists('organization') ? optional(organization())->id : null);

        return $organizationId ? (string) $organizationId : null;
    }

    private function organizationName(Request $request): string
    {
        $name = (string) (optional(function_exists('organization') ? organization() : null)->name ?? '');

        if ($name !== '') {
            return $name;
        }

        return (string) config('app.name', 'Organization');
    }

    private function scopeByOrganization(Builder $query, ?string $organizationId, bool $canManageAll): void
    {
        if ($canManageAll) {
            $query->withoutGlobalScope(OrganizationScope::class);
            return;
        }

        if ($organizationId) {
            $query->where('organization_id', $organizationId);
            return;
        }

        $query->whereRaw('1 = 0');
    }

    private function normalizeStatus(?string $value, string $fallback): string
    {
        $normalized = strtolower(trim((string) $value));
        $normalized = str_replace(' ', '_', $normalized);

        return $normalized !== '' ? $normalized : $fallback;
    }

    private function memberName(?string $firstName, ?string $lastName, ?string $fallback = null): string
    {
        $name = trim((string) ($firstName ?? '').' '.(string) ($lastName ?? ''));

        if ($name !== '') {
            return $name;
        }

        return trim((string) ($fallback ?? ''));
    }

    private function memberStatus(Member $member): string
    {
        $status = $this->normalizeStatus((string) $member->getAttribute('status'), 'active');

        if (in_array($status, ['active', 'deactivated'], true)) {
            return $status;
        }

        return $status;
    }

    private function requestStatus(MemberRequest $memberRequest): string
    {
        return $this->normalizeStatus((string) $memberRequest->getAttribute('status'), 'pending');
    }

    private function webSuccessResponse(Request $request, string $message, array $data = []): JsonResponse|RedirectResponse
    {
        if ($this->expectsJson($request)) {
            return response()->json([
                'status' => 'success',
                'message' => $message,
                'data' => $data,
            ]);
        }

        return back()->with('status', $message);
    }

    private function webErrorResponse(Request $request, string $message, int $status): JsonResponse|RedirectResponse
    {
        if ($this->expectsJson($request)) {
            return response()->json([
                'status' => 'error',
                'message' => $message,
            ], $status);
        }

        return back()->withErrors(['member' => $message])->withInput();
    }

    private function expectsJson(Request $request): bool
    {
        return $request->expectsJson() || $request->ajax();
    }
}
