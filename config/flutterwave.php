<?php

/**
 * Flutterwave Configuration
 * 
 * This configuration file contains all the settings required for the
 * Flutterwave payment service integration. Update these values with
 * your actual Flutterwave credentials.
 * 
 * @package Codizium\CocoCore\Config
 * @version 1.0.0
 */

return [
    /**
     * API Secret Key
     * 
     * Your Flutterwave secret key from the dashboard.
     * For sandbox: Use the test secret key
     * For live: Use the live secret key
     * 
     * @env FLUTTERWAVE_SECRET_KEY
     */
    'secret_key' => env('FLUTTERWAVE_SECRET_KEY', ''),

    /**
     * Environment
     * 
     * Set to 'sandbox' for testing or 'live' for production.
     * 
     * @env FLUTTERWAVE_ENVIRONMENT
     */
    'environment' => env('FLUTTERWAVE_ENVIRONMENT', 'sandbox'),

    /**
     * Request Timeout (seconds)
     * 
     * Maximum time to wait for API responses.
     * Default: 30 seconds
     */
    'timeout' => (int) env('FLUTTERWAVE_TIMEOUT', 30),

    /**
     * Retry Count
     * 
     * Number of times to retry failed requests.
     * Default: 3 retries
     */
    'retry_count' => (int) env('FLUTTERWAVE_RETRY_COUNT', 3),

    /**
     * Enable Logging
     * 
     * Enable or disable API request/response logging.
     * Default: true
     */
    'logging' => (bool) env('FLUTTERWAVE_LOGGING', true),

    /**
     * Default Currency
     * 
     * Default currency for transactions.
     * Default: NGN (Nigerian Naira)
     */
    'currency' => env('FLUTTERWAVE_DEFAULT_CURRENCY', 'NGN'),

    /**
     * Webhook Secret
     * 
     * Secret key for verifying webhook signatures.
     * @env FLUTTERWAVE_WEBHOOK_SECRET
     */
    'webhook_secret' => env('FLUTTERWAVE_WEBHOOK_SECRET', ''),

    /**
     * Webhook Signing Algorithm
     * 
     * Algorithm used for webhook signature verification.
     * Default: SHA256
     */
    'webhook_algorithm' => env('FLUTTERWAVE_WEBHOOK_ALGORITHM', 'sha256'),

    /**
     * Supported Payment Methods
     * 
     * List of payment methods to enable.
     */
    'payment_methods' => [
        'card' => true,
        'bank_transfer' => true,
        'ussd' => true,
        'qr' => true,
        'mobile_money' => true,
        'bank_account' => true,
    ],

    /**
     * Supported Currencies
     * 
     * List of supported currencies for payments.
     */
    'supported_currencies' => [
        'NGN',
        'USD',
        'EUR',
        'GBP',
        'KES',
        'ZAR',
        'GHS',
        'TZS',
        'UGX',
        'RWF',
        'XOF',
    ],

    /**
     * Transfer Settings
     */
    'transfer' => [
        'enabled' => true,
        'default_bank_code' => env('FLUTTERWAVE_DEFAULT_BANK_CODE', ''),
        'beneficiary_required_fields' => [
            'account_number',
            'account_bank',
            'beneficiary_name',
            'currency',
        ],
    ],

    /**
     * Virtual Card Settings
     */
    'virtual_card' => [
        'enabled' => true,
        'default_currency' => 'NGN',
        'supported_currencies' => ['NGN', 'USD'],
        'min_amount' => 100,
        'max_amount' => 10000000,
    ],

    /**
     * Bill Payment Settings
     */
    'bill_payment' => [
        'enabled' => true,
        'supported_categories' => [
            'airtime',
            'data',
            'electricity',
            'cable',
            'internet',
            'education',
            'government',
            'insurance',
        ],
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
        'payment_success' => env('FLUTTERWAVE_PAYMENT_SUCCESS_URL', '/payment/success'),
        'payment_failure' => env('FLUTTERWAVE_PAYMENT_FAILURE_URL', '/payment/failure'),
        'payment_cancelled' => env('FLUTTERWAVE_PAYMENT_CANCELLED_URL', '/payment/cancelled'),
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
    'debug' => (bool) env('FLUTTERWAVE_DEBUG', false),
];
