<div class="tab-pane fade" role="tabpanel" id="loans" aria-labelledby="loans-tab">
    <div class="row">
        @forelse($loans as $loan)
            <div class="col-md-6 col-sm-12 mb-3">
                <div class="card rounded h-100">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <div>
                            <h5 class="card-title mb-0">{{ $loan->loan_reference }}</h5>
                            <span
                                class="badge bg-{{ match ($loan->status_info) {'active' => 'success','disbursed' => 'primary','pending' => 'warning','rejected' => 'danger',default => 'secondary'} }}">
                                {{ ucfirst($loan->status_info) }}
                            </span>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-6 mb-3">
                                <div class="border rounded p-2 h-100">
                                    <label
                                        class="fs-11px fw-bolder text-uppercase text-muted d-block">Principal
                                        Amount</label>
                                    <p class="mb-0 fw-bold">₦{{ number_format($loan->amount, 2) }}</p>
                                </div>
                            </div>
                            <div class="col-6 mb-3">
                                <div class="border rounded p-2 h-100">
                                    <label
                                        class="fs-11px fw-bolder text-uppercase text-muted d-block">Interest
                                        Rate</label>
                                    <p class="mb-0">{{ $loan->interest_rate }}%</p>
                                </div>
                            </div>
                            <div class="col-6 mb-3">
                                <div class="border rounded p-2 h-100">
                                    <label
                                        class="fs-11px fw-bolder text-uppercase text-muted d-block">Current
                                        Balance</label>
                                    <p class="mb-0 fw-bold text-danger">
                                        ₦{{ number_format($loan->balance, 2) }}</p>
                                </div>
                            </div>
                            <div class="col-6 mb-3">
                                <div class="border rounded p-2 h-100">
                                    <label
                                        class="fs-11px fw-bolder text-uppercase text-muted d-block">Installment
                                        Amount</label>
                                    <p class="mb-0">₦{{ number_format($loan->installment_amount, 2) }}
                                    </p>
                                </div>
                            </div>
                            <div class="col-6 mb-3">
                                <div class="border rounded p-2 h-100">
                                    <label
                                        class="fs-11px fw-bolder text-uppercase text-muted d-block">Disbursement
                                        Date</label>
                                    <p class="mb-0">
                                        {{ $loan->disbursement_date ? \Carbon\Carbon::parse($loan->disbursement_date)->format('M d, Y') : 'N/A' }}
                                    </p>
                                </div>
                            </div>
                            <div class="col-6 mb-3">
                                <div class="border rounded p-2 h-100">
                                    <label class="fs-11px fw-bolder text-uppercase text-muted d-block">Due
                                        Date</label>
                                    <p class="mb-0">
                                        {{ $loan->due_date ? \Carbon\Carbon::parse($loan->due_date)->format('M d, Y') : 'N/A' }}
                                    </p>
                                </div>
                            </div>
                            <div class="col-6 mb-3">
                                <div class="border rounded p-2 h-100">
                                    <label class="fs-11px fw-bolder text-uppercase text-muted d-block">Next
                                        Payment Date</label>
                                    <p class="mb-0">
                                        {{ $loan->next_payment_date ? \Carbon\Carbon::parse($loan->next_payment_date)->format('M d, Y') : 'N/A' }}
                                    </p>
                                </div>
                            </div>
                            <div class="col-6 mb-3">
                                <div class="border rounded p-2 h-100">
                                    <label class="fs-11px fw-bolder text-uppercase text-muted d-block">Last
                                        Payment Date</label>
                                    <p class="mb-0">
                                        {{ $loan->last_payment_date ? \Carbon\Carbon::parse($loan->last_payment_date)->format('M d, Y') : 'N/A' }}
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        @empty
            <div class="col-md-12">
                <div class="card rounded">
                    <div class="card-body text-center py-5">
                        <i data-lucide="banknote" class="icon-lg text-muted mb-3"></i>
                        <p class="text-muted">No loans found.</p>
                    </div>
                </div>
            </div>
        @endforelse
    </div>
</div>
