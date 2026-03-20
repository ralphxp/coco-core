<div class="tab-pane fade" role="tabpanel" id="transactions" aria-labelledby="transactions-tab">
    <div class="row">
        @forelse($transactions as $txn)
            <div class="col-md-6 col-sm-12 mb-3">
                <div class="card rounded h-100">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-start mb-2">
                            <div class="d-flex align-items-center">
                                <div class="me-3">
                                    <i data-lucide="{{ in_array($txn->type, ['deposit', 'credit']) ? 'arrow-down-circle' : 'arrow-up-circle' }}"
                                        class="icon-lg text-{{ in_array($txn->type, ['deposit', 'credit']) ? 'success' : 'danger' }}"></i>
                                </div>
                                <div>
                                    <p class="mb-0 fw-bold fs-5">{{ ucfirst($txn->type) }}</p>
                                    <p class="mb-0 text-muted fs-11px">{{ $txn->reference }}</p>
                                </div>
                            </div>
                            <span
                                class="badge bg-{{ $txn->status === 'success' ? 'success' : ($txn->status === 'pending' ? 'warning' : 'danger') }}">
                                {{ $txn->status }}
                            </span>
                        </div>
                        <hr>
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <label
                                    class="fs-11px fw-bolder text-uppercase text-muted d-block">Amount</label>
                                <p
                                    class="mb-0 fs-4 fw-bold {{ in_array($txn->type, ['deposit', 'credit']) ? 'text-success' : 'text-danger' }}">
                                    {{ in_array($txn->type, ['deposit', 'credit']) ? '+' : '-' }}{{ $txn->currency }}
                                    {{ number_format($txn->amount, 2) }}
                                </p>
                            </div>
                            <div class="text-end">
                                <label
                                    class="fs-11px fw-bolder text-uppercase text-muted d-block">Date</label>
                                <p class="mb-0 text-muted">{{ $txn->created_at->format('M d, Y') }}</p>
                                <p class="mb-0 text-muted fs-11px">{{ $txn->created_at->format('H:i') }}
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        @empty
            <div class="col-md-12">
                <div class="card rounded">
                    <div class="card-body text-center py-5">
                        <i data-lucide="receipt" class="icon-lg text-muted mb-3"></i>
                        <p class="text-muted">No transactions found.</p>
                    </div>
                </div>
            </div>
        @endforelse
    </div>
</div>
