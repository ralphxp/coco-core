# App Settings API Endpoint Documentation

## Overview
The App Settings API provides comprehensive settings management for the coco-core application using the artifact system. It returns a complete list of settings with their current values (stored or default) and supports updating and resetting individual settings.

## Endpoint Details

### Base URL
```
GET /api/core/settings
PUT /api/core/settings
GET /api/core/settings/{setting_name}
PATCH /api/core/settings/{setting_name}/reset
```

## Endpoints

### 1. Get All Settings
**GET** `/api/core/settings`

Returns all application settings with their current values, default values, types, and metadata.

**Response Example:**
```json
{
    "success": true,
    "data": {
        "app_name": {
            "name": "app_name",
            "value": "My Custom App",
            "default_value": "Coco Core",
            "type": "string",
            "description": "Application name displayed in UI",
            "is_custom": true,
            "is_default": false
        },
        "user_registration_enabled": {
            "name": "user_registration_enabled",
            "value": true,
            "default_value": true,
            "type": "boolean",
            "description": "Allow new user registrations",
            "is_custom": false,
            "is_default": true
        },
        "security_password_min_length": {
            "name": "security_password_min_length",
            "value": 10,
            "default_value": 8,
            "type": "integer",
            "description": "Minimum password length",
            "is_custom": true,
            "is_default": false
        }
    },
    "message": "Application settings retrieved successfully"
}
```

### 2. Get Specific Setting
**GET** `/api/core/settings/{setting_name}`

Returns a specific setting by name.

**Response Example:**
```json
{
    "success": true,
    "data": {
        "name": "app_name",
        "value": "My Custom App",
        "default_value": "Coco Core",
        "type": "string",
        "description": "Application name displayed in UI",
        "is_custom": true,
        "is_default": false
    },
    "message": "Setting retrieved successfully"
}
```

### 3. Update Settings
**PUT** `/api/core/settings`

Updates multiple settings at once.

**Request Body:**
```json
{
    "settings": {
        "app_name": "My Custom Application",
        "user_registration_enabled": false,
        "security_password_min_length": 12,
        "feature_maintenance_mode": true
    }
}
```

**Response Example:**
```json
{
    "success": true,
    "data": {
        "updated_settings": {
            "app_name": {
                "name": "app_name",
                "value": "My Custom Application",
                "type": "string",
                "description": "Application name displayed in UI",
                "is_custom": true,
                "is_default": false
            },
            "user_registration_enabled": {
                "name": "user_registration_enabled",
                "value": false,
                "type": "boolean",
                "description": "Allow new user registrations",
                "is_custom": true,
                "is_default": false
            }
        },
        "total_updated": 2
    },
    "message": "Settings updated successfully"
}
```

### 4. Reset Setting to Default
**PATCH** `/api/core/settings/{setting_name}/reset`

Resets a specific setting to its default value.

**Response Example:**
```json
{
    "success": true,
    "data": {
        "name": "app_name",
        "value": "Coco Core",
        "default_value": "Coco Core",
        "type": "string",
        "description": "Application name displayed in UI",
        "is_custom": false,
        "is_default": true
    },
    "message": "Setting reset to default successfully"
}
```

## Available Settings

The endpoint includes comprehensive settings across multiple categories:

### General Application Settings
- `app_name` (string): Application name displayed in UI (default: "Coco Core")
- `app_version` (string): Application version (default: "1.0.0")
- `app_environment` (string): Application environment (default: "production")
- `app_timezone` (string): Application timezone (default: "UTC")
- `app_locale` (string): Application default language locale (default: "en")

### User Management Settings
- `user_registration_enabled` (boolean): Allow new user registrations (default: true)
- `user_email_verification_required` (boolean): Require email verification (default: true)
- `user_mfa_enabled` (boolean): Enable multi-factor authentication (default: false)
- `user_session_timeout` (integer): User session timeout in minutes (default: 480)

### Organization Settings
- `org_allow_inapp_member_signup` (boolean): Allow in-app member signup (default: false)
- `org_allow_devidence_balance` (boolean): Allow dividend balance calculations (default: true)
- `org_allow_loans_application` (boolean): Allow loan applications (default: false)
- `org_allow_multiple_loan_applications` (boolean): Allow multiple loan applications (default: false)
- `org_allow_mfa_inapp` (boolean): Allow MFA in-app (default: false)
- `org_default_currency` (string): Default organization currency (default: "USD")

### Security Settings
- `security_password_min_length` (integer): Minimum password length (default: 8)
- `security_password_require_uppercase` (boolean): Require uppercase letters (default: true)
- `security_password_require_numbers` (boolean): Require numbers (default: true)
- `security_password_require_special_chars` (boolean): Require special characters (default: false)
- `security_max_login_attempts` (integer): Maximum login attempts (default: 5)
- `security_lockout_duration` (integer): Account lockout duration in seconds (default: 900)

### API Settings
- `api_rate_limit_enabled` (boolean): Enable API rate limiting (default: true)
- `api_rate_limit_requests_per_minute` (integer): API requests per minute limit (default: 60)
- `api_key_required` (boolean): Require API key for access (default: true)
- `api_cors_enabled` (boolean): Enable CORS for API (default: true)

### File Upload Settings
- `upload_max_file_size` (integer): Maximum file upload size in KB (default: 10240)
- `upload_allowed_file_types` (array): Allowed file extensions (default: ['jpg', 'jpeg', 'png', 'pdf', 'doc', 'docx'])
- `upload_require_authentication` (boolean): Require authentication for uploads (default: true)

### Notification Settings
- `notifications_email_enabled` (boolean): Enable email notifications (default: true)
- `notifications_sms_enabled` (boolean): Enable SMS notifications (default: false)
- `notifications_push_enabled` (boolean): Enable push notifications (default: false)

### Logging and Monitoring
- `logging_enabled` (boolean): Enable application logging (default: true)
- `logging_level` (string): Logging level (default: "info")
- `monitoring_enabled` (boolean): Enable application monitoring (default: true)

### Feature Flags
- `feature_kyc_enabled` (boolean): Enable KYC functionality (default: true)
- `feature_audit_logs_enabled` (boolean): Enable audit logging (default: true)
- `feature_analytics_enabled` (boolean): Enable analytics and reporting (default: false)
- `feature_maintenance_mode` (boolean): Enable maintenance mode (default: false)

## Error Responses

### 404 Not Found
```json
{
    "success": false,
    "message": "Setting 'invalid_setting' not found"
}
```

### 422 Validation Error
```json
{
    "success": false,
    "message": "Some settings failed to update",
    "errors": [
        "Setting 'invalid_setting' is not a valid setting",
        "Invalid value type for setting 'app_name'. Expected: string"
    ]
}
```

### 500 Server Error
```json
{
    "success": false,
    "message": "Failed to retrieve settings: Database connection error"
}
```

## Usage Examples

### JavaScript/Fetch API
```javascript
// Get all settings
fetch('/api/core/settings', {
    headers: {
        'Authorization': 'Bearer ' + token,
        'Content-Type': 'application/json'
    }
})
.then(response => response.json())
.then(data => console.log(data.data));

// Update settings
fetch('/api/core/settings', {
    method: 'PUT',
    headers: {
        'Authorization': 'Bearer ' + token,
        'Content-Type': 'application/json'
    },
    body: JSON.stringify({
        settings: {
            app_name: "My Custom App",
            user_registration_enabled: false,
            security_password_min_length: 12
        }
    })
})
.then(response => response.json())
.then(data => console.log(data));

// Reset setting to default
fetch('/api/core/settings/app_name/reset', {
    method: 'PATCH',
    headers: {
        'Authorization': 'Bearer ' + token
    }
})
.then(response => response.json())
.then(data => console.log(data));
```

### cURL
```bash
# Get all settings
curl -X GET "http://your-domain.com/api/core/settings" \
  -H "Authorization: Bearer YOUR_TOKEN"

# Update settings
curl -X PUT "http://your-domain.com/api/core/settings" \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "settings": {
      "app_name": "My Custom Application",
      "user_registration_enabled": false
    }
  }'

# Reset setting
curl -X PATCH "http://your-domain.com/api/core/settings/app_name/reset" \
  -H "Authorization: Bearer YOUR_TOKEN"
```

## Implementation Notes

1. **Authentication Required**: All endpoints require authentication via Bearer token
2. **Organization Context**: Settings are scoped to the current organization
3. **Artifact Storage**: Settings are stored using the HasArtifact trait
4. **Type Safety**: Values are validated against expected types
5. **Default Fallback**: When no stored value exists, default values are returned
6. **Metadata**: Each setting includes type, description, and customization status
