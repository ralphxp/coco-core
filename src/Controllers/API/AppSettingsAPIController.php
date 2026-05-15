<?php

namespace Codizium\Core\Controllers\API;

use Codizium\Core\Controllers\BaseController;
use Codizium\Core\Helpers\CoreJsonResponse;
use Codizium\Core\Models\Organization;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class AppSettingsAPIController extends BaseController
{
    protected CoreJsonResponse $response;
    public function __construct(CoreJsonResponse $response)
    {
        $this->response = $response;
    }
    /**
     * Default application settings configuration
     * This array defines all available settings with their default values
     */
    private function getDefaultSettings($org = null): array
    {
        return [
            // General Application Settings
            'app_name' => [
                'value' => $org?->name ?? "Co-Manager",
                'type' => 'string',
                'description' => 'Application name displayed in UI'
            ],
            'app_version' => [
                'value' => '1.0.0',
                'type' => 'string',
                'description' => 'Application version'
            ],
            'app_environment' => [
                'value' => 'production',
                'type' => 'string',
                'description' => 'Application environment (development, staging, production)'
            ],
            'app_timezone' => [
                'value' => 'UTC',
                'type' => 'string',
                'description' => 'Application timezone'
            ],
            'app_locale' => [
                'value' => 'en',
                'type' => 'string',
                'description' => 'Application default language locale'
            ],

            // User Management Settings
            'user_registration_enabled' => [
                'value' => true,
                'type' => 'boolean',
                'description' => 'Allow new user registrations'
            ],
            'user_email_verification_required' => [
                'value' => true,
                'type' => 'boolean',
                'description' => 'Require email verification for new users'
            ],
            'user_mfa_enabled' => [
                'value' => false,
                'type' => 'boolean',
                'description' => 'Enable multi-factor authentication'
            ],
            'user_session_timeout' => [
                'value' => 480, // 8 hours in minutes
                'type' => 'integer',
                'description' => 'User session timeout in minutes'
            ],

            // Organization Settings
            'org_allow_inapp_member_signup' => [
                'value' => false,
                'type' => 'boolean',
                'description' => 'Allow in-app member signup'
            ],
            'org_allow_devidence_balance' => [
                'value' => true,
                'type' => 'boolean',
                'description' => 'Allow dividend balance calculations'
            ],
            'org_allow_loans_application' => [
                'value' => true,
                'type' => 'boolean',
                'description' => 'Allow loan applications'
            ],
            'org_allow_multiple_loan_applications' => [
                'value' => true,
                'type' => 'boolean',
                'description' => 'Allow multiple loan applications per member'
            ],
            'org_allow_mfa_inapp' => [
                'value' => false,
                'type' => 'boolean',
                'description' => 'Allow multi-factor authentication in-app'
            ],
            'org_default_currency' => [
                'value' => 'USD',
                'type' => 'string',
                'description' => 'Default organization currency'
            ],

            // Security Settings
            'security_password_min_length' => [
                'value' => 8,
                'type' => 'integer',
                'description' => 'Minimum password length'
            ],
            'security_password_require_uppercase' => [
                'value' => true,
                'type' => 'boolean',
                'description' => 'Require uppercase letters in passwords'
            ],
            'security_password_require_numbers' => [
                'value' => true,
                'type' => 'boolean',
                'description' => 'Require numbers in passwords'
            ],
            'security_password_require_special_chars' => [
                'value' => false,
                'type' => 'boolean',
                'description' => 'Require special characters in passwords'
            ],
            'security_max_login_attempts' => [
                'value' => 5,
                'type' => 'integer',
                'description' => 'Maximum login attempts before lockout'
            ],
            'security_lockout_duration' => [
                'value' => 900, // 15 minutes in seconds
                'type' => 'integer',
                'description' => 'Account lockout duration in seconds'
            ],

            // API Settings
            'api_rate_limit_enabled' => [
                'value' => true,
                'type' => 'boolean',
                'description' => 'Enable API rate limiting'
            ],
            'api_rate_limit_requests_per_minute' => [
                'value' => 60,
                'type' => 'integer',
                'description' => 'API requests per minute limit'
            ],
            'api_key_required' => [
                'value' => true,
                'type' => 'boolean',
                'description' => 'Require API key for API access'
            ],
            'api_cors_enabled' => [
                'value' => true,
                'type' => 'boolean',
                'description' => 'Enable CORS for API'
            ],

            // File Upload Settings
            'upload_max_file_size' => [
                'value' => 10240, // 10MB in KB
                'type' => 'integer',
                'description' => 'Maximum file upload size in KB'
            ],
            'upload_allowed_file_types' => [
                'value' => ['jpg', 'jpeg', 'png', 'pdf', 'doc', 'docx'],
                'type' => 'array',
                'description' => 'Allowed file extensions for upload'
            ],
            'upload_require_authentication' => [
                'value' => true,
                'type' => 'boolean',
                'description' => 'Require authentication for file uploads'
            ],

            // Notification Settings
            'notifications_email_enabled' => [
                'value' => true,
                'type' => 'boolean',
                'description' => 'Enable email notifications'
            ],
            'notifications_sms_enabled' => [
                'value' => false,
                'type' => 'boolean',
                'description' => 'Enable SMS notifications'
            ],
            'notifications_push_enabled' => [
                'value' => false,
                'type' => 'boolean',
                'description' => 'Enable push notifications'
            ],

            // Logging and Monitoring
            'logging_enabled' => [
                'value' => true,
                'type' => 'boolean',
                'description' => 'Enable application logging'
            ],
            'logging_level' => [
                'value' => 'info',
                'type' => 'string',
                'description' => 'Logging level (debug, info, warning, error)'
            ],
            'monitoring_enabled' => [
                'value' => true,
                'type' => 'boolean',
                'description' => 'Enable application monitoring'
            ],

            // Feature Flags
            'feature_kyc_enabled' => [
                'value' => true,
                'type' => 'boolean',
                'description' => 'Enable KYC (Know Your Customer) functionality'
            ],
            'feature_audit_logs_enabled' => [
                'value' => true,
                'type' => 'boolean',
                'description' => 'Enable audit logging'
            ],
            'feature_analytics_enabled' => [
                'value' => false,
                'type' => 'boolean',
                'description' => 'Enable analytics and reporting'
            ],
            'feature_maintenance_mode' => [
                'value' => false,
                'type' => 'boolean',
                'description' => 'Enable maintenance mode'
            ],

            // Branding and White-labeling
            'brand_logo' => [
                'value' => null,
                'type' => 'string',
                'description' => 'URL of the main brand logo'
            ],
            'brand_icon' => [
                'value' => null,
                'type' => 'string',
                'description' => 'URL of the brand icon/favicon'
            ],
            'brand_login_bg' => [
                'value' => null,
                'type' => 'string',
                'description' => 'URL of the login page background image'
            ],
            'color_primary' => [
                'value' => '#26997B',
                'type' => 'string',
                'description' => 'Main brand theme color'
            ],
            'color_secondary' => [
                'value' => '#1a1a1a',
                'type' => 'string',
                'description' => 'Secondary brand theme color'
            ],
            'color_sidebar_bg' => [
                'value' => null,
                'type' => 'string',
                'description' => 'Custom sidebar background color'
            ],
            'font_heading' => [
                'value' => 'Instrument Sans',
                'type' => 'string',
                'description' => 'Font family for headings'
            ],
            'font_body' => [
                'value' => 'Instrument Sans',
                'type' => 'string',
                'description' => 'Font family for body text'
            ],
            'ui_radius' => [
                'value' => '0.5rem',
                'type' => 'string',
                'description' => 'Global border radius for UI elements'
            ],
            'ui_sidebar_style' => [
                'value' => 'solid',
                'type' => 'string',
                'description' => 'Visual style of the sidebar (solid, glass, minimal)'
            ],
            'font_size_base' => [
                'value' => '16px',
                'type' => 'string',
                'description' => 'Base font size for the application'
            ],
            'ui_button_padding' => [
                'value' => '0.75rem 1.5rem',
                'type' => 'string',
                'description' => 'Default padding for buttons'
            ],

            'text_portal_name' => [
                'value' => 'Illimi Portal',
                'type' => 'string',
                'description' => 'Display name of the portal'
            ],
            'text_login_title' => [
                'value' => 'Sign in to continue',
                'type' => 'string',
                'description' => 'Heading on the login screen'
            ],
            'text_login_subtitle' => [
                'value' => 'Enter your credentials to access your account',
                'type' => 'string',
                'description' => 'Subtext on the login screen'
            ],
            'text_footer_copy' => [
                'value' => '© ' . date('Y') . ' Illimi. All rights reserved.',
                'type' => 'string',
                'description' => 'Copyright text in the footer'
            ],
        ];
    }


    private function getDefaultFeatures(Organization $org): array
    {
        return [
            'virtual_account' => [
                'name' => "virtual_account",
                'value' => false,
                'default_value' => false,
                'type' => 'finance',
                'description'=>''
            ],
            'deposit' => [
                'name' => 'deposit',
                'value' => true,
                'default_value' => false,
                'type' => 'finance',
                'description'=>''
            ],
            'withdrawal' => [
                'name' => 'withdrawal',
                'value' => true,
                'default_value' => false,
                'type' => 'finance',
                'description'=>''
            ],
            'payment' => [
                'name' => 'payment',
                'value' => false,
                'default_value' => false,
                'type' => 'finance',
                'description'=>''
            ],
            'transfer' => [
                'name' => 'transfer',
                'value' => false,
                'default_value' => false,
                'type' => 'finance',
                'description'=>''
            ],
            'invoice' => [
                'name' => 'invoice',
                'value' => true,
                'default_value' => false,
                'type' => 'sales',
                'description'=>''
            ],
            'products_services' => [
                'name' => 'products_services',
                'value' => false,
                'default_value' => false,
                'type' => 'sales',
                'description'=>''
            ],

            'customers' => [
                'name' => 'customers',
                'value' => false,
                'default_value' => false,
                'type' => 'sales',
                'description'=>''
            ],
            'suppliers' => [
                'name' => 'suppliers',
                'value' => false,
                'default_value' => false,
                'type' => 'purchases',
                'description'=>''
            ],
            'purchase' => [
                'name' => 'purchase',
                'value' => false,
                'default_value' => false,
                'type' => 'purchases',
                'description'=>''
            ],
            'expenses' => [
                'name' => 'expenses',
                'value' => true,
                'default_value' => false,
                'type' => 'finance',
                'description'=>''
            ],
            'incomes' => [
                'name' => 'incomes',
                'value' => true,
                'default_value' => false,
                'type' => 'finance',
                'description'=>''
            ],
            'bank_accounts' => [
                'name' => 'bank_accounts',
                'value' => false,
                'default_value' => false,
                'type' => 'finance'
            ]

        ];
    }

    /**
     * Get comprehensive application settings
     * Returns all settings with their current values (stored or default)
     */
    public function index(Organization $organization)
    {
        try {
            $defaultSettings = $this->getDefaultSettings($organization);
            $defaultFeatures = $this->getDefaultFeatures($organization);
            $settings = Cache::remember('settings:' . $organization->name, 24 * 60 * 60, function () use ($organization, $defaultSettings) {
                return array_map(function ($settingName, $settingConfig) use ($organization) {
                    $storedValue = $organization->getArtifactValue($settingName);
                    if (is_null($storedValue)) {
                        // $settingConfig['name'] =;
                        // $organization->addArtifact( [
                        //     "name" =>  $settingName,
                        //     "value" => $settingConfig['value'],
                        //     'description' => $settingConfig['description'],
                        //     'type' => $settingConfig['type']
                        // ]);
                    }
                    $currentValue = $storedValue !== null ? $this->castValue($storedValue, $settingConfig['type']) : $settingConfig['value'];
                    return [
                        'name' => $settingName,
                        'value' => $currentValue,
                        'default_value' => $settingConfig['value'],
                        'type' => $settingConfig['type'],
                        'description' => $settingConfig['description'],
                        'is_custom' => $storedValue !== null,
                        'is_default' => $storedValue === null
                    ];
                }, array_keys($defaultSettings), array_values($defaultSettings));
            });

            $features = Cache::remember('features:' . $organization->name, 24 * 60 * 60, function () use ($organization, $defaultFeatures) {
                return array_map(function ($settingName, $settingConfig) use ($organization) {
                    $storedValue = $organization->getFeatureValue($settingName);
                    if (is_null($storedValue)) {
                        $settingConfig['name'] = $settingName;
                        $organization->addFeature([
                            "name" =>  $settingName,
                            "value" => $settingConfig['value'],
                            // 'description' => $settingConfig['description'],
                            'type' => $settingConfig['type']
                        ]);
                    }
                    $currentValue = $storedValue !== null ? $this->castValue($storedValue, $settingConfig['type']) : $settingConfig['value'];
                    return [
                        'name' => $settingName,
                        'value' => $currentValue,
                        'default_value' => $settingConfig['value'],
                        'type' => $settingConfig['type'],
                    ];
                }, array_keys($defaultFeatures), array_values($defaultFeatures));
            });

            return $this->response->success([
                'settings' => $settings,
                'features' => $features,
                'organization' => $organization,
            ], 'Application settings retrieved successfully');
        } catch (\Exception $e) {
            throw $e;
            return $this->response->error('Failed to retrieve settings: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Get a specific setting by name
     */
    public function show(Organization $organization, $settingName)
    {
        try {
            $defaultSettings = $this->getDefaultSettings();

            if (!isset($defaultSettings[$settingName])) {
                return $this->sendError("Setting '{$settingName}' not found", 404);
            }

            $settingConfig = $defaultSettings[$settingName];
            $storedValue = $organization->getArtifactValue($settingName);
            $currentValue = $storedValue !== null ? $this->castValue($storedValue, $settingConfig['type']) : $settingConfig['value'];

            $setting = [
                'name' => $settingName,
                'value' => $currentValue,
                'default_value' => $settingConfig['value'],
                'type' => $settingConfig['type'],
                'description' => $settingConfig['description'],
                'is_custom' => $storedValue !== null,
                'is_default' => $storedValue === null
            ];

            return $this->sendResponse($setting, 'Setting retrieved successfully');
        } catch (\Exception $e) {
            return $this->sendError('Failed to retrieve setting: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Update application settings
     * Accepts an array of setting name-value pairs
     */
    public function update(Request $request, Organization $organization)
    {
        try {
            $request->validate([
                'settings' => 'required|array',
                'settings.*' => 'sometimes'
            ]);

            $defaultSettings = $this->getDefaultSettings();
            $updatedSettings = [];
            $errors = [];

            foreach ($request->input('settings', []) as $settingName => $value) {
                // Check if setting exists in our configuration
                if (!isset($defaultSettings[$settingName])) {
                    $errors[] = "Setting '{$settingName}' is not a valid setting";
                    continue;
                }

                $settingConfig = $defaultSettings[$settingName];

                // Validate the value type
                if (!$this->validateValueType($value, $settingConfig['type'])) {
                    $errors[] = "Invalid value type for setting '{$settingName}'. Expected: {$settingConfig['type']}";
                    continue;
                }

                // Store the setting using the artifact system
                $organization->setArtifactValue(
                    $settingName,
                    $value,
                    $settingConfig['description'],
                    $settingConfig['type']
                );

                $updatedSettings[$settingName] = [
                    'name' => $settingName,
                    'value' => $this->castValue($value, $settingConfig['type']),
                    'type' => $settingConfig['type'],
                    'description' => $settingConfig['description'],
                    'is_custom' => true,
                    'is_default' => false
                ];
            }

            if (!empty($errors)) {
                return $this->sendError('Some settings failed to update', 422, $errors);
            }

            return $this->sendResponse([
                'updated_settings' => $updatedSettings,
                'total_updated' => count($updatedSettings)
            ], 'Settings updated successfully');
        } catch (\Exception $e) {
            return $this->sendError('Failed to update settings: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Reset a setting to its default value
     */
    public function reset(Organization $organization, $settingName)
    {
        try {
            $defaultSettings = $this->getDefaultSettings();

            if (!isset($defaultSettings[$settingName])) {
                return $this->sendError("Setting '{$settingName}' not found", 404);
            }

            // Delete the artifact to reset to default
            $artifact = $organization->getArtifact($settingName);
            if ($artifact) {
                $organization->deleteArtifact($artifact->id);
            }

            $settingConfig = $defaultSettings[$settingName];
            $setting = [
                'name' => $settingName,
                'value' => $settingConfig['value'],
                'default_value' => $settingConfig['value'],
                'type' => $settingConfig['type'],
                'description' => $settingConfig['description'],
                'is_custom' => false,
                'is_default' => true
            ];

            return $this->sendResponse($setting, 'Setting reset to default successfully');
        } catch (\Exception $e) {
            return $this->sendError('Failed to reset setting: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Cast a value to the appropriate type
     */
    private function castValue($value, string $type)
    {
        switch ($type) {
            case 'boolean':
                return filter_var($value, FILTER_VALIDATE_BOOLEAN);
            case 'integer':
                return (int) $value;
            case 'float':
                return (float) $value;
            case 'array':
                return is_array($value) ? $value : (array) $value;
            case 'string':
            default:
                return (string) $value;
        }
    }

    /**
     * Validate if a value matches the expected type
     */
    private function validateValueType($value, string $type): bool
    {
        switch ($type) {
            case 'boolean':
                return is_bool($value) || in_array($value, ['true', 'false', '1', '0', 1, 0], true);
            case 'integer':
                return is_int($value) || (is_string($value) && ctype_digit($value));
            case 'float':
                return is_float($value) || is_numeric($value);
            case 'array':
                return is_array($value);
            case 'string':
            default:
                return is_string($value);
        }
    }
}
