<?php

return [
    'name' => 'Core',
    'theme' => 'nobleui',

    // Web Route Prefix
    'route_prefix' => env('CORE_ROUTE_PREFIX', 'core'),
    
    // API Configuration
    'api_prefix' => 'v1',
    'api_keys' => [
        'demo_key_12345678',
        'test_key_abcdef12',
        'prod_key_87654321'
    ],
    
    // Rate Limiting
    'rate_limit_time' => 30,

    // Authentication
    'auth' => [
        'token_ttl_minutes' => 20,
        'otp_ttl_minutes' => 10,
        'registration_ttl_minutes' => 15,
        'password_reset_ttl_minutes' => 15,
        'mfa_setup_ttl_minutes' => 30,
        'rate_limit_decay_seconds' => 3600,
        'login_max_attempts' => 5,
        'otp_max_attempts' => 3,
        'password_reset_max_attempts' => 3,
        'pin_max_attempts' => 5,
    ],
    
    // Security Settings
    'security' => [
        'xss_protection' => true,
        'sql_injection_prevention' => true,
        'encryption_enabled' => true,
    ],

    'secure_response' => [
        'enabled' => env('CS_SECURE_RESPONSE_ENABLED', true),
        'secret_key' => env('CS_SERVER_SECRET_KEY', ''),
        'compression_level' => env('CS_SECURE_RESPONSE_COMPRESSION_LEVEL', 9),
        'ttl_minutes' => env('CS_SECURE_RESPONSE_TTL_MINUTES', 10),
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

    // Module and subfeature registry used by organization feature gating.
    // Format:
    // feature_key => [
    //   'label' => 'Feature Label',
    //   'default' => true|false,
    //   'subfeatures' => ['subfeature_key' => ['label' => '...']]
    // ]
    'feature_registry' => [
        'core' => [
            'label' => 'Core',
            'description' => 'Shared platform features and administration tools.',
            'icon' => 'ri-shield-keyhole-line',
            'default' => true,
            'subfeatures' => [
                'dashboard' => ['label' => 'Dashboard', 'default' => true, 'route_names' => ['core.index']],
                'user' => ['label' => 'Users', 'default' => true, 'route_names' => ['core.users']],
                'member' => ['label' => 'Members', 'default' => true, 'route_names' => ['core.members']],
                'member_request' => ['label' => 'Member Requests', 'default' => true, 'route_names' => ['core.members.requests']],
                'access_control' => ['label' => 'Access Control', 'default' => true, 'route_names' => ['core.access-control.index']],
                'features' => ['label' => 'Add-ons', 'default' => true, 'route_names' => ['core.features.index']],
            ],
        ],
        'academic' => [
            'label' => 'Academic',
            'description' => 'Academic sessions, terms, subjects and calendar.',
            'icon' => 'ri-book-open-line',
            'default' => true,
            'subfeatures' => [
                'dashboard' => ['label' => 'Dashboard', 'default' => true, 'route_names' => ['academic.index']],
                'session' => ['label' => 'Sessions', 'default' => true, 'route_names' => ['academic.sessions']],
                'term' => ['label' => 'Terms', 'default' => true, 'route_names' => ['academic.terms']],
                'subject' => ['label' => 'Subjects', 'default' => true, 'route_names' => ['academic.subjects']],
                'calendar_event' => ['label' => 'Calendar Events', 'default' => true, 'route_names' => ['academic.calendar-events']],
            ],
        ],
        'sis' => [
            'label' => 'SIS',
            'description' => 'Student information and enrollment management.',
            'icon' => 'ri-user-3-line',
            'default' => true,
            'subfeatures' => [
                'dashboard' => ['label' => 'Dashboard', 'default' => true, 'route_names' => ['sis.index']],
                'student' => ['label' => 'Students', 'default' => true, 'route_names' => ['sis.students']],
                'teacher' => ['label' => 'Teachers', 'default' => true, 'route_names' => ['sis.teachers']],
                'class' => ['label' => 'Classes', 'default' => true, 'route_names' => ['sis.classes']],
                'enrollment' => ['label' => 'Enrollments', 'default' => true, 'route_names' => ['sis.enrollments']],
                'subject_enrollment' => ['label' => 'Subject Enrollments', 'default' => true, 'route_names' => ['sis.subject-enrollments']],
                'attendance' => ['label' => 'Attendances', 'default' => true, 'route_names' => ['sis.attendances']],
            ],
        ],
        'gradebook' => [
            'label' => 'Gradebook',
            'description' => 'Assessment templates, records and reports.',
            'icon' => 'ri-file-chart-line',
            'default' => true,
            'subfeatures' => [
                'dashboard' => ['label' => 'Dashboard', 'default' => true, 'route_names' => ['gradebook.index']],
                'template' => ['label' => 'Templates', 'default' => true, 'route_names' => ['gradebook.templates']],
                'record' => ['label' => 'Records', 'default' => true, 'route_names' => ['gradebook.records']],
                'report' => ['label' => 'Reports', 'default' => true, 'route_names' => ['gradebook.reports']],
            ],
        ],
        'hrm' => [
            'label' => 'HRM',
            'description' => 'Employee records, shifts, leave and payroll.',
            'icon' => 'ri-team-line',
            'default' => true,
            'subfeatures' => [
                'dashboard' => ['label' => 'Dashboard', 'default' => true, 'route_names' => ['hrm.index']],
                'employee' => ['label' => 'Employees', 'default' => true, 'route_names' => ['hrm.employees']],
                'shift' => ['label' => 'Shifts', 'default' => true, 'route_names' => ['hrm.shifts']],
                'leave_type' => ['label' => 'Leave Types', 'default' => true, 'route_names' => ['hrm.leave-types']],
                'leave_request' => ['label' => 'Leave Requests', 'default' => true, 'route_names' => ['hrm.leave-requests']],
                'payroll' => ['label' => 'Payroll Records', 'default' => true, 'route_names' => ['hrm.payroll-records']],
            ],
        ],
        'finance' => [
            'label' => 'Finance',
            'description' => 'Accounts, transactions, income and expense management.',
            'icon' => 'ri-bank-line',
            'default' => false,
            'subfeatures' => [
                'dashboard' => ['label' => 'Dashboard', 'default' => false, 'route_names' => ['finance.index']],
                'account' => ['label' => 'Accounts', 'default' => false, 'route_names' => ['finance.accounts']],
                'transaction' => ['label' => 'Transactions', 'default' => false, 'route_names' => ['finance.transactions']],
                'income' => ['label' => 'Incomes', 'default' => false, 'route_names' => ['finance.incomes']],
                'expense' => ['label' => 'Expenses', 'default' => false, 'route_names' => ['finance.expenses']],
            ],
        ],
        'loan' => [
            'label' => 'Loan',
            'description' => 'Loan applications, disbursement and repayments.',
            'icon' => 'ri-hand-coin-line',
            'default' => true,
            'subfeatures' => [
                'dashboard' => ['label' => 'Dashboard', 'default' => true, 'route_names' => ['loan.index']],
                'application' => ['label' => 'Applications', 'default' => true, 'route_names' => ['loan.applications']],
                'loan' => ['label' => 'Loans', 'default' => true, 'route_names' => ['loan.loans']],
                'repayment' => ['label' => 'Repayments', 'default' => true, 'route_names' => ['loan.repayments']],
                'product' => ['label' => 'Products', 'default' => true, 'route_names' => ['loan.products']],
            ],
        ],
        'pos' => [
            'label' => 'POS',
            'description' => 'Point-of-sale workflows and cashier operations.',
            'icon' => 'ri-store-2-line',
            'default' => false,
            'subfeatures' => [],
        ],
        'inventory' => [
            'label' => 'Inventory',
            'description' => 'Inventory tracking and stock operations.',
            'icon' => 'ri-stack-line',
            'default' => false,
            'subfeatures' => [],
        ],
        'accounting' => [
            'label' => 'Accounting',
            'description' => 'General ledger and accounting operations.',
            'icon' => 'ri-calculator-line',
            'default' => false,
            'subfeatures' => [],
        ],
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
