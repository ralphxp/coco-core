# Paystack Integration

This document provides a comprehensive guide to using the Paystack integration in the CocoCore application.

## Table of Contents

1. [Installation](#installation)
2. [Configuration](#configuration)
3. [Basic Usage](#basic-usage)
4. [Payment Operations](#payment-operations)
5. [Transfer Operations](#transfer-operations)
6. [Dedicated Accounts](#dedicated-accounts)
7. [Subscriptions](#subscriptions)
8. [Webhook Handling](#webhook-handling)
9. [Error Handling](#error-handling)
10. [Testing](#testing)

## Installation

### Prerequisites

- PHP 8.1+
- Laravel 9.x or higher
- Composer
- Paystack account with API credentials

### Setup

1. Add the service provider to your `config/app.php`:

```php
'providers' => [
    // ...
    Codizium\CocoCore\Providers\PaystackServiceProvider::class,
],
```

2. Add the facade to your `config/app.php`:

```php
'aliases' => [
    // ...
    'Paystack' => Codizium\CocoCore\Facades\Paystack::class,
],
```

3. Publish the configuration:

```bash
php artisan vendor:publish --tag=paystack-config
```

## Configuration

### Environment Variables

Add the following to your `.env` file:

```env
# Paystack Configuration
PAYSTACK_SECRET_KEY=your_secret_key_here
PAYSTACK_PUBLIC_KEY=your_public_key_here
PAYSTACK_TIMEOUT=30
PAYSTACK_RETRY_COUNT=3
PAYSTACK_LOGGING=true
PAYSTACK_DEFAULT_CURRENCY=NGN
PAYSTACK_WEBHOOK_SECRET=your_webhook_secret
```

### Configuration File

The configuration file is located at `config/paystack.php`:

```php
return [
    'secret_key' => env('PAYSTACK_SECRET_KEY', ''),
    'public_key' => env('PAYSTACK_PUBLIC_KEY', ''),
    'timeout' => 30,
    'retry_count' => 3,
    'logging' => true,
    'currency' => 'NGN',
    // ... more options
];
```

## Basic Usage

### Using Dependency Injection

```php
use Codizium\CocoCore\Interfaces\PaystackManagerInterface;

class PaymentController extends Controller
{
    protected PaystackManagerInterface $paystack;

    public function __construct(PaystackManagerInterface $paystack)
    {
        $this->paystack = $paystack;
    }
}
```

### Using the Facade

```php
use Codizium\CocoCore\Facades\Paystack;

// Initialize a payment
$response = Paystack::initializePayment([
    'amount' => 1000,
    'email' => 'customer@example.com',
    'reference' => Paystack::generateTransactionReference('order'),
    'callback_url' => route('payment.callback'),
]);

// Get the authorization URL
$authUrl = $response['authorization_url'];
```

### Creating Instance Manually

```php
use Codizium\CocoCore\Services\PaystackManager;

$paystack = PaystackManager::fromConfig([
    'secret_key' => 'your_key',
    'timeout' => 30,
    'retry_count' => 3,
]);
```

## Payment Operations

### Initialize Payment

```php
$payment = Paystack::initializePayment([
    'amount' => 5000, // Amount in kobo (multiply by 100 for NGN)
    'email' => 'customer@example.com',
    'reference' => Paystack::generateTransactionReference('order_123'),
    'callback_url' => route('payment.callback'),
    'currency' => 'NGN',
    'metadata' => [
        'order_id' => 123,
        'custom_fields' => [
            [
                'display_name' => 'Order ID',
                'variable_name' => 'order_id',
                'value' => 123,
            ],
        ],
    ],
]);

// Get the authorization URL to redirect the user
$authUrl = $payment['authorization_url'];
$reference = $payment['reference'];
```

### Initialize Payment with Retry

```php
$payment = Paystack::initializePaymentWithRetry(
    [
        'amount' => 5000,
        'email' => 'customer@example.com',
        'reference' => Paystack::generateTransactionReference('order_123'),
        'callback_url' => route('payment.callback'),
    ],
    $maxRetries = 3,
    $timeout = 30
);
```

### Verify Transaction

```php
$verification = Paystack::verifyTransaction('reference_here');

if ($verification['status'] === true && $verification['data']['status'] === 'success') {
    // Payment successful
    $amount = $verification['data']['amount'];
    $transactionId = $verification['data']['id'];
    $customerEmail = $verification['data']['customer']['email'];
}
```

### List Transactions

```php
$transactions = Paystack::listTransactions([
    'page' => 1,
    'perPage' => 20,
    'status' => 'success',
    'from_date' => '2024-01-01',
    'to_date' => '2024-12-31',
]);
```

## Transfer Operations

### Create Transfer Recipient

```php
$recipient = Paystack::createTransferRecipient([
    'type' => 'account_number',
    'name' => 'John Doe',
    'account_number' => '1234567890',
    'bank_code' => '058', // Zenith Bank
    'currency' => 'NGN',
]);
```

### Initiate Transfer

```php
$transfer = Paystack::initiateTransfer([
    'amount' => 5000,
    'recipient' => 'RCP_xxxxxxxxxxxxx', // Recipient code from createTransferRecipient
    'reason' => 'Payment for services',
]);
```

### Finalize Transfer (for OTP required transfers)

```php
$finalized = Paystack::finalizeTransfer([
    'transfer_code' => 'TRF_xxxxxxxxxxxxx',
    'otp' => '123456',
]);
```

### Bulk Transfer

```php
$bulkTransfer = Paystack::bulkTransfer([
    'currency' => 'NGN',
    'transfers' => [
        [
            'amount' => 5000,
            'recipient' => 'RCP_xxxxxxxxxxxxx1',
            'reason' => 'Payment 1',
        ],
        [
            'amount' => 3000,
            'recipient' => 'RCP_xxxxxxxxxxxxx2',
            'reason' => 'Payment 2',
        ],
    ],
]);
```

### Verify Transfer

```php
$verification = Paystack::verifyTransfer('reference_here');
```

### Fetch Transfer Details

```php
$transfer = Paystack::fetchTransfer('TRF_xxxxxxxxxxxxx');
```

### Resolve NUBAN Account

```php
$resolution = Paystack::resolveNUBANAccount([
    'account_number' => '1234567890',
    'bank_code' => '058',
]);
```

### Get List of Banks

```php
$banks = Paystack::getBanks();
```

## Dedicated Accounts

### Create Dedicated Account

```php
$account = Paystack::createDedicatedAccount([
    'email' => 'customer@example.com',
    'first_name' => 'John',
    'last_name' => 'Doe',
    'phone' => '+2341234567890',
    'preferred_bank' => 'wema-bank', // or 'sterling-bank'
]);
```

### Assign Dedicated Account

```php
$assigned = Paystack::assignDedicatedAccount([
    'customer' => 'CUS_xxxxxxxxxxxxx', // Customer code
    'account_number' => '1234567890',
    'bank_code' => '058',
]);
```

### List Dedicated Accounts

```php
$accounts = Paystack::listDedicatedAccounts([
    'page' => 1,
    'perPage' => 20,
]);
```

### Fetch Dedicated Account

```php
$account = Paystack::fetchDedicatedAccount('1234567890');
```

### Query Dedicated Account Transactions

```php
$transactions = Paystack::queryDedicatedAccountTransactions('1234567890', [
    'from' => '2024-01-01',
    'to' => '2024-12-31',
]);
```

### Deactivate Dedicated Account

```php
$deactivated = Paystack::deactivateDedicatedAccount('123456');
```

### Split Transaction (DVA)

```php
$split = Paystack::splitDVATransaction([
    'split_code' => 'SPLIT_xxxxxxxxxxxxx',
    'account_number' => '1234567890',
    'subaccount' => 'ACCT_xxxxxxxxxxxxx',
    'share' => 20, // Percentage or fixed amount
]);
```

### Remove Split Transaction

```php
$removed = Paystack::removeSplitDVATransaction([
    'split_code' => 'SPLIT_xxxxxxxxxxxxx',
    'account_number' => '1234567890',
]);
```

## Subscriptions

### Create Subscription

```php
$subscription = Paystack::createSubscription([
    'customer' => 'CUS_xxxxxxxxxxxxx', // Customer code
    'plan' => 'PLN_xxxxxxxxxxxxx', // Plan code
]);
```

### Get Subscription

```php
$subscription = Paystack::getSubscription('SUB_xxxxxxxxxxxxx');
```

### List Subscriptions

```php
$subscriptions = Paystack::getSubscriptions([
    'page' => 1,
    'perPage' => 20,
    'customer' => 'CUS_xxxxxxxxxxxxx',
    'status' => 'active',
]);
```

### Cancel Subscription

```php
$cancelled = Paystack::cancelSubscription('SUB_xxxxxxxxxxxxx');
```

### Activate Subscription

```php
$activated = Paystack::activateSubscription('SUB_xxxxxxxxxxxxx', 'authorization_code');
```

## Customer Management

### Create or Update Customer

```php
$customer = Paystack::createOrUpdateCustomer([
    'email' => 'customer@example.com',
    'first_name' => 'John',
    'last_name' => 'Doe',
    'phone' => '+2341234567890',
]);
```

### Get Customer

```php
$customer = Paystack::getCustomer('CUS_xxxxxxxxxxxxx');
```

### Validate Bank Account

```php
$validation = Paystack::validateBankAccount([
    'customer_code' => 'CUS_xxxxxxxxxxxxx',
    'bank' => '058',
    'account_number' => '1234567890',
    'country' => 'NG',
    'bvn' => '12345678901', // Bank Verification Number
]);
```

## Webhook Handling

### Setup Webhook Route

```php
// routes/web.php
Route::post('/webhooks/paystack', [WebhookController::class, 'handle']);
```

### Handle Webhook

```php
use Codizium\CocoCore\Facades\Paystack;

class WebhookController extends Controller
{
    public function handle(Request $request)
    {
        $result = Paystack::handleWebhook($request);
        
        if ($result['status'] === 'error') {
            return response()->json(['status' => 'error'], 400);
        }
        
        // Process the event
        $event = $result['event'] ?? null;
        $data = $result['data'] ?? [];
        
        switch ($event) {
            case 'charge.success':
                // Handle successful payment
                $transactionId = $data['id'];
                $amount = $data['amount'];
                break;
                
            case 'charge.failed':
                // Handle failed payment
                break;
                
            case 'transfer.success':
                // Handle successful transfer
                break;
                
            case 'transfer.failed':
                // Handle failed transfer
                break;
        }
        
        return response()->json(['status' => 'success']);
    }
}
```

### Validate Webhook Signature

```php
$isValid = Paystack::validateWebhookSignature($request);

if (!$isValid) {
    // Invalid signature - reject request
    abort(401, 'Invalid webhook signature');
}
```

## Error Handling

### Try-Catch Pattern

```php
use Codizium\CocoCore\Facades\Paystack;
use Codizium\CocoCore\Exceptions\Paystack\PaymentException;
use Codizium\CocoCore\Exceptions\Paystack\PaystackAPIException;

try {
    $payment = Paystack::initializePayment($data);
    
    // Process successful payment
    return redirect($payment['authorization_url']);
    
} catch (PaymentException $e) {
    // Handle payment-specific errors
    Log::error('Payment Error', [
        'message' => $e->getMessage(),
        'code' => $e->getErrorCode(),
        'context' => $e->getContext(),
    ]);
    
    return back()->withErrors(['payment' => $e->getMessage()]);
    
} catch (PaystackAPIException $e) {
    // Handle API errors
    Log::error('Paystack API Error', [
        'message' => $e->getMessage(),
        'status' => $e->getStatusCode(),
    ]);
    
    return back()->withErrors(['api' => 'Payment service unavailable']);
    
} catch (\Exception $e) {
    // Handle other errors
    Log::error('Unexpected Error', [
        'message' => $e->getMessage(),
        'trace' => $e->getTraceAsString(),
    ]);
    
    return back()->withErrors(['error' => 'An unexpected error occurred']);
}
```

### Exception Types

- `PaystackAPIException` - General API errors
- `PaymentException` - Payment processing errors
- `TransferException` - Transfer-related errors
- `RefundException` - Refund operation errors
- `SubscriptionException` - Subscription management errors
- `DedicatedAccountException` - Dedicated account errors

### Check for Permanent Failures

```php
$verification = Paystack::verifyTransaction($reference);

if (Paystack::isPermanentFailure($verification)) {
    // Don't retry, this is a permanent error
    return handlePermanentFailure($verification);
}
```

### Handle Verification Failure

```php
$result = Paystack::handleVerificationFailure(
    $reference,
    'transaction',
    ['order_id' => 123]
);

if ($result['requires_rollback']) {
    // Perform rollback operations
    rollbackOrder(123);
}
```

## Testing

### Unit Testing

```php
use Codizium\CocoCore\Services\PaystackManager;
use Codizium\CocoCore\Exceptions\Paystack\PaymentException;

class PaystackTest extends TestCase
{
    protected PaystackManager $paystack;

    public function setUp(): void
    {
        parent::setUp();
        
        $this->paystack = PaystackManager::fromConfig([
            'secret_key' => 'test_secret_key',
            'logging' => false,
        ]);
    }

    public function testGenerateTransactionReference(): void
    {
        $reference = $this->paystack->generateTransactionReference('test');
        
        $this->assertStringStartsWith('test_', $reference);
        $this->assertNotEmpty($reference);
    }

    public function testPaymentInitialization(): void
    {
        $payment = $this->paystack->initializePayment([
            'amount' => 1000,
            'email' => 'test@example.com',
            'reference' => 'test_ref',
        ]);
        
        $this->assertArrayHasKey('authorization_url', $payment);
    }

    public function testInvalidPaymentThrowsException(): void
    {
        $this->expectException(PaymentException::class);
        
        $this->paystack->initializePayment([
            'amount' => 1000,
            // Missing required fields
        ]);
    }
}
```

### Integration Testing

```php
class PaystackIntegrationTest extends TestCase
{
    /** @test */
    public function it_processes_real_payment(): void
    {
        // This test uses real sandbox API
        $payment = Paystack::initializePayment([
            'amount' => 100,
            'email' => 'test@example.com',
            'reference' => Paystack::generateTransactionReference('integration_test'),
            'callback_url' => route('payment.callback'),
        ]);
        
        // Assert payment was initiated
        $this->assertNotEmpty($payment['authorization_url']);
    }
}
```

## Logging

### Built-in Logging

The Paystack manager automatically logs all API requests and responses:

```php
// Configure logging in config/paystack.php
'logging' => true,

// Custom log level will be used based on the operation
// - Errors: error level
// - Requests/Responses: debug level
```

### Custom Logger

```php
Paystack::setLogger(function ($type, $data) {
    // Send to your preferred logging service
    \Log::channel('paystack')->info("[$type]", $data);
});
```

## Best Practices

1. **Always verify webhooks** - Validate the webhook signature before processing
2. **Use sandbox for testing** - Always test with sandbox credentials first
3. **Handle all exceptions** - Implement proper error handling for all operations
4. **Generate unique references** - Use the built-in reference generator
5. **Log all transactions** - Keep audit logs of all API interactions
6. **Implement idempotency** - Use transaction references to prevent duplicate processing
7. **Set up proper timeouts** - Configure appropriate timeout values
8. **Implement retry logic** - The manager handles retries automatically
9. **Amount in kobo** - Paystack expects amounts in the smallest currency unit (kobo for NGN)

## API Endpoints Reference

| Operation | Method | Endpoint |
|-----------|--------|----------|
| Initialize Payment | POST | `/transaction/initialize` |
| Verify Transaction | GET | `/transaction/verify/{reference}` |
| Create Recipient | POST | `/transferrecipient` |
| Initiate Transfer | POST | `/transfer` |
| Finalize Transfer | POST | `/transfer/finalize_transfer` |
| Bulk Transfer | POST | `/transfer/bulk` |
| Verify Transfer | GET | `/transfer/verify/{reference}` |
| Create Dedicated Account | POST | `/dedicated_account` |
| List Dedicated Accounts | GET | `/dedicated_account` |
| Create Customer | POST | `/customer` |
| Create Subscription | POST | `/subscription` |

## Support

For issues and questions:
1. Check the [Paystack Documentation](https://paystack.com/docs)
2. Review the exception messages and context
3. Check application logs for detailed error information

## License

This integration is part of the CocoCore package and is licensed under the MIT license.
