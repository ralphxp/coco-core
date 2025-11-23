@props([
    'email' => '',
    'amount' => 0,
    'currency' => 'NGN',
    'reference' => \Finance::paystack()->generateTransferReference(),
    'metadata' => [],
])
<div>
    <button type="button" class="btn btn-primary paystack-payment-button">
        Pay with Paystack
    </button>


    @push('scripts')
        <script src="https://js.paystack.co/v1/inline.js"></script>
        <script>
            $(document).on('click', '.paystack-payment-button', function() {
                payWithPaystack();
            });
            let metadata = {!! json_encode($metadata) !!}
            let update_endpoint = '';

            function payWithPaystack() {
                let handler = PaystackPop.setup({
                    key: "{{ env('PAYSTACK_PUBLIC_KEY') }}",
                    email: "{{ $email }}",
                    amount: {{ $amount * 100 }},
                    currency: '{{ $currency }}',
                    ref: '{{ $reference }}',
                    metadata: metadata,
                    callback: function(response) {
                        console.log(response);
                        let callback_url = response.redirecturl;
                        let ref = response.reference;
                        Swal.fire({
                            title: 'Do not referesh.',
                            html: 'Processing your transaction...',
                            allowOutsideClick: false,
                            allowEscapeKey: false,
                            showConfirmButton: false,
                            didOpen: () => Swal.showLoading()
                        });
                        let data = {
                            account_id: metadata.account_id,
                            'type': 'deposit',
                            'amount': {{ $amount }},
                            'currency': 'NGN',
                            'reference': ref,
                            'status': 'pending'
                        }
                        $.ajax({
                            url: "{{ route('transactions.store') }}",
                            method: 'post',
                            data: data,
                            success: function(res) {
                                verify_payment(callback_url);
                            },
                            error: function(xhr) {
                                Swal.fire('', xhr.responseJSON.message, 'error');
                            }
                        });
                    },
                    onClose: function() {
                        let ref = "{{ $reference }}";
                        Swal.fire({
                            title: 'Please wait',
                            html: 'Rolling back transaction',
                            allowOutsideClick: false,
                            allowEscapeKey: false,
                            showConfirmButton: false,
                            didOpen: () => Swal.showLoading()
                        });
                        let data = {
                            account_id: metadata.account_id,
                            'type': 'deposit',
                            'amount': {{ $amount }},
                            'currency': 'NGN',
                            'reference': ref,
                            'status': 'cancelled'
                        }
                        $.ajax({
                            url: "{{ route('transactions.store') }}",
                            method: 'post',
                            data: data,
                            success: function(res) {
                                Swal.fire('', 'Cancelled.', 'warning').then(() => window.location
                                    .reload());
                            },
                            error: function(xhr) {
                                Swal.fire('', xhr.responseJSON.message, 'error');
                            }
                        });
                    }
                });
                handler.openIframe();
            }

            function verify_payment(callback_url) {
                Swal.fire({
                    title: 'Do not referesh.',
                    html: 'verifying and crediting your account...',
                    allowOutsideClick: false,
                    allowEscapeKey: false,
                    showConfirmButton: false,
                    didOpen: () => Swal.showLoading()
                });
                $.ajax({
                    url: callback_url,
                    method: 'get',
                    success: function(res) {
                        Swal.fire('', 'Account credited.', 'success').then(() => window.location
                            .reload());
                    },
                    error: function(xhr) {
                        Swal.fire('', xhr.responseJSON.message, 'error');
                    }
                });
            }
        </script>
    @endpush
</div>
