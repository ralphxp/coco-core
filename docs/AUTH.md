# Coco Core Auth API Contract

This document defines the authentication endpoints exposed by codizium-core and the expected payloads.

## Base Prefix

- `api/{api_prefix}` where `api_prefix` is `v1` by default.

## Public Endpoints

- `POST /auth/register`
  - Request: same payload as `complete-registration`
  - Behavior: direct registration (backward-compatible with OTP flow)

- `POST /auth/initiate-registration`
  - Request:
    - `email` (required, email)
  - Response:
    - `email`
    - `expires_in`

- `POST /auth/verify-registration-otp`
  - Request:
    - `email` (required, email)
    - `otp` (required, 6 chars)
  - Response:
    - `registration_token`
    - `expires_at`

- `POST /auth/complete-registration`
  - Request:
    - `first_name` (required)
    - `last_name` (required)
    - `email` (required)
    - `phone` (required)
    - `password` + `password_confirmation` (required)
    - `registration_token` (optional, recommended)

- `POST /auth/login`
  - Request:
    - `email` (required)
    - `password` (required)
  - Response:
    - `user`
    - `token`
    - `expires_at`

- `POST /auth/send-otp`
  - Request:
    - `email` (required, existing user)

- `POST /auth/verify-otp`
  - Request:
    - `email` (required)
    - `otp` (required, 6 chars)
  - Response:
    - `token`
    - `expires_at`

- `POST /auth/password-reset/send-pin`
  - Request:
    - `email` (required)
  - Notes:
    - Uses non-enumerating response semantics.

- `POST /auth/password-reset/verify-pin`
  - Request:
    - `email` (required)
    - `pin` (required, 6 chars)
  - Response:
    - `reset_token`
    - `expires_at`

- `POST /auth/password-reset/reset`
  - Request:
    - `email` (required)
    - `password` + `password_confirmation` (required)
    - `reset_token` (optional, recommended)

- `GET /auth/csrf-token`
  - Returns CSRF token for clients that need it.

## Protected Endpoints (`auth:sanctum`)

- `POST /auth/logout`
- `POST /auth/refresh`
- `GET /auth/me`

### MFA

- `GET /auth/mfa/status`
- `POST /auth/mfa/setup`
  - Request: `method` in `totp|sms|email`
- `POST /auth/mfa/verify`
  - Request: `code`
- `POST /auth/mfa/disable`
  - Request: `password`

### Sessions

- `GET /auth/sessions`
- `DELETE /auth/sessions/{sessionId}`
- `DELETE /auth/sessions`

### Security

- `GET /auth/security/activity`
- `GET /auth/security/lockout-status?email={email}`

## Auth Policy Settings

Configured in `config/coco.php` under `auth`:

- `token_ttl_minutes`
- `otp_ttl_minutes`
- `registration_ttl_minutes`
- `password_reset_ttl_minutes`
- `mfa_setup_ttl_minutes`
- `rate_limit_decay_seconds`
- `login_max_attempts`
- `otp_max_attempts`
- `password_reset_max_attempts`
- `pin_max_attempts`

## Compatibility Notes

- `registration_token` and `reset_token` are preferred in clients.
- Backward-compatibility fallbacks remain for legacy clients using email-bound verification caches.

## Sanctum with Blade (Web)

Sanctum is configured for Blade/session usage via `web` guard and stateful API middleware in `CoreServiceProvider`.

### Web routes for token management

- `POST /core/auth/sanctum/token` (auth required)
  - Body:
    - `token_name` (required)
    - `abilities` (optional array, defaults to `["*"]`)
  - Response:
    - `token` (plain text token)
- `DELETE /core/auth/sanctum/token/current` (auth required)
  - Revokes current access token.

### Typical Blade + JS flow

1. Authenticate via Blade session (`/core/auth/login`)
2. Call `POST /core/auth/sanctum/token` from Blade page JS to obtain a bearer token
3. Use that token for API calls to `auth:sanctum` routes

Example:

```js
const res = await fetch('/core/auth/sanctum/token', {
  method: 'POST',
  headers: {
    'Content-Type': 'application/json',
    'X-CSRF-TOKEN': document.querySelector('meta[name=\"csrf-token\"]').content
  },
  body: JSON.stringify({ token_name: 'blade-dashboard', abilities: ['*'] })
});
const { token } = await res.json();
```
