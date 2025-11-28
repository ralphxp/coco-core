<?php

return [
    'name' => 'CocoCore',
    
    // API Configuration
    'api_prefix' => 'v1',
    'api_keys' => [
        'demo_key_12345678',
        'test_key_abcdef12',
        'prod_key_87654321'
    ],
    
    // Rate Limiting
    'rate_limit_time' => 20,
    
    // Security Settings
    'security' => [
        'xss_protection' => true,
        'sql_injection_prevention' => true,
        'encryption_enabled' => true,
    ],
    
    // Audit Settings
    'audit' => [
        'enabled' => true,
        'retention_days' => 365,
    ],
    
    // KYC Settings
    'kyc' => [
        'required_documents' => [
            'bvn' => true,
            'nin' => true,
            'voters_card' => true,
            'proof_of_address' => true,
            'id_document' => true,
        ],
        'auto_approve' => false,
        'reviewer_roles' => ['admin', 'super-admin'],
    ],
    
    // Payment Configuration
    'payment' => [
        'default_currency' => 'NGN',
        'flutterwave' => [
            'enabled' => true,
            'public_key' => env('FLUTTERWAVE_PUBLIC_KEY', ''),
            'secret_key' => env('FLUTTERWAVE_SECRET_KEY', ''),
        ],
        'paystack' => [
            'enabled' => true,
            'public_key' => env('PAYSTACK_PUBLIC_KEY', ''),
            'secret_key' => env('PAYSTACK_SECRET_KEY', ''),
        ],
    ],
    
    // Feature Flags
    'features' => [
        'kyc_verification' => true,
        'payment_integration' => true,
        'analytics' => true,
        'multi_organization' => true,
    ],
    
    // File Upload Settings
    'uploads' => [
        'max_file_size' => 5120, // KB
        'allowed_types' => ['jpg', 'jpeg', 'png', 'pdf'],
        'storage_disk' => 'public',
    ],
    
    // Logging
    'logging' => [
        'level' => env('LOG_LEVEL', 'debug'),
        'channels' => ['stack', 'daily'],
    ],
];
