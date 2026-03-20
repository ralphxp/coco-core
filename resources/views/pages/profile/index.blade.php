@extends('layouts.app')

@section('content')
    <div class="row">
        <div class="col-12 grid-margin">
            <div class="card">
                <div class="position-relative">

                    <div
                        class="d-flex justify-content-between align-items-center position-absolute top-90 w-100 px-2 px-md-4 mt-2">
                        <div>
                            <img src="https://placehold.co/100x100/2E5497/FFFFFF/PNG?text={{ strtoupper(substr(user()->name, 0, 2)) }}"
                                class="w-40px h-40px rounded-circle" alt="User Profile Image" width="48" height="48"
                                style="object-fit: cover;">
                            <span class="h4 ms-3 text-dark"></span>
                        </div>
                        <div class="d-none d-md-block">
                            <button type="button" class="btn btn-primary btn-icon-text" id="editProfileBtn">
                                <i data-lucide="edit" class="btn-icon-prepend"></i> Edit profile
                            </button>
                        </div>
                    </div>
                </div>
                <div class="d-flex justify-content-center p-3 rounded-bottom">
                    <ul class="nav nav-tabs profile-tabs m-0 p-0 border-bottom-0" role="tablist">
                        <li class="nav-item" role="presentation">
                            <a class="nav-link active d-flex align-items-center" id="about-tab" data-bs-toggle="tab"
                                href="#about" role="tab" aria-controls="about" aria-selected="true">
                                <i class="me-1 icon-md" data-lucide="user"></i>
                                <span class="pt-1px d-none d-md-inline">About</span>
                            </a>
                        </li>
                        <li class="nav-item ms-1 ps-1 border-start" role="presentation">
                            <a class="nav-link d-flex align-items-center" id="kyc-tab" data-bs-toggle="tab" href="#kyc"
                                role="tab" aria-controls="kyc" aria-selected="false">
                                <i class="me-1 icon-md" data-lucide="funnel"></i>
                                <span class="pt-1px d-none d-md-inline">KYC</span>
                            </a>
                        </li>
                        <li class="nav-item ms-1 ps-1 border-start" role="presentation">
                            <a class="nav-link d-flex align-items-center" id="account-tab" data-bs-toggle="tab"
                                href="#account" role="tab" aria-controls="account" aria-selected="false">
                                <i class="me-1 icon-md" data-lucide="boxes"></i>
                                <span class="pt-1px d-none d-md-inline">Account</span>
                            </a>
                        </li>
                        <li class="nav-item ms-1 ps-1 border-start" role="presentation">
                            <a class="nav-link d-flex align-items-center" id="loans-tab" data-bs-toggle="tab" href="#loans"
                                role="tab" aria-controls="loans" aria-selected="false">
                                <i class="me-1 icon-md" data-lucide="chart-line"></i>
                                <span class="pt-1px d-none d-md-inline">Loans</span>
                            </a>
                        </li>
                        <li class="nav-item ms-1 ps-1 border-start" role="presentation">
                            <a class="nav-link d-flex align-items-center" id="transactions-tab" data-bs-toggle="tab"
                                href="#transactions" role="tab" aria-controls="transactions" aria-selected="false">
                                <i class="me-1 icon-md" data-lucide="receipt"></i>
                                <span class="pt-1px d-none d-md-inline">Transactions</span>
                            </a>
                        </li>
                        <li class="nav-item ms-1 ps-1 border-start" role="presentation">
                            <a class="nav-link d-flex align-items-center" id="activities-tab" data-bs-toggle="tab"
                                href="#activities" role="tab" aria-controls="activities" aria-selected="false">
                                <i class="me-1 icon-md" data-lucide="list"></i>
                                <span class="pt-1px d-none d-md-inline">Activities</span>
                            </a>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
    <div class="row profile-body">
        <!-- left wrapper start -->
        <div class="d-none d-md-block col-md-4 col-xl-3 left-wrapper">
            <div class="card rounded">
                <div class="card-body">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <h6 class="card-title mb-0">About</h6>
                        <div class="dropdown">
                            <a type="button" id="dropdownMenuButton" data-bs-toggle="dropdown" aria-haspopup="true"
                                aria-expanded="false">
                                <i class="icon-lg text-secondary pb-3px" data-lucide="more-horizontal"></i>
                            </a>
                            <div class="dropdown-menu" aria-labelledby="dropdownMenuButton">
                                <a class="dropdown-item d-flex align-items-center" href="javascript:;" id="editProfileBtnDropdown">
                                    <i data-lucide="edit-2" class="icon-sm me-2"></i> <span>Edit</span>
                                </a>
                                <a class="dropdown-item d-flex align-items-center" href="javascript:;">
                                    <i data-lucide="eye" class="icon-sm me-2"></i> <span class="">View
                                        all</span></a>
                            </div>
                        </div>
                    </div>
                    @if (user()->hasArtifact('bio'))
                        <p>{{ user()->getArtifactValue('bio') }}</p>
                    @endif
                    <div class="mt-3">
                        <label class="fs-11px fw-bolder mb-0 text-uppercase">Joined:</label>
                        <p class="text-secondary">{{ user()->created_at->format('M d, Y') }}</p>
                    </div>
                    <div class="mt-3">
                        <label class="fs-11px fw-bolder mb-0 text-uppercase">Lives:</label>
                        <p class="text-secondary">{{ user()->member?->address }}</p>
                    </div>
                    <div class="mt-3">
                        <label class="fs-11px fw-bolder mb-0 text-uppercase">Email:</label>
                        <p class="text-secondary">{{ user()->email }}</p>
                    </div>
                    @if (user()->hasArtifact('website'))
                        <div class="mt-3">
                            <label class="fs-11px fw-bolder mb-0 text-uppercase">Website:</label>
                            <p class="text-secondary">{{ user()->getArtifactValue('website') }}</p>
                        </div>
                    @endif
                    @if (user()->hasArtifact('social_links'))
                        <div class="mt-3 d-flex social-links">
                            @foreach (json_decode(user()->getArtifactValue('social_links')) as $social)
                                <a href="{{ $social['link'] }}" class="btn btn-icon border btn-xs me-2">
                                    <i data-lucide="{{ $social['platform'] }}"></i>
                                </a>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>
        </div>
        <!-- left wrapper end -->
        <!-- middle wrapper start -->
        <div class="col-md-8 col-xl-8 middle-wrapper">
            <div class="tab-content">
                @include('codizium-core::pages.profile.partials.about')
                @include('codizium-core::pages.profile.partials.kyc')
                @include('codizium-core::pages.profile.partials.account')
                @include('codizium-core::pages.profile.partials.loans')
                @include('codizium-core::pages.profile.partials.transactions')
                @include('codizium-core::pages.profile.partials.activities')
            </div>
        </div>

    </div>
    
    <!-- Edit Profile Modal -->
    @include('codizium-core::pages.profile.partials.edit-profile-modal')
    
    <!-- Edit Field Modal (for individual field editing) -->
    <div class="modal fade" id="edit-modal" tabindex="-1" aria-labelledby="editModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="editModalLabel">Edit</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <input type="text" id="field" class="form-control" placeholder="click to edit">
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="button" class="btn btn-primary" id="save-btn">Save changes</button>
                </div>
            </div>
        </div>
    </div>
@endsection
@push('scripts')
    @include('codizium-core::pages.profile.partials.edit-profile-scripts')
    @include('codizium-core::pages.profile.partials.kyc-scripts')
@endpush
