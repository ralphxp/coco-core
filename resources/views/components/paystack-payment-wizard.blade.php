@props([
    'email' => '',
    'amount' => 0,
    'currency' => 'NGN',
    'reference' => uniqid('paystack_'),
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

            function payWithPaystack() {
                let handler = PaystackPop.setup({
                    key: "{{ env('PAYSTACK_PUBLIC_KEY') }}",
                    email: 'ralph@coco.ng',
                    amount: {{ $amount * 100 }},
                    currency: '{{ $currency }}',
                    ref: '{{ $reference }}',
                    metadata: {
                        custom_fields: {!! json_encode($metadata) !!}
                    },
                    callback: function(response) {
                        console.log(response);
                    },
                    onClose: function() {}
                });
                handler.openIframe();
            }
        </script>
    @endpush
</div>
