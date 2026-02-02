# Flutterwave Integration

This document provides a comprehensive guide to using the Flutterwave integration in the CocoCore application.

## Table of Contents

1. [Installation](#installation)
2. [Configuration](#configuration)
3. [Basic Usage](#basic-usage)
4. [Payment Operations](#payment-operations)
5. [Transfer Operations](#transfer-operations)
6. [Virtual Cards](#virtual-cards)
7. [Bill Payments](#bill-payments)
8. [Subscriptions](#subscriptions)
9. [Webhook Handling](#webhook-handling)
10. [Error Handling](#error-handling)
11. [Testing](#testing)

## Installation

### Prerequisites

- PHP 8.1+
- Laravel 9.x or higher
- Composer
- Flutterwave account with API credentials

### Setup

1. Add the service provider to your `config/app.php`:

```php
'providers' => [
    // ...
    Codizium\CocoCore\Providers\FlutterwaveServiceProvider::class,
],
```

2. Add the facade to your `config/app.php`:

```php
'aliases' => [
    // ...
    'Flutterwave' => Codizium\CocoCore\Facades\Flutterwave::class,
],
```

3. Publish the configuration:

```bash
php artisan vendor:publish --tag=flutterwave-config
```

## Configuration

### Environment Variables

Add the following to your `.env` file:

```env
# Flutterwave Configuration
FLUTTERWAVE_SECRET_KEY=your_secret_key_here
FLUTTERWAVE_ENVIRONMENT=sandbox  # or 'live' for production
FLUTTERWAVE_TIMEOUT=30
FLUTTERWAVE_RETRY_COUNT=3
FLUTTERWAVE_LOGGING=true
FLUTTERWAVE_DEFAULT_CURRENCY=NGN
FLUTTERWAVE_WEBHOOK_SECRET=your_webhook_secret
```

### Configuration File

The configuration file is located at `config/flutterwave.php`:

```php
return [
    'secret_key' => env('FLUTTERWAVE_SECRET_KEY', ''),
    'environment' => env('FLUTTERWAVE_ENVIRONMENT', 'sandbox'),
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
use Codizium\CocoCore\Interfaces\FlutterwaveManagerInterface;

class PaymentController extends Controller
{
    protected FlutterwaveManagerInterface $flutterwave;

    public function __construct(FlutterwaveManagerInterface $flutterwave)
    {
        $this->flutterwave = $flutterwave;
    }
}
```

### Using the Facade

```php
use Codizium\CocoCore\Facades\Flutterwave;

// Initialize a payment
$response = Flutterwave::initializePayment([
    'amount' => 1000,
    'currency' => 'NGN',
    'tx_ref' => Flutterwave::generateTransactionReference('order'),
    'redirect_url' => route('payment.callback'),
    'customer' => [
        'email' => 'customer@example.com',
        'phonenumber' => '+2341234567890',
        'name' => 'John Doe',
    ],
]);
```

### Creating Instance Manually

```php
use Codizium\CocoCore\Services\FlutterwaveManager;

// Sandbox environment
$flutterwave = FlutterwaveManager::sandbox('your_secret_key');

// Live environment
$flutterwave = FlutterwaveManager::live('your_live_secret_key');

// From configuration
$flutterwave = FlutterwaveManager::fromConfig([
    'secret_key' => 'your_key',
    'environment' => 'sandbox',
]);
```

## Payment Operations

### Initialize Payment

```php
$payment = Flutterwave::initializePayment([
    'amount' => 5000,
    'currency' => 'NGN',
    'tx_ref' => Flutterwave::generateTransactionReference('order_123'),
    'redirect_url' => route('payment.callback'),
    'customer' => [
        'email' => 'customer@example.com',
        'phonenumber' => '+2341234567890',
        'name' => 'John Doe',
    ],
    'customizations' => [
        'title' => 'Order Payment',
        'description' => 'Payment for order #123',
        'logo' => 'https://yourdomain.com/logo.png',
    ],
]);

// Get the checkout link
$checkoutUrl = $payment['link'];
```

### Verify Payment

```php
// By transaction reference
$verification = Flutterwave::verifyPayment('txn_reference_here');

// By transaction ID
$verification = Flutterwave::verifyPaymentById('1234567');

if ($verification['status'] === 'successful') {
    // Payment successful
    $amount = $verification['amount'];
    $transactionId = $verification['id'];
}
```

### Process Card Payment

```php
$payment = Flutterwave::processCardPayment([
    'amount' => 1000,
    'currency' => 'NGN',
    'tx_ref' => Flutterwave::generateTransactionReference('card_payment'),
    'redirect_url' => route('payment.callback'),
    'customer' => [
        'email' => 'customer@example.com',
        'phonenumber' => '+2341234567890',
        'name' => 'John Doe',
    ],
    'card' => [
        'card_number' => '4184267413434246',
        'cvv' => '123',
        'expiry_month' => '09',
        'expiry_year' => '29',
        'pin' => '1234',
    ],
]);
```

### Process USSD Payment

```php
$payment = Flutterwave::processUssdPayment([
    'amount' => 1000,
    'currency' => 'NGN',
    'tx_ref' => Flutterwave::generateTransactionReference('ussd_payment'),
    'redirect_url' => route('payment.callback'),
    'customer' => [
        'email' => 'customer@example.com',
        'phonenumber' => '+2341234567890',
        'name' => 'John Doe',
    ],
    'account_bank' => '058', // Zenith Bank
]);
```

## Transfer Operations

### Initiate Transfer

```php
$transfer = Flutterwave::initiateTransfer([
    'amount' => 5000,
    'currency' => 'NGN',
    'account_bank' => '058', // Zenith Bank
    'account_number' => '1234567890',
    'beneficiary_name' => 'John Doe',
    'narration' => 'Payment for services',
    'reference' => Flutterwave::generateTransactionReference('transfer'),
]);
```

### Get Transfer Status

```php
$status = Flutterwave::getTransferStatus('transfer_id_here');
```

### Get All Transfers

```php
$transfers = Flutterwave::getTransfers([
    'page' => 1,
    'status' => 'successful',
    'from_date' => '2024-01-01',
    'to_date' => '2024-12-31',
]);
```

### Retry Failed Transfer

```php
$retry = Flutterwave::retryTransfer('transfer_id_here');
```

## Beneficiary Management

### Create Beneficiary

```php
$beneficiary = Flutterwave::createBeneficiary([
    'account_number' => '1234567890',
    'account_bank' => '058',
    'beneficiary_name' => 'John Doe',
    'currency' => 'NGN',
    'beneficiary_country' => 'NG',
]);
```

### Get Beneficiary

```php
$beneficiary = Flutterwave::getBeneficiary('beneficiary_id');
```

### Get All Beneficiaries

```php
$beneficiaries = Flutterwave::getBeneficiaries([
    'page' => 1,
    'beneficiary_type' => 'personal',
]);
```

### Delete Beneficiary

```php
$deleted = Flutterwave::deleteBeneficiary('beneficiary_id');
```

## Virtual Cards

### Create Virtual Card

```php
$card = Flutterwave::createVirtualCard([
    'currency' => 'NGN',
    'amount' => 10000,
    'billing_name' => 'John Doe',
    'billing_address' => '123 Main Street',
    'billing_city' => 'Lagos',
    'billing_state' => 'Lagos',
    'billing_postal_code' => '100001',
    'billing_country' => 'NG',
]);
```

### Get Card Details

```php
$card = Flutterwave::getVirtualCard('card_id');
```

### Get All Cards

```php
$cards = Flutterwave::getVirtualCards([
    'page' => 1,
    'status' => 'active',
]);
```

### Fund Card

```php
$funded = Flutterwave::fundVirtualCard('card_id', 5000, 'NGN');
```

### Withdraw from Card

```php
$withdrawn = Flutterwave::withdrawFromVirtualCard('card_id', 2000, 'NGN');
```

### Freeze/Unfreeze Card

```php
$frozen = Flutterwave::freezeVirtualCard('card_id');
$unfrozen = Flutterwave::unfreezeVirtualCard('card_id');
```

### Terminate Card

```php
$terminated = Flutterwave::terminateVirtualCard('card_id');
```

## Bill Payments

### Get Bill Categories

```php
$categories = Flutterwave::getBillCategories();
```

### Get Billers

```php
$billers = Flutterwave::getBillers('category_id');
```

### Get Bill Payment Items

```php
$items = Flutterwave::getBillPaymentItems('biller_id');
```

### Pay Bill

```php
$payment = Flutterwave::payBill([
    'country' => 'NG',
    'biller_code' => 'BILLER001',
    'customer_id' => '1234567890',
    'amount' => 500,
    'type' => 'airtime',
    'reference' => Flutterwave::generateTransactionReference('bill_payment'),
]);
```

## Subscriptions

### Create Subscription

```php
$subscription = Flutterwave::createSubscription([
    'plan_id' => 123,
    'customer_email' => 'customer@example.com',
    'start_date' => '2024-02-01',
]);
```

### Get Subscription

```php
$subscription = Flutterwave::getSubscription('subscription_id');
```

### Get All Subscriptions

```php
$subscriptions = Flutterwave::getSubscriptions([
    'page' => 1,
    'status' => 'active',
]);
```

### Cancel Subscription

```php
$cancelled = Flutterwave::cancelSubscription('subscription_id');
```

### Activate Subscription

```php
$activated = Flutterwave::activateSubscription('subscription_id');
```

## Webhook Handling

### Setup Webhook Route

```php
// routes/web.php
Route::post('/webhooks/flutterwave', [WebhookController::class, 'handle']);
```

### Handle Webhook

```php
use Codizium\CocoCore\Facades\Flutterwave;

class WebhookController extends Controller
{
    public function handle(Request $request)
    {
        $result = Flutterwave::handleWebhook($request);
        
        if ($result['status'] === 'error') {
            return response()->json(['status' => 'error'], 400);
        }
        
        // Process the event
        $event = $result['event'] ?? null;
        $data = $result['data'] ?? [];
        
        switch ($event) {
            case 'charge.completed':
                // Handle successful payment
                $transactionId = $data['id'];
                $amount = $data['amount'];
                break;
                
            case 'charge.failed':
                // Handle failed payment
                break;
                
            case 'transfer.completed':
                // Handle successful transfer
                break;
        }
        
        return response()->json(['status' => 'success']);
    }
}
```

### Validate Webhook Signature

```php
$isValid = Flutterwave::validateWebhookSignature($request);

if (!$isValid) {
    // Invalid signature - reject request
    abort(401, 'Invalid webhook signature');
}
```

## Error Handling

### Try-Catch Pattern

```php
use Codizium\CocoCore\Facades\Flutterwave;
use Codizium\CocoCore\Exceptions\Flutterwave\PaymentException;
use Codizium\CocoCore\Exceptions\Flutterwave\FlutterwaveAPIException;

try {
    $payment = Flutterwave::initializePayment($data);
    
    // Process successful payment
    return redirect($payment['link']);
    
} catch (PaymentException $e) {
    // Handle payment-specific errors
    Log::error('Payment Error', [
        'message' => $e->getMessage(),
        'code' => $e->getErrorCode(),
        'context' => $e->getContext(),
    ]);
    
    return back()->withErrors(['payment' => $e->getMessage()]);
    
} catch (FlutterwaveAPIException $e) {
    // Handle API errors
    Log::error('Flutterwave API Error', [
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

- `FlutterwaveAPIException` - General API errors
- `PaymentException` - Payment processing errors
- `TransferException` - Transfer-related errors
- `VirtualCardException` - Virtual card operations errors
- `BillPaymentException` - Bill payment errors
- `RefundException` - Refund operation errors
- `SubscriptionException` - Subscription management errors

## Testing

### Unit Testing

```php
use Codizium\CocoCore\Services\FlutterwaveManager;
use Codizium\CocoCore\Exceptions\Flutterwave\PaymentException;

class FlutterwaveTest extends TestCase
{
    protected FlutterwaveManager $flutterwave;

    public function setUp(): void
    {
        parent::setUp();
        
        $this->flutterwave = FlutterwaveManager::sandbox('test_secret_key');
    }

    public function testGenerateTransactionReference(): void
    {
        $reference = $this->flutterwave->generateTransactionReference('test');
        
        $this->assertStringStartsWith('test_', $reference);
        $this->assertNotEmpty($reference);
    }

    public function testPaymentInitialization(): void
    {
        $payment = $this->flutterwave->initializePayment([
            'amount' => 1000,
            'currency' => 'NGN',
            'tx_ref' => 'test_ref',
            'redirect_url' => 'https://example.com/callback',
            'customer' => [
                'email' => 'test@example.com',
                'phonenumber' => '+2341234567890',
                'name' => 'Test User',
            ],
        ]);
        
        $this->assertArrayHasKey('link', $payment);
    }

    public function testInvalidPaymentThrowsException(): void
    {
        $this->expectException(PaymentException::class);
        
        $this->flutterwave->initializePayment([
            'amount' => 1000,
            // Missing required fields
        ]);
    }
}
```

### Integration Testing

```php
class FlutterwaveIntegrationTest extends TestCase
{
    /** @test */
    public function it_processes_real_payment(): void
    {
        // This test uses real sandbox API
        $payment = Flutterwave::processCardPayment([
            'amount' => 100,
            'currency' => 'NGN',
            'tx_ref' => Flutterwave::generateTransactionReference('integration_test'),
            'redirect_url' => route('payment.callback'),
            'customer' => [
                'email' => 'test@example.com',
                'phonenumber' => '+2341234567890',
                'name' => 'Test User',
            ],
            'card' => [
                'card_number' => '4184267413434246',
                'cvv' => '123',
                'expiry_month' => '09',
                'expiry_year' => '29',
                'pin' => '1234',
            ],
        ]);
        
        // Assert payment was initiated
        $this->assertNotEmpty($payment);
    }
}
```

## Logging

### Built-in Logging

The Flutterwave manager automatically logs all API requests and responses:

```php
// Configure logging in config/flutterwave.php
'logging' => true,

// Custom log level will be used based on the operation
// - Errors: error level
// - Requests/Responses: debug level
```

### Custom Logger

```php
Flutterwave::setLogger(function ($type, $data) {
    // Send to your preferred logging service
    \Log::channel('flutterwave')->info("[$type]", $data);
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

## API Endpoints Reference

| Operation | Method | Endpoint |
|-----------|--------|----------|
| Initialize Payment | POST | `/payments` |
| Verify Payment | GET | `/transactions/{id}/verify` |
| Create Transfer | POST | `/transfers` |
| Get Transfer | GET | `/transfers/{id}` |
| Create Virtual Card | POST | `/virtual-cards` |
| Get Virtual Card | GET | `/virtual-cards/{id}` |
| Pay Bill | POST | `/bills` |
| Create Subscription | POST | `/subscriptions` |
| Create Customer | POST | `/customers` |

## Support

For issues and questions:
1. Check the [Flutterwave Documentation](https://developer.flutterwave.com/docs)
2. Review the exception messages and context
3. Check application logs for detailed error information

## License

This integration is part of the CocoCore package and is licensed under the MIT license.
