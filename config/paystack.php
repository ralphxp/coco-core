<?php

/**
 * Paystack Configuration
 * 
 * This configuration file contains all the settings required for the
 * Paystack payment service integration. Update these values with
 * your actual Paystack credentials.
 * 
 * @package Codizium\CocoCore\Config
 * @version 1.0.0
 */

return [
    /**
     * API Secret Key
     * 
     * Your Paystack secret key from the dashboard.
     * For test: Use the test secret key (sk_test_...)
     * For live: Use the live secret key (sk_live_...)
     * 
     * @env PAYSTACK_SECRET_KEY
     */
    'secret_key' => env('PAYSTACK_SECRET_KEY', ''),

    /**
     * API Public Key (for client-side integration)
     * 
     * @env PAYSTACK_PUBLIC_KEY
     */
    'public_key' => env('PAYSTACK_PUBLIC_KEY', ''),

    /**
     * Request Timeout (seconds)
     * 
     * Maximum time to wait for API responses.
     * Default: 30 seconds
     */
    'timeout' => (int) env('PAYSTACK_TIMEOUT', 30),

    /**
     * Retry Count
     * 
     * Number of times to retry failed requests.
     * Default: 3 retries
     */
    'retry_count' => (int) env('PAYSTACK_RETRY_COUNT', 3),

    /**
     * Enable Logging
     * 
     * Enable or disable API request/response logging.
     * Default: true
     */
    'logging' => (bool) env('PAYSTACK_LOGGING', true),

    /**
     * Default Currency
     * 
     * Default currency for transactions.
     * Default: NGN (Nigerian Naira)
     */
    'currency' => env('PAYSTACK_DEFAULT_CURRENCY', 'NGN'),

    /**
     * Webhook Secret
     * 
     * Secret key for verifying webhook signatures.
     * @env PAYSTACK_WEBHOOK_SECRET
     */
    'webhook_secret' => env('PAYSTACK_WEBHOOK_SECRET', ''),

    /**
     * Webhook Signing Algorithm
     * 
     * Algorithm used for webhook signature verification.
     * Default: SHA512
     */
    'webhook_algorithm' => env('PAYSTACK_WEBHOOK_ALGORITHM', 'sha512'),

    /**
     * Supported Payment Methods
     * 
     * List of payment methods to enable.
     */
    'payment_methods' => [
        'card' => true,
        'bank' => true,
        'ussd' => true,
        'qr' => true,
        'mobile_money' => true,
        'bank_transfer' => true,
    ],

    /**
     * Supported Currencies
     * 
     * List of supported currencies for payments.
     */
    'supported_currencies' => [
        'NGN',
        'USD',
        'GHS',
        'KES',
        'ZAR',
    ],

    /**
     * Transfer Settings
     */
    'transfer' => [
        'enabled' => true,
        'bulk_transfer' => true,
        'require_otp' => true,
        'beneficiary_required_fields' => [
            'type',
            'name',
            'account_number',
            'bank_code',
            'currency',
        ],
    ],

    /**
     * Dedicated Account Settings
     */
    'dedicated_account' => [
        'enabled' => true,
        'providers' => [
            'wema-bank' => true,
            'sterling-bank' => true,
        ],
        'default_provider' => 'wema-bank',
    ],

    /**
     * Subscription Settings
     */
    'subscription' => [
        'enabled' => true,
        'default_billing_cycle' => 'monthly',
        'supported_billing_cycles' => ['weekly', 'monthly', 'quarterly', 'annually'],
    ],

    /**
     * Callback URLs
     */
    'callbacks' => [
        'payment_success' => env('PAYSTACK_PAYMENT_SUCCESS_URL', '/payment/success'),
        'payment_failure' => env('PAYSTACK_PAYMENT_FAILURE_URL', '/payment/failure'),
        'payment_cancelled' => env('PAYSTACK_PAYMENT_CANCELLED_URL', '/payment/cancelled'),
    ],

    /**
     * Custom Headers
     * 
     * Additional headers to include with each request.
     */
    'custom_headers' => [
        // 'X-Company-Name' => 'Your Company Name',
    ],

    /**
     * Response Format
     * 
     * Format for API responses: 'array' or 'object'.
     * Default: 'array'
     */
    'response_format' => 'array',

    /**
     * Debug Mode
     * 
     * Enable debug mode for detailed error messages.
     * Default: false (disable in production)
     */
    'debug' => (bool) env('PAYSTACK_DEBUG', false),
];
