<div class="tab-pane fade show active" role="tabpanel" id="about" aria-labelledby="about-tab">
    <div class="row">
        <div class="col-md-12 grid-margin">
            <div class="card rounded mb-3">
                <div class="card-header">
                    <h5 class="card-title mb-0">User Information</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-3 col-sm-6 mb-3">
                            <div class="border rounded p-3 h-100">
                                <label
                                    class="fs-11px fw-bolder text-uppercase text-muted d-block">Name</label>
                                <p class="mb-0 fw-bold">{{ user()->name }}</p>
                            </div>
                        </div>
                        <div class="col-md-3 col-sm-6 mb-3">
                            <div class="border rounded p-3 h-100">
                                <label
                                    class="fs-11px fw-bolder text-uppercase text-muted d-block">Email</label>
                                <p class="mb-0">{{ user()->email }}</p>
                            </div>
                        </div>
                        <div class="col-md-3 col-sm-6 mb-3">
                            <div class="border rounded p-3 h-100">
                                <label
                                    class="fs-11px fw-bolder text-uppercase text-muted d-block">Joined</label>
                                <p class="mb-0">{{ user()->created_at->format('M d, Y') }}</p>
                            </div>
                        </div>
                        <div class="col-md-3 col-sm-6 mb-3">
                            <div class="border rounded p-3 h-100">
                                <label
                                    class="fs-11px fw-bolder text-uppercase text-muted d-block">Status</label>
                                <p class="mb-0"><span class="badge bg-success">Active</span></p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-12 grid-margin">
            <div class="card rounded">
                <div class="card-header">
                    <h5 class="card-title mb-0">Member Information</h5>
                </div>
                <div class="card-body">
                    @php $member = user()->member @endphp
                    @if ($member)
                        <div class="row">
                            <div class="col-md-3 col-sm-6 mb-3">
                                <div class="border rounded p-3 h-100">
                                    <label
                                        class="fs-11px fw-bolder text-uppercase text-muted d-block">First
                                        Name</label>
                                    <p class="mb-0 fw-bold">{{ $member->first_name }}</p>
                                </div>
                            </div>
                            <div class="col-md-3 col-sm-6 mb-3">
                                <div class="border rounded p-3 h-100">
                                    <label class="fs-11px fw-bolder text-uppercase text-muted d-block">Last
                                        Name</label>
                                    <p class="mb-0 fw-bold">{{ $member->last_name }}</p>
                                </div>
                            </div>
                            <div class="col-md-3 col-sm-6 mb-3">
                                <div class="border rounded p-3 h-100">
                                    <label
                                        class="fs-11px fw-bolder text-uppercase text-muted d-block">Email</label>
                                    <p class="mb-0">{{ $member->email }}</p>
                                </div>
                            </div>
                            <div class="col-md-3 col-sm-6 mb-3">
                                <div class="border rounded p-3 h-100">
                                    <label
                                        class="fs-11px fw-bolder text-uppercase text-muted d-block">Phone</label>
                                    <p class="mb-0">{{ $member->phone_number }}</p>
                                </div>
                            </div>
                            <div class="col-md-3 col-sm-6 mb-3">
                                <div class="border rounded p-3 h-100">
                                    <label class="fs-11px fw-bolder text-uppercase text-muted d-block">Date
                                        of Birth</label>
                                    <p class="mb-0">{{ $member->date_of_birth ?? 'N/A' }}</p>
                                </div>
                            </div>
                            <div class="col-md-3 col-sm-6 mb-3">
                                <div class="border rounded p-3 h-100">
                                    <label
                                        class="fs-11px fw-bolder text-uppercase text-muted d-block">Address</label>
                                    <p class="mb-0">{{ $member->address ?? 'N/A' }}</p>
                                </div>
                            </div>
                            <div class="col-md-3 col-sm-6 mb-3">
                                <div class="border rounded p-3 h-100">
                                    <label
                                        class="fs-11px fw-bolder text-uppercase text-muted d-block">City</label>
                                    <p class="mb-0">{{ $member->city ?? 'N/A' }}</p>
                                </div>
                            </div>
                            <div class="col-md-3 col-sm-6 mb-3">
                                <div class="border rounded p-3 h-100">
                                    <label
                                        class="fs-11px fw-bolder text-uppercase text-muted d-block">State</label>
                                    <p class="mb-0">{{ $member->state ?? 'N/A' }}</p>
                                </div>
                            </div>
                            <div class="col-md-3 col-sm-6 mb-3">
                                <div class="border rounded p-3 h-100">
                                    <label
                                        class="fs-11px fw-bolder text-uppercase text-muted d-block">Country</label>
                                    <p class="mb-0">{{ $member->country ?? 'N/A' }}</p>
                                </div>
                            </div>
                            <div class="col-md-3 col-sm-6 mb-3">
                                <div class="border rounded p-3 h-100">
                                    <label
                                        class="fs-11px fw-bolder text-uppercase text-muted d-block">Postal
                                        Code</label>
                                    <p class="mb-0">{{ $member->postal_code ?? 'N/A' }}</p>
                                </div>
                            </div>
                            <div class="col-md-3 col-sm-6 mb-3">
                                <div class="border rounded p-3 h-100">
                                    <label
                                        class="fs-11px fw-bolder text-uppercase text-muted d-block">National
                                        ID</label>
                                    <p class="mb-0">{{ $member->national_id_number ?? 'N/A' }}</p>
                                </div>
                            </div>
                            <div class="col-md-3 col-sm-6 mb-3">
                                <div class="border rounded p-3 h-100">
                                    <label
                                        class="fs-11px fw-bolder text-uppercase text-muted d-block">Status</label>
                                    <p class="mb-0"><span
                                            class="badge bg-{{ $member->status === 'active' ? 'success' : 'warning' }}">{{ $member->status }}</span>
                                    </p>
                                </div>
                            </div>
                        </div>
                    @else
                        <p class="text-muted">No member profile found.</p>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
