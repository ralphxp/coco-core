<div class="tab-pane fade" role="tabpanel" id="account" aria-labelledby="account-tab">
    <div class="row">
        <div class="col-md-12 grid-margin">
            <div class="card rounded mb-3">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="card-title mb-0">{{ $account->name }}</h5>
                    <span class="badge bg-{{ $account->is_active ? 'success' : 'secondary' }}">
                        {{ $account->is_active ? 'Active' : 'Inactive' }}
                    </span>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-3 col-sm-6 mb-3">
                            <div class="border rounded p-3 h-100">
                                <label class="fs-11px fw-bolder text-uppercase text-muted d-block">Account
                                    Number</label>
                                <p class="mb-0 fs-5 fw-bold">{{ $account->account_number }}</p>
                            </div>
                        </div>
                        <div class="col-md-3 col-sm-6 mb-3">
                            <div class="border rounded p-3 h-100">
                                <label class="fs-11px fw-bolder text-uppercase text-muted d-block">Bank
                                    Name</label>
                                <p class="mb-0 fw-bold">{{ $account->bank_name }}</p>
                            </div>
                        </div>
                        <div class="col-md-3 col-sm-6 mb-3">
                            <div class="border rounded p-3 h-100">
                                <label
                                    class="fs-11px fw-bolder text-uppercase text-muted d-block">Currency</label>
                                <p class="mb-0">{{ $account->currency }}</p>
                            </div>
                        </div>
                        <div class="col-md-3 col-sm-6 mb-3">
                            <div class="border rounded p-3 h-100">
                                <label class="fs-11px fw-bolder text-uppercase text-muted d-block">Account
                                    Type</label>
                                <p class="mb-0">{{ $account->account_type ?? 'N/A' }}</p>
                            </div>
                        </div>
                    </div>
                    <hr>
                    <div class="row">
                        <div class="col-md-4 col-sm-6 mb-3">
                            <div class="border rounded p-3 h-100 bg-light">
                                <label class="fs-11px fw-bolder text-uppercase text-muted d-block">Current
                                    Balance</label>
                                <p class="mb-0 fs-4 fw-bold text-success">
                                    {{ $account->currency }} {{ number_format($account->balance, 2) }}
                                </p>
                            </div>
                        </div>
                        <div class="col-md-4 col-sm-6 mb-3">
                            <div class="border rounded p-3 h-100 bg-light">
                                <label
                                    class="fs-11px fw-bolder text-uppercase text-muted d-block">Available
                                    Balance</label>
                                <p class="mb-0 fs-4 fw-bold text-primary">
                                    {{ $account->currency }}
                                    {{ number_format($account->available_balance, 2) }}
                                </p>
                            </div>
                        </div>
                        <div class="col-md-4 col-sm-6 mb-3">
                            <div class="border rounded p-3 h-100 bg-light">
                                <label class="fs-11px fw-bolder text-uppercase text-muted d-block">Hold
                                    Balance</label>
                                <p class="mb-0 fs-4 fw-bold text-warning">
                                    {{ $account->currency }}
                                    {{ number_format($account->hold_balance ?? 0, 2) }}
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
