<?php

namespace Codizium\CocoCore\Controllers\API;

use Codizium\CocoCore\Requests\LoginRequest;
use Codizium\CocoCore\Models\User;
use Codizium\CocoCore\Controllers\BaseController;
use Codizium\CocoCore\Helpers\CoreJsonResponse;
use Codizium\CocoCore\Requests\CreateUserRequest;
use Codizium\CocoCore\Jobs\SendOtpJob;
use Codizium\CocoCore\Jobs\SendLoginNotificationJob;
use Codizium\CocoCore\Models\MemberRequest;
use Codizium\CocoCore\Models\PasswordResetPin;
use Codizium\CocoCore\Resources\UserResource;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

class AuthAPIController extends BaseController
{
    protected CoreJsonResponse $response;

    public function __construct()
    {
        parent::__construct();
        $this->response = new CoreJsonResponse(null, request());
    }

    /**
     * Broadcast authentication endpoint for private/presence channels.
     */
    public function broadcastAuth(Request $request)
    {
        return Broadcast::auth($request);
    }

    /**
     * Initiate registration - send OTP to email
     */
    public function initiateRegistration(Request $request): JsonResponse
    {
        try {
            $request->validate([
                'email' => 'required|email|unique:'.User::class.',email',
            ]);

            $email = strtolower($request->email);

            // Check if email already exists
            if (User::where('email', $email)->exists()) {
                return $this->response->error(
                    'This email is already registered. Please login instead.',
                    400,
                    'EMAIL_EXISTS'
                );
            }

            $key = 'reg_otp_attempts:' . $request->ip();
            
            // Rate limiting for OTP requests (max 3 per hour)
            if (RateLimiter::tooManyAttempts($key, 3)) {
                return $this->response->error(
                    'Too many OTP requests. Please try again later.',
                    429,
                    'OTP_RATE_LIMIT_EXCEEDED',
                    ['retry_after' => RateLimiter::availableIn($key)]
                );
            }

            // Generate 6-digit OTP
            $otp = str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);
            
            // Store OTP in cache for 10 minutes (registration OTP)
            Cache::put('reg_otp:' . $email, $otp, now()->addMinutes(10));
            
            // Increment rate limiter
            RateLimiter::hit($key, 3600);

            // Dispatch OTP email job
            SendOtpJob::dispatch(
                $email,
                $otp,
                'New User'
            )->onQueue('default');

            Log::info('Registration OTP sent', ['email' => $email]);

            return $this->response->success([
                'email' => $email,
                'expires_in' => 600, // 10 minutes in seconds
            ], 'OTP sent successfully. Please check your email.');
        } catch (ValidationException $e) {
            return $this->response->error(
                $e->validator->errors()->first(),
                422,
                'VALIDATION_ERROR'
            );
        } catch (\Exception $e) {
            return $this->response->error(
                'Failed to send OTP: ' . $e->getMessage(),
                500,
                'OTP_SEND_ERROR',
                [],
                $e
            );
        }
    }

    /**
     * Verify OTP for registration
     */
    public function verifyRegistrationOtp(Request $request): JsonResponse
    {
        try {
            $request->validate([
                'email' => 'required|email',
                'otp' => 'required|string|size:6',
            ]);

            $email = strtolower($request->email);
            $otp = $request->otp;

            // Get stored OTP from cache
            $storedOtp = Cache::get('reg_otp:' . $email);

            if (!$storedOtp) {
                return $this->response->error(
                    'OTP has expired or not found. Please request a new OTP.',
                    400,
                    'OTP_EXPIRED'
                );
            }

            if ($otp !== $storedOtp) {
                return $this->response->error(
                    'Invalid OTP. Please try again.',
                    400,
                    'INVALID_OTP'
                );
            }

            // Clear OTP from cache after successful verification
            Cache::forget('reg_otp:' . $email);

            // Generate a temporary token for completing registration (valid for 15 minutes)
            $registrationToken = Cache::put('reg_verified:' . $email, true, now()->addMinutes(15));

            Log::info('Registration OTP verified', ['email' => $email]);

            return $this->response->success([
                'verified' => true,
                'registration_token' => $registrationToken,
                'expires_at' => now()->addMinutes(15)->toISOString(),
            ], 'OTP verified successfully. Please complete your registration.');
        } catch (ValidationException $e) {
            return $this->response->error(
                $e->validator->errors()->first(),
                422,
                'VALIDATION_ERROR'
            );
        } catch (\Exception $e) {
            return $this->response->error(
                'OTP verification failed: ' . $e->getMessage(),
                500,
                'OTP_VERIFY_ERROR',
                [],
                $e
            );
        }
    }

    /**
     * Complete registration - create user and member request
     */
    public function completeRegistration(CreateUserRequest $request): JsonResponse
    {
        try {
            $email = strtolower($request->email);

            // Verify registration token
            $isVerified = Cache::get('reg_verified:' . $email);
            if (!$isVerified) {
                return $this->response->error(
                    'Registration session expired. Please start over.',
                    400,
                    'REGISTRATION_EXPIRED'
                );
            }

            // Check if email already exists (double check)
            if (User::where('email', $email)->exists()) {
                return $this->response->error(
                    'This email is already registered.',
                    400,
                    'EMAIL_EXISTS'
                );
            }

            $validated = $request->validated();
            $validated['phone'] = '08000000001';

            // Create user
            $user = User::create([
                'first_name' => $validated['first_name'],
                'last_name' => $validated['last_name'],
                'name' => "{$validated['first_name']} {$validated['last_name']}",
                'username' => $validated['username'] ?? null,
                'email_verified_at' => date_create('now'),
                'email' => $email,
                'phone' => $validated['phone'],
                'password' => Hash::make($validated['password']),
                'meta_info' => $validated['meta_info'] ?? null,
                'organization_id' => $validated['organization_id'] ?? null,
            ]);

            // Assign roles
            // if (!empty($validated['roles'])) {
            //     $roles = is_array($validated['roles']) ? $validated['roles'] : [$validated['roles']];
            //     $user->assignRole($roles);
            // } else {
            //     $user->assignRole('member'); // Default role
            // }

            // Create member request
            $memberRequest = MemberRequest::create([
                'user_id' => $user->id,
                'first_name' => $validated['first_name'],
                'last_name' => $validated['last_name'],
                'email' => $email,
                'phone_number' => $validated['phone'],
                'status' => 'pending',
            ]);

            // Create auth token
            $token = $user->createToken('auth_token')->plainTextToken;

            // Clear registration verification token
            Cache::forget('reg_verified:' . $email);

            // Fire registered event
            event(new Registered($user));

            Log::info('User registered successfully', ['user_id' => $user->id, 'email' => $email]);

            return $this->response->created([
                'user' => (new UserResource($user))->toArray($request),
                'member_request' => [
                    'id' => $memberRequest->id,
                    'status' => $memberRequest->status,
                ],
                'token' => $token,
                'expires_at' => now()->addMinutes(20)->toISOString(),
            ], 'Registration completed successfully!');
        } catch (\Exception $e) {
            Log::error('Registration failed', ['error' => $e->getMessage()]);
            return $this->response->error(
                'Failed to complete registration: ' . $e->getMessage(),
                500,
                'REGISTRATION_ERROR',
                [],
                $e
            );
        }
    }

    /**
     * Send OTP to email
     */
    public function sendOtp(Request $request): JsonResponse
    {
        try {
            $request->validate([
                'email' => 'required|email|exists:users,email',
            ]);

            $email = $request->email;
            $key = 'otp_attempts:' . $request->ip();
            
            // Rate limiting for OTP requests (max 3 per hour)
            if (RateLimiter::tooManyAttempts($key, 3)) {
                return $this->response->error(
                    'Too many OTP requests. Please try again later.',
                    429,
                    'OTP_RATE_LIMIT_EXCEEDED',
                    ['retry_after' => RateLimiter::availableIn($key)]
                );
            }

            // Generate 6-digit OTP
            $otp = str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);
            
            // Store OTP in cache for 10 minutes
            Cache::put('otp:' . $email, $otp, now()->addMinutes(10));
            
            // Increment rate limiter
            RateLimiter::hit($key, 3600); // Reset after 1 hour

            // Get user name
            $user = User::where('email', $email)->first();
            $userName = $user->name ?? $user->first_name ?? 'User';

            // Dispatch OTP email job
            SendOtpJob::dispatch(
                $email,
                $otp,
                $userName
            )->onQueue('default');

            Log::info('OTP sent to email', ['email' => $email]);

            return $this->response->success(
                null,
                'OTP sent successfully'
            );
        } catch (ValidationException $e) {
            return $this->response->error(
                $e->validator->errors()->first(),
                422,
                'VALIDATION_ERROR'
            );
        } catch (\Exception $e) {
            return $this->response->error(
                'Failed to send OTP: ' . $e->getMessage(),
                500,
                'OTP_SEND_ERROR',
                [],
                $e
            );
        }
    }

    /**
     * Verify OTP from email
     */
    public function verifyOtp(Request $request): JsonResponse
    {
        try {
            $request->validate([
                'email' => 'required|email',
                'otp' => 'required|string|size:6',
            ]);

            $email = $request->email;
            $otp = $request->otp;

            // Get stored OTP from cache
            $storedOtp = Cache::get('otp:' . $email);

            if (!$storedOtp) {
                return $this->response->error(
                    'OTP has expired or not found. Please request a new OTP.',
                    400,
                    'OTP_EXPIRED'
                );
            }

            if ($otp !== $storedOtp) {
                return $this->response->error(
                    'Invalid OTP. Please try again.',
                    400,
                    'INVALID_OTP'
                );
            }

            // Clear OTP from cache after successful verification
            Cache::forget('otp:' . $email);

            // Generate a temporary token for password reset or 2FA flow
            $token = Cache::put('otp_verified:' . $email, true, now()->addMinutes(15));

            Log::info('OTP verified successfully', ['email' => $email]);

            return $this->response->success([
                'verified' => true,
                'token' => $token,
                'expires_at' => now()->addMinutes(15)->toISOString(),
            ], 'OTP verified successfully');
        } catch (ValidationException $e) {
            return $this->response->error(
                $e->validator->errors()->first(),
                422,
                'VALIDATION_ERROR'
            );
        } catch (\Exception $e) {
            return $this->response->error(
                'OTP verification failed: ' . $e->getMessage(),
                500,
                'OTP_VERIFY_ERROR',
                [],
                $e
            );
        }
    }

    public function login(LoginRequest $request): JsonResponse
    {
        try {
            // Check rate limiting
            $key = 'login_attempts:' . $request->ip();
            if (RateLimiter::tooManyAttempts($key, 5)) {
                return $this->response->error(
                    'Too many login attempts. Please try again later.',
                    429,
                    'RATE_LIMIT_EXCEEDED',
                    ['retry_after' => RateLimiter::availableIn($key)]
                );
            }

            $fields = $request->validated();
            $user = User::where('email', $fields['email'])->first();
            Log::info('Login Message', [
                ...$fields
            ]);
            // Increment rate limiter on failed attempt
            if (!$user || !Hash::check($fields['password'], $user->password)) {
                RateLimiter::hit($key);

                return $this->response->error(
                    'Invalid email or password.',
                    401,
                    'INVALID_CREDENTIALS'
                );
            }

            // Clear rate limiter on successful login
            RateLimiter::clear($key);

            // Clear existing tokens
            $user->tokens()->delete();

            // Create token
            $token = $user->createToken('auth_coco_token')->plainTextToken;
            Log::info('Login Message', [
                ...$user->toArray()
            ]);

            // Dispatch login notification email with device info
            $deviceInfo = [
                'ip' => $request->ip(),
                'user_agent' => $request->userAgent() ?? 'Unknown',
                'device' => $this->getDeviceInfo($request->userAgent()),
                'platform' => $this->getPlatformInfo($request->userAgent()),
                'location' => $this->getLocationFromIP($request->ip()),
            ];

            $email = $user->email;

            SendLoginNotificationJob::dispatch(
                $email,
                $deviceInfo,
                now()->toISOString(),
                $user->name ?? $user->first_name
            )->onQueue('default');

            return $this->response->success([
                'user' => (new UserResource($user))->toArray($request),
                'token' => $token,
                'expires_at' => now()->addMinutes(60)->toISOString(),
            ], 'Login successful');
        } catch (\Exception $e) {
            return $this->response->error(
                'Login failed: ' . $e->getMessage(),
                500,
                'LOGIN_ERROR',
                [],
                $e
            );
        }
    }

    public function logout(Request $request): JsonResponse
    {
        try {
            $request->user()->tokens()->delete();

            return $this->response->success(
                null,
                'Logged out successfully'
            );
        } catch (\Exception $e) {
            return $this->response->error(
                'Logout failed: ' . $e->getMessage(),
                500,
                'LOGOUT_ERROR',
                [],
                $e
            );
        }
    }

    /**
     * Get current authenticated user
     */
    public function me(Request $request): JsonResponse
    {
        try {
            $user = $request->user();

            if (!$user) {
                return $this->response->unauthorized('User not authenticated');
            }

            return $this->response->success(
                (new UserResource($user))->toArray($request),
                'User profile retrieved successfully'
            );
        } catch (\Exception $e) {
            return $this->response->error(
                'Failed to retrieve user profile: ' . $e->getMessage(),
                500,
                'USER_PROFILE_ERROR',
                [],
                $e
            );
        }
    }

    /**
     * Refresh authentication token
     */
    public function refresh(Request $request): JsonResponse
    {
        try {
            $user = $request->user();

            if (!$user) {
                return $this->response->unauthorized('User not authenticated');
            }
            // $user->tokens->delete();

            // Delete current token only
            $request->user()->currentAccessToken()->delete();

            // Create new token
            $token = $user->createToken('auth_coco_token')->plainTextToken;
            Log::info('User token =' . $token);
            return $this->response->success([
                'token' => $token,
                'expires_at' => now()->addMinutes(60)->toISOString(),
            ], 'Token refreshed successfully');
        } catch (\Exception $e) {
            return $this->response->error(
                'Token refresh failed: ' . $e->getMessage(),
                500,
                'TOKEN_REFRESH_ERROR',
                [],
                $e
            );
        }
    }

    /**
     * Get CSRF token
     */
    public function csrfToken(Request $request): JsonResponse
    {
        try {
            return $this->response->success([
                'csrf_token' => csrf_token(),
            ], 'CSRF token retrieved successfully');
        } catch (\Exception $e) {
            return $this->response->error(
                'Failed to retrieve CSRF token: ' . $e->getMessage(),
                500,
                'CSRF_TOKEN_ERROR',
                [],
                $e
            );
        }
    }

    /**
     * Send password reset PIN to user's email
     */
    public function sendPasswordResetPin(Request $request): JsonResponse
    {
        try {
            $request->validate([
                'email' => 'required|email|exists:users,email',
            ]);

            $email = strtolower($request->email);
            $key = 'password_reset_attempts:' . $request->ip();
            
            // Rate limiting for password reset requests (max 3 per hour)
            if (RateLimiter::tooManyAttempts($key, 3)) {
                return $this->response->error(
                    'Too many password reset requests. Please try again later.',
                    429,
                    'PASSWORD_RESET_RATE_LIMIT_EXCEEDED',
                    ['retry_after' => RateLimiter::availableIn($key)]
                );
            }

            // Invalidate any existing unused PINs for this email
            PasswordResetPin::where('email', $email)
                ->where('used', false)
                ->update(['used' => true]);

            // Generate 6-digit PIN
            $pin = str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);
            
            // Store PIN in database with 15 minute expiration
            PasswordResetPin::create([
                'email' => $email,
                'pin' => $pin,
                'expires_at' => now()->addMinutes(15),
            ]);
            
            // Increment rate limiter
            RateLimiter::hit($key, 3600);

            // Get user name for the email
            $user = User::where('email', $email)->first();
            $userName = $user->name ?? $user->first_name ?? 'User';

            // Dispatch PIN email job
            SendOtpJob::dispatch(
                $email,
                $pin,
                $userName,
                'Password Reset'
            )->onQueue('default');

            Log::info('Password reset PIN sent', ['email' => $email]);

            return $this->response->success([
                'email' => $email,
                'expires_in' => 900, // 15 minutes in seconds
            ], 'Password reset PIN sent successfully. Please check your email.');
        } catch (ValidationException $e) {
            return $this->response->error(
                $e->validator->errors()->first(),
                422,
                'VALIDATION_ERROR'
            );
        } catch (\Exception $e) {
            return $this->response->error(
                'Failed to send password reset PIN: ' . $e->getMessage(),
                500,
                'PASSWORD_RESET_PIN_SEND_ERROR',
                [],
                $e
            );
        }
    }

    /**
     * Verify password reset PIN
     */
    public function verifyPasswordResetPin(Request $request): JsonResponse
    {
        try {
            $request->validate([
                'email' => 'required|email',
                'pin' => 'required|string|size:6',
            ]);

            $email = strtolower($request->email);
            $pin = $request->pin;

            // Find valid PIN
            $resetPin = PasswordResetPin::findValidPin($email, $pin);

            if (!$resetPin) {
                return $this->response->error(
                    'Invalid or expired PIN. Please request a new password reset PIN.',
                    400,
                    'INVALID_PIN'
                );
            }

            // Increment attempts
            $resetPin->incrementAttempts();

            // Check if too many attempts
            if ($resetPin->hasExceededMaxAttempts()) {
                $resetPin->markAsUsed();
                return $this->response->error(
                    'Too many invalid attempts. Please request a new PIN.',
                    400,
                    'PIN_ATTEMPTS_EXCEEDED'
                );
            }

            // Clear PIN from cache and mark as used
            $resetPin->markAsUsed();

            // Generate a temporary token for password reset (valid for 15 minutes)
            $resetToken = Cache::put('password_reset_verified:' . $email, true, now()->addMinutes(15));

            Log::info('Password reset PIN verified', ['email' => $email]);

            return $this->response->success([
                'verified' => true,
                'reset_token' => $resetToken,
                'expires_at' => now()->addMinutes(15)->toISOString(),
            ], 'PIN verified successfully. You can now reset your password.');
        } catch (ValidationException $e) {
            return $this->response->error(
                $e->validator->errors()->first(),
                422,
                'VALIDATION_ERROR'
            );
        } catch (\Exception $e) {
            return $this->response->error(
                'PIN verification failed: ' . $e->getMessage(),
                500,
                'PIN_VERIFY_ERROR',
                [],
                $e
            );
        }
    }

    /**
     * Reset password after PIN verification
     */
    public function resetPassword(Request $request): JsonResponse
    {
        try {
            $request->validate([
                'email' => 'required|email',
                'password' => 'required|string|min:8|confirmed',
            ]);

            $email = strtolower($request->email);

            // Verify reset token
            $isVerified = Cache::get('password_reset_verified:' . $email);
            if (!$isVerified) {
                return $this->response->error(
                    'Password reset session expired. Please start the reset process again.',
                    400,
                    'PASSWORD_RESET_EXPIRED'
                );
            }

            // Find user
            $user = User::where('email', $email)->first();
            if (!$user) {
                return $this->response->error(
                    'User not found.',
                    404,
                    'USER_NOT_FOUND'
                );
            }

            // Update password
            $user->update([
                'password' => Hash::make($request->password),
            ]);

            // Clear reset token
            Cache::forget('password_reset_verified:' . $email);

            // Invalidate all existing tokens (force re-login)
            $user->tokens()->delete();

            Log::info('Password reset successfully', ['user_id' => $user->id, 'email' => $email]);

            return $this->response->success(
                null,
                'Password reset successfully. Please login with your new password.'
            );
        } catch (ValidationException $e) {
            return $this->response->error(
                $e->validator->errors()->first(),
                422,
                'VALIDATION_ERROR'
            );
        } catch (\Exception $e) {
            return $this->response->error(
                'Password reset failed: ' . $e->getMessage(),
                500,
                'PASSWORD_RESET_ERROR',
                [],
                $e
            );
        }
    }

    /**
     * Extract device info from user agent
     */
    protected function getDeviceInfo(?string $userAgent): string
    {
        if (empty($userAgent)) {
            return 'Unknown Device';
        }

        if (preg_match('/(Mobile|Tablet|Android|iPhone|iPad|iPod)/i', $userAgent)) {
            return 'Mobile/Tablet Device';
        }

        return 'Desktop Device';
    }

    /**
     * Extract platform info from user agent
     */
    protected function getPlatformInfo(?string $userAgent): string
    {
        if (empty($userAgent)) {
            return 'Unknown Platform';
        }

        if (preg_match('/Windows/i', $userAgent)) {
            return 'Windows';
        }
        if (preg_match('/Macintosh|Mac OS/i', $userAgent)) {
            return 'macOS';
        }
        if (preg_match('/Linux/i', $userAgent)) {
            return 'Linux';
        }
        if (preg_match('/Android/i', $userAgent)) {
            return 'Android';
        }
        if (preg_match('/iOS|iPhone|iPad|iPod/i', $userAgent)) {
            return 'iOS';
        }

        return 'Unknown Platform';
    }

    /**
     * Get location from IP address (placeholder - implement with actual IP geolocation service)
     */
    protected function getLocationFromIP(?string $ip): array
    {
        // This is a placeholder. In production, you would use a service like:
        // - ipapi.co
        // - IPinfo.io
        // - MaxMind GeoIP
        return [
            'ip' => $ip ?? 'Unknown',
            'country' => 'Unknown',
            'city' => 'Unknown',
        ];
    }

    /**
     * Setup MFA for authenticated user
     */
    public function setupMFA(Request $request): JsonResponse
    {
        try {
            $request->validate([
                'method' => 'required|string|in:totp,sms,email',
            ]);

            $user = $request->user();
            $method = $request->get('method');
            $secret = null;
            $backupCodes = [];

            if ($method === 'totp') {
                // Generate TOTP secret
                $secret = base64_encode(random_bytes(32));
                // Generate backup codes
                for ($i = 0; $i < 10; $i++) {
                    $backupCodes[] = strtoupper(substr(md5(uniqid($user->id . $i, true)), 0, 8));
                }
            }

            // Store pending MFA setup in cache
            Cache::put('mfa_setup:' . $user->id, [
                'method' => $method,
                'secret' => $secret,
                'backup_codes' => $backupCodes,
                'created_at' => now()->toISOString(),
            ], now()->addMinutes(30));

            Log::info('MFA setup initiated', ['user_id' => $user->id, 'method' => $method]);

            return $this->response->success([
                'method' => $method,
                'secret' => $secret,
                'backup_codes' => $backupCodes,
                'expires_in' => 1800, // 30 minutes
            ], 'MFA setup initiated successfully.');
        } catch (ValidationException $e) {
            return $this->response->error(
                $e->validator->errors()->first(),
                422,
                'VALIDATION_ERROR'
            );
        } catch (\Exception $e) {
            return $this->response->error(
                'MFA setup failed: ' . $e->getMessage(),
                500,
                'MFA_SETUP_ERROR',
                [],
                $e
            );
        }
    }

    /**
     * Verify MFA setup with code
     */
    public function verifyMFASetup(Request $request): JsonResponse
    {
        try {
            $request->validate([
                'code' => 'required|string',
            ]);

            $user = $request->user();
            $pendingSetup = Cache::get('mfa_setup:' . $user->id);

            if (!$pendingSetup) {
                return $this->response->error(
                    'MFA setup session expired. Please start over.',
                    400,
                    'MFA_SETUP_EXPIRED'
                );
            }

            // In production, verify TOTP code here
            // For now, accept any 6-digit code for TOTP
            if ($pendingSetup['method'] === 'totp' && strlen($request->code) === 6) {
                // TOTP verification would happen here
            }

            // Enable MFA for user
            $user->update([
                'two_factor_secret' => $pendingSetup['secret'],
                'two_factor_method' => $pendingSetup['method'],
                'two_factor_enabled' => true,
                'two_factor_verified_at' => now(),
            ]);

            Cache::forget('mfa_setup:' . $user->id);

            Log::info('MFA setup completed', ['user_id' => $user->id, 'method' => $pendingSetup['method']]);

            return $this->response->success([
                'verified' => true,
                'backup_codes' => $pendingSetup['backup_codes'],
            ], 'MFA enabled successfully. Please save your backup codes.');
        } catch (ValidationException $e) {
            return $this->response->error(
                $e->validator->errors()->first(),
                422,
                'VALIDATION_ERROR'
            );
        } catch (\Exception $e) {
            return $this->response->error(
                'MFA verification failed: ' . $e->getMessage(),
                500,
                'MFA_VERIFY_ERROR',
                [],
                $e
            );
        }
    }

    /**
     * Disable MFA for authenticated user
     */
    public function disableMFA(Request $request): JsonResponse
    {
        try {
            $request->validate([
                'password' => 'required|string',
            ]);

            $user = $request->user();

            // Verify password before disabling MFA
            if (!Hash::check($request->password, $user->password)) {
                return $this->response->error(
                    'Invalid password.',
                    401,
                    'INVALID_PASSWORD'
                );
            }

            $user->update([
                'two_factor_secret' => null,
                'two_factor_method' => null,
                'two_factor_enabled' => false,
                'two_factor_verified_at' => null,
            ]);

            Log::info('MFA disabled', ['user_id' => $user->id]);

            return $this->response->success(
                null,
                'MFA disabled successfully.'
            );
        } catch (ValidationException $e) {
            return $this->response->error(
                $e->validator->errors()->first(),
                422,
                'VALIDATION_ERROR'
            );
        } catch (\Exception $e) {
            return $this->response->error(
                'Failed to disable MFA: ' . $e->getMessage(),
                500,
                'MFA_DISABLE_ERROR',
                [],
                $e
            );
        }
    }

    /**
     * Get MFA status for authenticated user
     */
    public function getMFAStatus(Request $request): JsonResponse
    {
        try {
            $user = $request->user();

            return $this->response->success([
                'is_enabled' => $user->two_factor_enabled ?? false,
                'method' => $user->two_factor_method ?? null,
                'is_verified' => $user->two_factor_verified_at !== null,
            ], 'MFA status retrieved successfully.');
        } catch (\Exception $e) {
            return $this->response->error(
                'Failed to get MFA status: ' . $e->getMessage(),
                500,
                'MFA_STATUS_ERROR',
                [],
                $e
            );
        }
    }

    /**
     * Get all active sessions for authenticated user
     */
    public function getSessions(Request $request): JsonResponse
    {
        try {
            $user = $request->user();
            $currentTokenId = $request->user()->currentAccessToken()->id;

            $tokens = $user->tokens()->where('name', 'auth_coco_token')->get();

            $sessions = $tokens->map(function ($token) use ($currentTokenId) {
                return [
                    'id' => $token->id,
                    'device_id' => $token->id,
                    'device_info' => $this->getDeviceInfo($token->user_agent ?? ''),
                    'platform' => $this->getPlatformInfo($token->user_agent ?? ''),
                    'ip_address' => $token->ip_address ?? 'Unknown',
                    'user_agent' => $token->user_agent ?? 'Unknown',
                    'created_at' => $token->created_at->toISOString(),
                    'last_activity_at' => ($token->last_used_at ?? $token->created_at)->toISOString(),
                    'expires_at' => now()->addMinutes(20)->toISOString(),
                    'is_active' => $token->id === $currentTokenId,
                    'is_current' => $token->id === $currentTokenId,
                ];
            });

            return $this->response->success([
                'sessions' => $sessions,
            ], 'Sessions retrieved successfully.');
        } catch (\Exception $e) {
            return $this->response->error(
                'Failed to get sessions: ' . $e->getMessage(),
                500,
                'SESSIONS_ERROR',
                [],
                $e
            );
        }
    }

    /**
     * Terminate specific session
     */
    public function terminateSession(Request $request, string $sessionId): JsonResponse
    {
        try {
            $user = $request->user();
            $currentTokenId = $request->user()->currentAccessToken()->id;

            // Prevent terminating current session
            if ((string) $sessionId === (string) $currentTokenId) {
                return $this->response->error(
                    'Cannot terminate current session.',
                    400,
                    'CANNOT_TERMINATE_CURRENT'
                );
            }

            $deleted = $user->tokens()->where('id', $sessionId)->delete();

            if ($deleted === 0) {
                return $this->response->error(
                    'Session not found.',
                    404,
                    'SESSION_NOT_FOUND'
                );
            }

            Log::info('Session terminated', ['user_id' => $user->id, 'session_id' => $sessionId]);

            return $this->response->success(
                null,
                'Session terminated successfully.'
            );
        } catch (\Exception $e) {
            return $this->response->error(
                'Failed to terminate session: ' . $e->getMessage(),
                500,
                'SESSION_TERMINATE_ERROR',
                [],
                $e
            );
        }
    }

    /**
     * Terminate all other sessions
     */
    public function terminateOtherSessions(Request $request): JsonResponse
    {
        try {
            $user = $request->user();
            $currentTokenId = $request->user()->currentAccessToken()->id;

            $user->tokens()
                ->where('id', '!=', $currentTokenId)
                ->where('name', 'auth_coco_token')
                ->delete();

            Log::info('All other sessions terminated', ['user_id' => $user->id]);

            return $this->response->success(
                null,
                'All other sessions terminated successfully.'
            );
        } catch (\Exception $e) {
            return $this->response->error(
                'Failed to terminate sessions: ' . $e->getMessage(),
                500,
                'SESSIONS_TERMINATE_ERROR',
                [],
                $e
            );
        }
    }

    /**
     * Get security activity for authenticated user
     */
    public function getSecurityActivity(Request $request): JsonResponse
    {
        try {
            $user = $request->user();
            $limit = $request->get('limit', 10);

            $recentTokens = $user->tokens()
                ->where('name', 'auth_coco_token')
                ->orderBy('last_used_at', 'desc')
                ->limit($limit)
                ->get();

            $activities = $recentTokens->map(function ($token) {
                return [
                    'id' => $token->id,
                    'type' => 'login',
                    'description' => 'Login from ' . $this->getPlatformInfo($token->user_agent ?? ''),
                    'ip_address' => $token->ip_address ?? 'Unknown',
                    'device_info' => $token->user_agent ?? 'Unknown',
                    'timestamp' => ($token->last_used_at ?? $token->created_at)->toISOString(),
                    'status' => 'success',
                ];
            });

            return $this->response->success([
                'activities' => $activities,
            ], 'Security activity retrieved successfully.');
        } catch (\Exception $e) {
            return $this->response->error(
                'Failed to get security activity: ' . $e->getMessage(),
                500,
                'SECURITY_ACTIVITY_ERROR',
                [],
                $e
            );
        }
    }

    /**
     * Get lockout status for current IP
     */
    public function getLockoutStatus(Request $request): JsonResponse
    {
        try {
            $key = 'login_attempts:' . $request->ip();

            return $this->response->success([
                'is_locked' => RateLimiter::tooManyAttempts($key, 5),
                'remaining_seconds' => RateLimiter::availableIn($key),
                'attempts_remaining' => max(0, 5 - RateLimiter::attempts($key)),
            ], 'Lockout status retrieved successfully.');
        } catch (\Exception $e) {
            return $this->response->error(
                'Failed to get lockout status: ' . $e->getMessage(),
                500,
                'LOCKOUT_STATUS_ERROR',
                [],
                $e
            );
        }
    }
}
