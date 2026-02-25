@extends('layouts.app')

@section('title', ($context['isRequest'] ?? false ? 'Member Request Profile' : 'Member Profile').' | '.config('app.name'))

@section('content')
@php
    $isRequest = (bool) ($context['isRequest'] ?? false);
    $canApproveRequest = (bool) ($context['canApproveRequest'] ?? false);
    $backUrl = $isRequest ? route('core.members.requests') : route('core.members');
    $memberName = (string) ($profile['name'] ?? '-');
    $initials = collect(explode(' ', trim($memberName)))
        ->filter()
        ->map(fn (string $part): string => strtoupper(substr($part, 0, 1)))
        ->take(2)
        ->implode('');
    if ($initials === '') {
        $initials = 'MB';
    }
    $profileStatus = strtolower((string) ($profile['status'] ?? 'pending'));
    $kycStatus = strtolower((string) ($profile['kyc_status'] ?? 'pending'));
    $accountTotal = (int) $accounts->count();
    $accountBalanceTotal = (float) $accounts->sum('available_balance');
    $loanTotal = (int) $loans->count();
    $loanPrincipalTotal = (float) $loans->sum('amount');
    $loanOutstandingTotal = (float) $loans->sum('balance');
    $approveUrl = !empty($memberRequestItem['id']) ? route('core.members.requests.approve', ['id' => $memberRequestItem['id']]) : null;
    $rejectUrl = !empty($memberRequestItem['id']) ? route('core.members.requests.reject', ['id' => $memberRequestItem['id']]) : null;
    $editableTargetId = (string) ($isRequest ? ($profile['request_id'] ?? '') : ($profile['member_id'] ?? ''));
    $canInlineEdit = $editableTargetId !== '';
    $fieldUpdateUrl = $canInlineEdit
        ? ($isRequest
            ? route('core.members.requests.profile.field.update', ['id' => $editableTargetId])
            : route('core.members.profile.field.update', ['id' => $editableTargetId]))
        : null;
    $avatarUploadUrl = $canInlineEdit
        ? ($isRequest
            ? route('core.members.requests.profile.avatar.upload', ['id' => $editableTargetId])
            : route('core.members.profile.avatar.upload', ['id' => $editableTargetId]))
        : null;
    $profileFieldItems = [
        ['label' => 'First Name', 'field' => 'first_name', 'value' => $profile['first_name'] ?? '', 'type' => 'text'],
        ['label' => 'Last Name', 'field' => 'last_name', 'value' => $profile['last_name'] ?? '', 'type' => 'text'],
        ['label' => 'Email', 'field' => 'email', 'value' => $profile['email'] ?? '', 'type' => 'email'],
        ['label' => 'Phone', 'field' => 'phone_number', 'value' => $profile['phone'] ?? '', 'type' => 'text'],
        ['label' => 'Date of Birth', 'field' => 'date_of_birth', 'value' => $profile['date_of_birth'] ?? '', 'type' => 'date'],
        ['label' => 'National ID', 'field' => 'national_id_number', 'value' => $profile['national_id_number'] ?? '', 'type' => 'text'],
        ['label' => 'Address', 'field' => 'address', 'value' => $profile['address'] ?? '', 'type' => 'text'],
        ['label' => 'City', 'field' => 'city', 'value' => $profile['city'] ?? '', 'type' => 'text'],
        ['label' => 'State', 'field' => 'state', 'value' => $profile['state'] ?? '', 'type' => 'text'],
        ['label' => 'Country', 'field' => 'country', 'value' => $profile['country'] ?? '', 'type' => 'text'],
        ['label' => 'Postal Code', 'field' => 'postal_code', 'value' => $profile['postal_code'] ?? '', 'type' => 'text'],
    ];
    $statusField = [
        'label' => $isRequest ? 'Request Status' : 'Member Status',
        'field' => 'status',
        'value' => $isRequest ? ($profile['request_status'] ?? $profileStatus) : $profileStatus,
        'type' => 'text',
    ];
@endphp

<div class="card border-0 radius-12 shadow-1 mb-24">
    <div class="card-body p-24">
        @include('codizium-core::pages.core.partials.page-header', [
            'title' => $isRequest ? 'Member Request Profile' : 'Member Profile',
            'description' => $isRequest
                ? 'Review full profile, KYC context, account and loan activities before approval.'
                : 'View complete member profile, KYC state, accounts, loans, and timeline activities.',
            'actions' => '<a href="'.$backUrl.'" class="btn btn-outline-primary">Back to list</a>',
        ])

        @include('codizium-core::pages.core.partials.flash')

        <div class="card border radius-12 mb-16">
            <div class="card-body p-24">
                <div class="d-flex gap-24 flex-wrap align-items-start">
                    <div class="text-center" style="min-width: 180px;">
                        <div class="position-relative mx-auto mb-12" style="width: 104px; height: 104px;">
                            <div
                                id="memberProfileAvatarFallback"
                                class="d-flex align-items-center justify-content-center fw-bold text-xl text-white bg-primary-600 radius-50 {{ !empty($profile['avatar_url']) ? 'd-none' : '' }}"
                                style="width: 104px; height: 104px;"
                            >
                                {{ $initials }}
                            </div>
                            <img
                                id="memberProfileAvatarPreview"
                                src="{{ $profile['avatar_url'] ?? '' }}"
                                alt="Member Avatar"
                                class="radius-50 object-fit-cover {{ !empty($profile['avatar_url']) ? '' : 'd-none' }}"
                                style="width: 104px; height: 104px;"
                            >
                            @if ($canInlineEdit)
                                <button
                                    type="button"
                                    id="memberProfileAvatarEditBtn"
                                    class="btn btn-sm btn-primary position-absolute"
                                    style="right: -6px; bottom: -6px;"
                                    title="Upload avatar"
                                    aria-label="Upload avatar"
                                >
                                    <i class="ri-camera-line"></i>
                                </button>
                                <input type="file" id="memberProfileAvatarInput" class="d-none" accept="image/*">
                            @endif
                        </div>
                        <h6 class="mb-4" id="memberProfileName">{{ $memberName }}</h6>
                        <div class="d-flex flex-column gap-6 align-items-center">
                            <span id="memberProfileStatusBadge" class="badge {{ in_array($profileStatus, ['active', 'approved'], true) ? 'bg-success' : ($profileStatus === 'rejected' ? 'bg-danger' : 'bg-warning text-dark') }}">
                                {{ ucfirst(str_replace('_', ' ', $profileStatus)) }}
                            </span>
                            <span id="memberProfileKycBadge" class="badge {{ $kycStatus === 'verified' ? 'bg-success' : ($kycStatus === 'rejected' ? 'bg-danger' : 'bg-warning text-dark') }}">
                                KYC: {{ ucfirst(str_replace('_', ' ', $kycStatus)) }}
                            </span>
                        </div>
                    </div>

                    <div class="flex-grow-1">
                        <div class="row g-3">
                            @foreach ($profileFieldItems as $fieldItem)
                                @php
                                    $rawValue = (string) ($fieldItem['value'] ?? '');
                                    $displayValue = $rawValue !== '' ? $rawValue : '-';
                                    if (($fieldItem['field'] ?? '') === 'date_of_birth' && $rawValue !== '') {
                                        try {
                                            $displayValue = \Illuminate\Support\Carbon::parse($rawValue)->format('Y-m-d');
                                        } catch (\Throwable $e) {
                                            $displayValue = $rawValue;
                                        }
                                    }
                                @endphp
                                <div class="col-md-6">
                                    <div class="member-inline-field" data-field="{{ $fieldItem['field'] }}" data-type="{{ $fieldItem['type'] }}">
                                        <div class="d-flex align-items-center justify-content-between gap-2">
                                            <div class="text-secondary-light text-sm">{{ $fieldItem['label'] }}</div>
                                            @if ($canInlineEdit)
                                                <button type="button" class="btn btn-xs btn-light js-inline-edit" title="Edit {{ strtolower($fieldItem['label']) }}" aria-label="Edit {{ strtolower($fieldItem['label']) }}">
                                                    <i class="ri-edit-line"></i>
                                                </button>
                                            @endif
                                        </div>
                                        <div class="d-flex align-items-center gap-2 mt-1">
                                            <span class="fw-semibold js-inline-display">{{ $displayValue }}</span>
                                            <input type="{{ $fieldItem['type'] }}" class="form-control form-control-sm js-inline-input d-none" value="{{ $rawValue }}">
                                            <button type="button" class="btn btn-sm btn-success d-none js-inline-save" title="Save" aria-label="Save"><i class="ri-save-line"></i></button>
                                            <button type="button" class="btn btn-sm btn-light d-none js-inline-cancel" title="Cancel" aria-label="Cancel"><i class="ri-close-line"></i></button>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                            <div class="col-md-6">
                                @php
                                    $statusRaw = (string) ($statusField['value'] ?? '');
                                    $statusDisplay = $statusRaw !== '' ? ucfirst(str_replace('_', ' ', $statusRaw)) : '-';
                                @endphp
                                <div class="member-inline-field" data-field="{{ $statusField['field'] }}" data-type="{{ $statusField['type'] }}">
                                    <div class="d-flex align-items-center justify-content-between gap-2">
                                        <div class="text-secondary-light text-sm">{{ $statusField['label'] }}</div>
                                        @if ($canInlineEdit)
                                            <button type="button" class="btn btn-xs btn-light js-inline-edit" title="Edit {{ strtolower($statusField['label']) }}" aria-label="Edit {{ strtolower($statusField['label']) }}">
                                                <i class="ri-edit-line"></i>
                                            </button>
                                        @endif
                                    </div>
                                    <div class="d-flex align-items-center gap-2 mt-1">
                                        <span class="fw-semibold js-inline-display">{{ $statusDisplay }}</span>
                                        <input type="text" class="form-control form-control-sm js-inline-input d-none" value="{{ $statusRaw }}">
                                        <button type="button" class="btn btn-sm btn-success d-none js-inline-save" title="Save" aria-label="Save"><i class="ri-save-line"></i></button>
                                        <button type="button" class="btn btn-sm btn-light d-none js-inline-cancel" title="Cancel" aria-label="Cancel"><i class="ri-close-line"></i></button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                @if ($isRequest && $canApproveRequest && $approveUrl && $rejectUrl)
                    <div class="mt-20 pt-16 border-top d-flex gap-2 justify-content-end">
                        <button type="button" class="btn btn-danger" id="memberProfileRejectBtn" data-url="{{ $rejectUrl }}" title="Reject member request" aria-label="Reject member request">
                            <i class="ri-close-line"></i>
                        </button>
                        <button type="button" class="btn btn-success" id="memberProfileApproveBtn" data-url="{{ $approveUrl }}" title="Approve member request" aria-label="Approve member request">
                            <i class="ri-check-line"></i>
                        </button>
                    </div>
                @endif
            </div>
        </div>

        <ul class="nav nav-pills bordered-tab mb-16" id="memberProfileTabs" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link active" id="member-profile-kyc-tab" data-bs-toggle="pill" data-bs-target="#member-profile-kyc-pane" type="button" role="tab" aria-controls="member-profile-kyc-pane" aria-selected="true">
                    <i class="ri-shield-check-line me-6"></i>KYC
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="member-profile-account-tab" data-bs-toggle="pill" data-bs-target="#member-profile-account-pane" type="button" role="tab" aria-controls="member-profile-account-pane" aria-selected="false">
                    <i class="ri-bank-card-line me-6"></i>Account
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="member-profile-loans-tab" data-bs-toggle="pill" data-bs-target="#member-profile-loans-pane" type="button" role="tab" aria-controls="member-profile-loans-pane" aria-selected="false">
                    <i class="ri-hand-coin-line me-6"></i>Loans
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="member-profile-activity-tab" data-bs-toggle="pill" data-bs-target="#member-profile-activity-pane" type="button" role="tab" aria-controls="member-profile-activity-pane" aria-selected="false">
                    <i class="ri-time-line me-6"></i>Activity
                </button>
            </li>
        </ul>

        <div class="tab-content">
            <div class="tab-pane fade show active" id="member-profile-kyc-pane" role="tabpanel" aria-labelledby="member-profile-kyc-tab">
                <div class="card border radius-12">
                    <div class="card-body p-20">
                        @if (!($kyc['available'] ?? false))
                            <div class="alert alert-info mb-0">KYC details are not yet available for this record.</div>
                        @else
                            <div class="row g-3 mb-16">
                                <div class="col-md-3 col-6">
                                    <div class="p-12 border radius-8">
                                        <div class="text-secondary-light text-sm">KYC Status</div>
                                        <div class="fw-semibold">{{ ucfirst(str_replace('_', ' ', (string) ($kyc['status'] ?? 'pending'))) }}</div>
                                    </div>
                                </div>
                                <div class="col-md-3 col-6">
                                    <div class="p-12 border radius-8">
                                        <div class="text-secondary-light text-sm">Submitted</div>
                                        <div class="fw-semibold">{{ !empty($kyc['submitted_at']) ? \Illuminate\Support\Carbon::parse($kyc['submitted_at'])->format('Y-m-d H:i') : '-' }}</div>
                                    </div>
                                </div>
                                <div class="col-md-3 col-6">
                                    <div class="p-12 border radius-8">
                                        <div class="text-secondary-light text-sm">Verified</div>
                                        <div class="fw-semibold">{{ !empty($kyc['verified_at']) ? \Illuminate\Support\Carbon::parse($kyc['verified_at'])->format('Y-m-d H:i') : '-' }}</div>
                                    </div>
                                </div>
                                <div class="col-md-3 col-6">
                                    <div class="p-12 border radius-8">
                                        <div class="text-secondary-light text-sm">Verified By</div>
                                        <div class="fw-semibold">{{ $kyc['verified_by'] ?: '-' }}</div>
                                    </div>
                                </div>
                            </div>

                            @if (!empty($kyc['rejection_reason']))
                                <div class="alert alert-danger">{{ $kyc['rejection_reason'] }}</div>
                            @endif

                            <div class="row g-3">
                                @foreach (($kyc['fields'] ?? []) as $label => $value)
                                    <div class="col-md-4 col-sm-6">
                                        <div class="text-secondary-light text-sm">{{ ucfirst(str_replace('_', ' ', (string) $label)) }}</div>
                                        <div class="fw-semibold">{{ $value ?: '-' }}</div>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            <div class="tab-pane fade" id="member-profile-account-pane" role="tabpanel" aria-labelledby="member-profile-account-tab">
                <div class="row g-3 mb-16">
                    <div class="col-md-4 col-6">
                        <div class="p-12 border radius-8">
                            <div class="text-secondary-light text-sm">Accounts</div>
                            <div class="fw-semibold">{{ $accountTotal }}</div>
                        </div>
                    </div>
                    <div class="col-md-4 col-6">
                        <div class="p-12 border radius-8">
                            <div class="text-secondary-light text-sm">Total Available Balance</div>
                            <div class="fw-semibold">{{ number_format($accountBalanceTotal, 2) }}</div>
                        </div>
                    </div>
                    <div class="col-md-4 col-6">
                        <div class="p-12 border radius-8">
                            <div class="text-secondary-light text-sm">Transactions</div>
                            <div class="fw-semibold">{{ $transactions->count() }}</div>
                        </div>
                    </div>
                </div>

                <div class="card border radius-12 mb-16">
                    <div class="card-header bg-transparent"><h6 class="mb-0">Accounts</h6></div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table id="memberProfileAccountsTable" class="table mb-0">
                                <thead>
                                    <tr>
                                        <th>Account Name</th>
                                        <th>Account Number</th>
                                        <th>Bank</th>
                                        <th>Type</th>
                                        <th>Available</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($accounts as $account)
                                        <tr>
                                            <td>{{ $account->name ?: '-' }}</td>
                                            <td>{{ $account->account_number ?: '-' }}</td>
                                            <td>{{ $account->bank_name ?: '-' }}</td>
                                            <td>{{ ucfirst(str_replace('_', ' ', (string) ($account->account_type ?: '-'))) }}</td>
                                            <td>{{ number_format((float) ($account->available_balance ?? 0), 2) }}</td>
                                            <td>
                                                <span class="badge {{ (bool) $account->is_active ? 'bg-success' : 'bg-secondary' }}">
                                                    {{ (bool) $account->is_active ? 'Active' : 'Inactive' }}
                                                </span>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="6" class="text-center py-4">No accounts found.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <div class="card border radius-12">
                    <div class="card-header bg-transparent"><h6 class="mb-0">Recent Transactions</h6></div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table id="memberProfileTransactionsTable" class="table mb-0">
                                <thead>
                                    <tr>
                                        <th>Transaction ID</th>
                                        <th>Account</th>
                                        <th>Type</th>
                                        <th>Status</th>
                                        <th>Amount</th>
                                        <th>Date</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($transactions as $transaction)
                                        <tr>
                                            <td>{{ $transaction->transaction_id ?: '-' }}</td>
                                            <td>{{ $transaction->account_id ?: '-' }}</td>
                                            <td>{{ ucfirst(str_replace('_', ' ', (string) ($transaction->type ?: '-'))) }}</td>
                                            <td>
                                                @php $transactionStatus = strtolower((string) ($transaction->status ?: 'pending')); @endphp
                                                <span class="badge {{ in_array($transactionStatus, ['completed', 'paid', 'success'], true) ? 'bg-success' : ($transactionStatus === 'failed' ? 'bg-danger' : 'bg-warning text-dark') }}">
                                                    {{ ucfirst(str_replace('_', ' ', $transactionStatus)) }}
                                                </span>
                                            </td>
                                            <td>{{ number_format((float) ($transaction->amount ?? 0), 2) }} {{ $transaction->currency ?: '' }}</td>
                                            <td>{{ optional($transaction->created_at)->format('Y-m-d H:i') ?: '-' }}</td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="6" class="text-center py-4">No transactions found.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <div class="tab-pane fade" id="member-profile-loans-pane" role="tabpanel" aria-labelledby="member-profile-loans-tab">
                <div class="row g-3 mb-16">
                    <div class="col-md-4 col-6">
                        <div class="p-12 border radius-8">
                            <div class="text-secondary-light text-sm">Loan Records</div>
                            <div class="fw-semibold">{{ $loanTotal }}</div>
                        </div>
                    </div>
                    <div class="col-md-4 col-6">
                        <div class="p-12 border radius-8">
                            <div class="text-secondary-light text-sm">Principal Total</div>
                            <div class="fw-semibold">{{ number_format($loanPrincipalTotal, 2) }}</div>
                        </div>
                    </div>
                    <div class="col-md-4 col-6">
                        <div class="p-12 border radius-8">
                            <div class="text-secondary-light text-sm">Outstanding</div>
                            <div class="fw-semibold">{{ number_format($loanOutstandingTotal, 2) }}</div>
                        </div>
                    </div>
                </div>

                <div class="card border radius-12">
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table id="memberProfileLoansTable" class="table mb-0">
                                <thead>
                                    <tr>
                                        <th>Reference</th>
                                        <th>Status</th>
                                        <th>Principal</th>
                                        <th>Outstanding</th>
                                        <th>Interest %</th>
                                        <th>Due Date</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($loans as $loan)
                                        @php $loanStatus = strtolower((string) ($loan->status_info ?: 'pending')); @endphp
                                        <tr>
                                            <td>{{ $loan->loan_reference ?: $loan->id }}</td>
                                            <td>
                                                <span class="badge {{ in_array($loanStatus, ['approved', 'active', 'disbursed', 'paid'], true) ? 'bg-success' : ($loanStatus === 'rejected' ? 'bg-danger' : 'bg-warning text-dark') }}">
                                                    {{ ucfirst(str_replace('_', ' ', $loanStatus)) }}
                                                </span>
                                            </td>
                                            <td>{{ number_format((float) ($loan->amount ?? 0), 2) }}</td>
                                            <td>{{ number_format((float) ($loan->balance ?? 0), 2) }}</td>
                                            <td>{{ number_format((float) ($loan->interest_rate ?? 0), 2) }}</td>
                                            <td>{{ !empty($loan->due_date) ? \Illuminate\Support\Carbon::parse($loan->due_date)->format('Y-m-d') : '-' }}</td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="6" class="text-center py-4">No loans found.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <div class="tab-pane fade" id="member-profile-activity-pane" role="tabpanel" aria-labelledby="member-profile-activity-tab">
                <div class="card border radius-12">
                    <div class="card-body p-20">
                        @if ($activities->isEmpty())
                            <div class="alert alert-info mb-0">No activity available for this profile yet.</div>
                        @else
                            <div class="d-flex flex-column gap-16">
                                @foreach ($activities as $activity)
                                    @php
                                        $activityStatus = strtolower((string) ($activity['status'] ?? 'pending'));
                                        $activityType = strtolower((string) ($activity['type'] ?? 'info'));
                                    @endphp
                                    <div class="d-flex align-items-start gap-12 pb-12 border-bottom">
                                        <span class="d-inline-flex align-items-center justify-content-center radius-50 {{ in_array($activityType, ['request', 'kyc'], true) ? 'bg-warning text-dark' : ($activityType === 'loan' ? 'bg-info text-white' : 'bg-primary-600 text-white') }}" style="width: 34px; height: 34px;">
                                            <i class="ri-time-line"></i>
                                        </span>
                                        <div class="flex-grow-1">
                                            <div class="d-flex align-items-center justify-content-between flex-wrap gap-6">
                                                <div class="fw-semibold">{{ $activity['title'] }}</div>
                                                <div class="text-secondary-light text-sm">{{ !empty($activity['at']) ? \Illuminate\Support\Carbon::parse($activity['at'])->format('Y-m-d H:i') : '-' }}</div>
                                            </div>
                                            <div class="text-secondary-light text-sm">{{ $activity['description'] ?: '-' }}</div>
                                        </div>
                                        <span class="badge {{ in_array($activityStatus, ['active', 'approved', 'verified', 'completed', 'paid'], true) ? 'bg-success' : ($activityStatus === 'rejected' ? 'bg-danger' : 'bg-secondary') }}">
                                            {{ ucfirst(str_replace('_', ' ', $activityStatus)) }}
                                        </span>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    (function () {
        const csrfToken = @json(csrf_token());
        const canInlineEdit = @json($canInlineEdit);
        const fieldUpdateUrl = @json($fieldUpdateUrl);
        const avatarUploadUrl = @json($avatarUploadUrl);

        function notifySuccess(message) {
            if (!message) {
                return;
            }

            if (window.cocoSwal?.success) {
                window.cocoSwal.success(message);
                return;
            }

            console.log(message);
        }

        function notifyError(message) {
            if (!message) {
                return;
            }

            if (window.cocoSwal?.error) {
                window.cocoSwal.error(message);
                return;
            }

            console.error(message);
        }

        function humanize(value) {
            const normalized = String(value || '').trim().replace(/_/g, ' ');
            if (!normalized) {
                return '-';
            }

            return normalized
                .split(' ')
                .filter(Boolean)
                .map((part) => part.charAt(0).toUpperCase() + part.slice(1))
                .join(' ');
        }

        function buildInitials(name) {
            const initials = String(name || '')
                .trim()
                .split(/\s+/)
                .filter(Boolean)
                .slice(0, 2)
                .map((part) => part.charAt(0).toUpperCase())
                .join('');

            return initials || 'MB';
        }

        function memberFieldDisplay(field) {
            const node = document.querySelector(`.member-inline-field[data-field="${field}"] .js-inline-display`);
            if (!node) {
                return '';
            }

            const value = String(node.textContent || '').trim();
            return value === '-' ? '' : value;
        }

        function refreshMemberHeader() {
            const firstName = memberFieldDisplay('first_name');
            const lastName = memberFieldDisplay('last_name');
            const fullName = `${firstName} ${lastName}`.trim() || @json($memberName);

            const nameNode = document.getElementById('memberProfileName');
            if (nameNode) {
                nameNode.textContent = fullName || '-';
            }

            const initialsNode = document.getElementById('memberProfileAvatarFallback');
            if (initialsNode) {
                initialsNode.textContent = buildInitials(fullName);
            }
        }

        function updateStatusBadge(status) {
            const badge = document.getElementById('memberProfileStatusBadge');
            if (!badge) {
                return;
            }

            const normalized = String(status || '').trim().toLowerCase().replace(/\s+/g, '_');
            const successStatuses = ['active', 'approved'];
            const dangerStatuses = ['rejected'];
            let className = 'badge ';

            if (successStatuses.includes(normalized)) {
                className += 'bg-success';
            } else if (dangerStatuses.includes(normalized)) {
                className += 'bg-danger';
            } else {
                className += 'bg-warning text-dark';
            }

            badge.className = className;
            badge.textContent = humanize(normalized);
        }

        function setInlineMode(container, editing, resetValue) {
            const display = container.querySelector('.js-inline-display');
            const input = container.querySelector('.js-inline-input');
            const editBtn = container.querySelector('.js-inline-edit');
            const saveBtn = container.querySelector('.js-inline-save');
            const cancelBtn = container.querySelector('.js-inline-cancel');

            if (!display || !input || !editBtn || !saveBtn || !cancelBtn) {
                return;
            }

            if (editing) {
                container.dataset.originalValue = String(input.value ?? '');
                container.dataset.originalDisplay = String(display.textContent ?? '').trim();

                display.classList.add('d-none');
                editBtn.classList.add('d-none');
                input.classList.remove('d-none');
                saveBtn.classList.remove('d-none');
                cancelBtn.classList.remove('d-none');
                input.focus();
                if (typeof input.select === 'function' && input.type !== 'date') {
                    input.select();
                }
                return;
            }

            if (resetValue) {
                input.value = container.dataset.originalValue || '';
                display.textContent = container.dataset.originalDisplay || '-';
            }

            display.classList.remove('d-none');
            editBtn.classList.remove('d-none');
            input.classList.add('d-none');
            saveBtn.classList.add('d-none');
            cancelBtn.classList.add('d-none');
        }

        function saveInlineField(container) {
            if (!fieldUpdateUrl) {
                notifyError('Field update endpoint is not available.');
                return;
            }

            const field = String(container.dataset.field || '').trim();
            const input = container.querySelector('.js-inline-input');
            const saveBtn = container.querySelector('.js-inline-save');
            const cancelBtn = container.querySelector('.js-inline-cancel');

            if (!field || !input || !saveBtn || !cancelBtn) {
                return;
            }

            const rawValue = String(input.value ?? '');
            let valueToSend = rawValue;
            if (field === 'email') {
                valueToSend = rawValue.trim().toLowerCase();
            }
            if (field === 'status' || field === 'kyc_status') {
                valueToSend = rawValue.trim().toLowerCase().replace(/\s+/g, '_');
            }

            saveBtn.disabled = true;
            cancelBtn.disabled = true;
            input.disabled = true;

            $.ajax({
                url: fieldUpdateUrl,
                method: 'POST',
                headers: { Accept: 'application/json' },
                data: {
                    _token: csrfToken,
                    field,
                    value: valueToSend,
                },
            }).done(function (response) {
                const payload = response?.data || {};
                const displayValue = String(payload.display ?? '').trim() || '-';
                const persistedValue = payload.value === null || payload.value === undefined ? '' : String(payload.value);
                const display = container.querySelector('.js-inline-display');

                if (display) {
                    display.textContent = displayValue;
                }

                input.value = persistedValue;
                setInlineMode(container, false, false);

                if (field === 'first_name' || field === 'last_name') {
                    refreshMemberHeader();
                }

                if (field === 'status') {
                    updateStatusBadge(payload.value ?? valueToSend);
                }

                notifySuccess(response?.message || 'Field updated successfully.');
            }).fail(function (xhr) {
                const message = xhr.responseJSON?.message
                    || xhr.responseJSON?.errors?.value?.[0]
                    || 'Failed to update field.';
                notifyError(message);
            }).always(function () {
                saveBtn.disabled = false;
                cancelBtn.disabled = false;
                input.disabled = false;
            });
        }

        function setupInlineEditing() {
            if (!canInlineEdit) {
                return;
            }

            const containers = document.querySelectorAll('.member-inline-field');
            containers.forEach(function (container) {
                const editBtn = container.querySelector('.js-inline-edit');
                const saveBtn = container.querySelector('.js-inline-save');
                const cancelBtn = container.querySelector('.js-inline-cancel');
                const input = container.querySelector('.js-inline-input');

                if (!editBtn || !saveBtn || !cancelBtn || !input) {
                    return;
                }

                editBtn.addEventListener('click', function () {
                    setInlineMode(container, true, false);
                });

                cancelBtn.addEventListener('click', function () {
                    setInlineMode(container, false, true);
                });

                saveBtn.addEventListener('click', function () {
                    saveInlineField(container);
                });

                input.addEventListener('keydown', function (event) {
                    if (event.key === 'Enter') {
                        event.preventDefault();
                        saveInlineField(container);
                    }

                    if (event.key === 'Escape') {
                        event.preventDefault();
                        setInlineMode(container, false, true);
                    }
                });
            });
        }

        function setupAvatarUpload() {
            if (!canInlineEdit || !avatarUploadUrl) {
                return;
            }

            const avatarEditBtn = document.getElementById('memberProfileAvatarEditBtn');
            const avatarInput = document.getElementById('memberProfileAvatarInput');
            const avatarPreview = document.getElementById('memberProfileAvatarPreview');
            const avatarFallback = document.getElementById('memberProfileAvatarFallback');

            if (!avatarEditBtn || !avatarInput) {
                return;
            }

            avatarEditBtn.addEventListener('click', function () {
                avatarInput.click();
            });

            avatarInput.addEventListener('change', function () {
                const file = avatarInput.files?.[0];
                if (!file) {
                    return;
                }

                const formData = new FormData();
                formData.append('_token', csrfToken);
                formData.append('avatar', file);

                avatarEditBtn.disabled = true;

                $.ajax({
                    url: avatarUploadUrl,
                    method: 'POST',
                    headers: { Accept: 'application/json' },
                    data: formData,
                    processData: false,
                    contentType: false,
                }).done(function (response) {
                    const avatarUrl = String(response?.data?.avatar_url || '').trim();
                    if (avatarPreview && avatarUrl) {
                        const withCacheBust = avatarUrl + (avatarUrl.includes('?') ? '&' : '?') + 't=' + Date.now();
                        avatarPreview.setAttribute('src', withCacheBust);
                        avatarPreview.classList.remove('d-none');
                    }

                    if (avatarFallback) {
                        avatarFallback.classList.add('d-none');
                    }

                    notifySuccess(response?.message || 'Avatar updated successfully.');
                }).fail(function (xhr) {
                    const message = xhr.responseJSON?.message || 'Failed to upload avatar.';
                    notifyError(message);
                }).always(function () {
                    avatarInput.value = '';
                    avatarEditBtn.disabled = false;
                });
            });
        }

        if (window.DataTable) {
            if (document.querySelector('#memberProfileAccountsTable')) {
                new DataTable('#memberProfileAccountsTable', { pageLength: 5, order: [[0, 'asc']] });
            }

            if (document.querySelector('#memberProfileTransactionsTable')) {
                new DataTable('#memberProfileTransactionsTable', { pageLength: 8, order: [[5, 'desc']] });
            }

            if (document.querySelector('#memberProfileLoansTable')) {
                new DataTable('#memberProfileLoansTable', { pageLength: 8, order: [[5, 'desc']] });
            }
        }

        const approveBtn = document.getElementById('memberProfileApproveBtn');
        const rejectBtn = document.getElementById('memberProfileRejectBtn');

        function submitRequestAction(url, successText) {
            if (!url) return;

            $.ajax({
                url,
                method: 'POST',
                data: { _token: @json(csrf_token()) },
                headers: { Accept: 'application/json' },
            }).done(function () {
                window.cocoSwal?.success(successText || 'Request action completed.');
                window.location.reload();
            }).fail(function (xhr) {
                const message = xhr.responseJSON?.message || 'Request action failed.';
                window.cocoSwal?.error(message);
            });
        }

        if (approveBtn) {
            approveBtn.addEventListener('click', function () {
                const url = approveBtn.getAttribute('data-url');
                window.cocoSwal.confirm({
                    title: 'Approve member request?',
                    text: 'This will convert the request into an active member.',
                    confirmButtonText: 'Yes, approve',
                }).then(function (confirmed) {
                    if (!confirmed) return;
                    submitRequestAction(url, 'Member request approved successfully.');
                });
            });
        }

        if (rejectBtn) {
            rejectBtn.addEventListener('click', function () {
                const url = rejectBtn.getAttribute('data-url');
                window.cocoSwal.confirm({
                    title: 'Reject member request?',
                    text: 'This request will be marked as rejected.',
                    confirmButtonText: 'Yes, reject',
                }).then(function (confirmed) {
                    if (!confirmed) return;
                    submitRequestAction(url, 'Member request rejected successfully.');
                });
            });
        }

        setupInlineEditing();
        setupAvatarUpload();
    })();
</script>
@endpush
