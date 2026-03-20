@php
    $member = user()->member;
    $kycStatus = $member?->kyc_status ?? 'none';
    $kycStatusColor = match ($kycStatus) {
        'verified' => 'success',
        'pending' => 'warning',
        'rejected' => 'danger',
        default => 'secondary',
    };
@endphp

<div class="tab-pane fade" role="tabpanel" id="kyc" aria-labelledby="kyc-tab">
    <div class="row">
        <div class="col-md-12 grid-margin">
            <div class="card rounded">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="card-title mb-0">KYC Information</h5>
                    <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#kycSubmissionModal">
                        <i data-lucide="plus-circle" class="icon-sm me-1"></i> Submit KYC
                    </button>
                </div>
                <div class="card-body">
                    @if ($member)
                        <div class="row">
                            <div class="col-md-3 col-sm-6 mb-3">
                                <div class="border rounded p-3 h-100">
                                    <label class="fs-11px fw-bolder text-uppercase text-muted d-block">KYC
                                        Status</label>
                                    <p class="mb-0"><span
                                            class="badge bg-{{ $kycStatusColor }}">{{ ucfirst($kycStatus->value) }}</span>
                                    </p>
                                </div>
                            </div>
                            <div class="col-md-3 col-sm-6 mb-3">
                                <div class="border rounded p-3 h-100">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <label
                                            class="fs-11px fw-bolder text-uppercase text-muted d-block">BVN</label>
                                        <a href="#" id="edit-btn" data-field="bvn"
                                            data-val="{{ $member->bvn ?? '' }}" class=""><i
                                                class="icon-md text-primary" data-lucide="edit"></i></a>
                                    </div>

                                    <p class="mb-0">{{ $member->bvn ?? 'N/A' }}</p>
                                </div>
                            </div>
                            <div class="col-md-3 col-sm-6 mb-3">
                                <div class="border rounded p-3 h-100">
                                    <label
                                        class="fs-11px fw-bolder text-uppercase text-muted d-block">NIN</label>
                                    <p class="mb-0">{{ $member->nin ?? 'N/A' }}</p>
                                </div>
                            </div>
                            <div class="col-md-3 col-sm-6 mb-3">
                                <div class="border rounded p-3 h-100">
                                    <label class="fs-11px fw-bolder text-uppercase text-muted d-block">ID
                                        Type</label>
                                    <p class="mb-0">{{ $member->id_type ?? 'N/A' }}</p>
                                </div>
                            </div>
                            <div class="col-md-3 col-sm-6 mb-3">
                                <div class="border rounded p-3 h-100">
                                    <label class="fs-11px fw-bolder text-uppercase text-muted d-block">ID
                                        Number</label>
                                    <p class="mb-0">{{ $member->id_number ?? 'N/A' }}</p>
                                </div>
                            </div>
                            <div class="col-md-3 col-sm-6 mb-3">
                                <div class="border rounded p-3 h-100">
                                    <label class="fs-11px fw-bolder text-uppercase text-muted d-block">ID
                                        Expiry Date</label>
                                    <p class="mb-0">{{ $member->id_expiry_date ?? 'N/A' }}</p>
                                </div>
                            </div>
                            <div class="col-md-3 col-sm-6 mb-3">
                                <div class="border rounded p-3 h-100">
                                    <label
                                        class="fs-11px fw-bolder text-uppercase text-muted d-block">Submitted
                                        At</label>
                                    <p class="mb-0">
                                        {{ $member->kyc_submitted_at ? $member->kyc_submitted_at->format('M d, Y') : 'N/A' }}
                                    </p>
                                </div>
                            </div>
                            <div class="col-md-3 col-sm-6 mb-3">
                                <div class="border rounded p-3 h-100">
                                    <label
                                        class="fs-11px fw-bolder text-uppercase text-muted d-block">Verified
                                        At</label>
                                    <p class="mb-0">
                                        {{ $member->kyc_verified_at ? $member->kyc_verified_at->format('M d, Y') : 'N/A' }}
                                    </p>
                                </div>
                            </div>
                            <div class="col-md-3 col-sm-6 mb-3">
                                <div class="border rounded p-3 h-100">
                                    <label
                                        class="fs-11px fw-bolder text-uppercase text-muted d-block">Voters
                                        Card Number</label>
                                    <p class="mb-0">{{ $member->voters_card_number ?? 'N/A' }}</p>
                                </div>
                            </div>
                            <div class="col-md-3 col-sm-6 mb-3">
                                <div class="border rounded p-3 h-100">
                                    <label
                                        class="fs-11px fw-bolder text-uppercase text-muted d-block">Proof
                                        of Address Type</label>
                                    <p class="mb-0">{{ $member->proof_of_address_type ?? 'N/A' }}</p>
                                </div>
                            </div>
                            @if ($member->kyc_rejection_reason)
                                <div class="col-md-12 mb-3">
                                    <div class="border rounded p-3 border-danger">
                                        <label
                                            class="fs-11px fw-bolder text-uppercase text-danger d-block">Rejection
                                            Reason</label>
                                        <p class="mb-0 text-danger">{{ $member->kyc_rejection_reason }}
                                        </p>
                                    </div>
                                </div>
                            @endif
                        </div>
                    @else
                        <p class="text-muted">No member profile found.</p>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>

@include('codizium-core::pages.profile.partials.kyc-modal')
