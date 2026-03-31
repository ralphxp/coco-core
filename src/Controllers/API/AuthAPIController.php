<?php

namespace Codizium\Core\Controllers\API;

use Codizium\Core\Interfaces\AuthServiceInterface;
use Codizium\Core\Managers\PaystackManager;
use Codizium\Core\Models\Organization;
use Codizium\Core\Requests\LoginRequest;
use Codizium\Core\Requests\DisableMfaRequest;
use Codizium\Core\Requests\InitiateRegistrationRequest;
use Codizium\Core\Requests\ResetPasswordRequest;
use Codizium\Core\Requests\SendOtpRequest;
use Codizium\Core\Requests\SendPasswordResetPinRequest;
use Codizium\Core\Requests\SetupMfaRequest;
use Codizium\Core\Requests\VerifyMfaSetupRequest;
use Codizium\Core\Requests\VerifyOtpRequest;
use Codizium\Core\Requests\VerifyPasswordResetPinRequest;
use Codizium\Core\Requests\VerifyRegistrationOtpRequest;
use Codizium\Core\Models\User;
use Codizium\Core\Controllers\BaseController;
use Codizium\Core\Helpers\CoreJsonResponse;
use Codizium\Core\Requests\CreateUserRequest;
use Codizium\Core\Jobs\SendOtpJob;
use Codizium\Core\Jobs\SendLoginNotificationJob;
use Codizium\Core\Models\MemberRequest;
use Codizium\Core\Resources\UserResource;
use Codizium\Core\Services\MemberService;
use Codizium\Finance\Services\AccountService;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AuthAPIController extends BaseController
{
    protected AuthServiceInterface $authService;
    protected CoreJsonResponse $response;

    public function __construct(
        AuthServiceInterface $authService,
        protected AccountService $accountService,
        protected PaystackManager $paystackManager,
        protected MemberService $memberService
    ) {
        parent::__construct();
        $this->authService = $authService;
        $this->response = new CoreJsonResponse(null, request());
    }

    /**
     * Backward-compatible direct registration endpoint.
     * This keeps /auth/register route in sync with the OTP registration flow.
     */
    public function register(CreateUserRequest $request): JsonResponse
    {
        $email = strtolower($request->email);

        // Mark email as verified for this short session to reuse completeRegistration logic.
        Cache::put('reg_verified:' . $email, true, now()->addMinutes($this->registrationTokenTtlMinutes()));

        return $this->completeRegistration($request);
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
    public function initiateRegistration(InitiateRegistrationRequest $request): JsonResponse
    {
        try {
            $email = strtolower($request->email);

            // Check if email already exists
            if (User::where('email', $email)->exists()) {
                return $this->response->error(
                    'This email is already registered. Please login instead.',
                    400,
                    'EMAIL_EXISTS'
                );
            }

            $key = $this->rateLimitKey('reg_otp_attempts', $request, $email);

            if (RateLimiter::tooManyAttempts($key, $this->otpMaxAttempts())) {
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
            Cache::put('reg_otp:' . $email, $otp, now()->addMinutes($this->otpTtlMinutes()));

            // Increment rate limiter
            RateLimiter::hit($key, $this->rateLimitDecaySeconds());

            // Dispatch OTP email job
            SendOtpJob::dispatch(
                $email,
                $otp,
                'New User'
            )->onQueue('default');

            Log::info('Registration OTP sent', ['email' => $email]);

            return $this->response->success([
                'email' => $email,
                'expires_in' => $this->otpTtlMinutes() * 60,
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
    public function verifyRegistrationOtp(VerifyRegistrationOtpRequest $request): JsonResponse
    {
        try {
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
            $registrationToken = $this->createTemporaryToken('registration_verified', $email, $this->registrationTokenTtlMinutes());

            Log::info('Registration OTP verified', ['email' => $email]);

            return $this->response->success([
                'verified' => true,
                'registration_token' => $registrationToken,
                'expires_at' => now()->addMinutes($this->registrationTokenTtlMinutes())->toISOString(),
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
    public function completeRegistration(Organization $org, CreateUserRequest $request): JsonResponse
    {
        \DB::beginTransaction();
        try {
            $email = strtolower($request->email);
            $providedRegistrationToken = $request->input('registration_token');

            // Verify registration token
            $isVerified = false;
            if (!empty($providedRegistrationToken)) {
                $isVerified = $this->verifyTemporaryToken(
                    'registration_verified',
                    $providedRegistrationToken,
                    $email
                );
            }
            if (!$isVerified) {
                // Backward compatibility: older clients rely on email-bound cache flag.
                $isVerified = (bool) Cache::get('reg_verified:' . $email);
            }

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
                'organization_id' => $org->id,
            ]);

            // if(class_exists("\Codizium\SaveBox\Models\SaveBox")) {
            $user->assignRole('member'); // Default role for new users
            // }

            // Assign roles
            // if (!empty($validated['roles'])) {
            //     $roles = is_array($validated['roles']) ? $validated['roles'] : [$validated['roles']];
            //     $user->assignRole($roles);
            // } else {
            //     $user->assignRole('member'); // Default role
            // }

            // Create member request
            Log::info('Creating member request for new user', ['user_id' => $user->id, 'email' => $email]);
            $memberRequest = MemberRequest::create([
                'user_id' => $user->id,
                'organization_id' => $org->id,
                'first_name' => $validated['first_name'],
                'last_name' => $validated['last_name'],
                'email' => $email,
                'phone_number' => $validated['phone'],
                'status' => 'approved',
            ]);

            Log::info('Member request created and approved', ['member_request_id' => $memberRequest->id, 'user_id' => $user->id]);

            $paystackCustomer = $this->paystackManager->createOrUpdateCustomer([
                'email' => $email,
                'first_name' => $validated['first_name'],
                'last_name' => $validated['last_name'],
                'phone' => $validated['phone'],
            ]);

            $paystackCustomerIdentifier = $this->extractPaystackCustomerIdentifier($paystackCustomer);

            if (!$paystackCustomerIdentifier) {
                Log::error('Failed to create or resolve Paystack customer', [
                    'user_id' => $user->id,
                    'email' => $email,
                    'response' => $paystackCustomer,
                ]);

                return $this->response->error(
                    'Failed to create payment customer. Please try again later.',
                    500,
                    'PAYMENT_CUSTOMER_ERROR'
                );
            }

            $acc = $this->paystackManager->createDedicatedAccount([
                "customer" => $paystackCustomerIdentifier,
                "preferred_bank" => "wema-bank",
                ...$user->only('first_name', 'last_name', 'email', 'phone')
            ]);

            Log::info('Paystack dedicated account creation response', ['response' => $acc]);
            if ($acc && $acc->status) {
                $data["account_number"] = $acc->data->account_number;
                $data['currency'] = 'NGN';
                $data['name'] = $validated['first_name'] . ' ' . $validated['last_name'];
                $data["account_type"] = "saving";
                $data['is_dedicated'] = true;
                $data['host'] = 'paystack';
                $data['metadata'] = [
                    'bank' => $acc->data->bank,
                    'account_name' => $acc->data->account_name,
                    'id' => $acc->data->id,
                    "currency" => $acc->data->currency
                ];
                $data['user_id'] = $user->id;
                $data['bank_name'] = $acc->data->bank;
                $data['is_dedicated'] = true;
                $data['is_default'] = false;
                $account = $this->accountService->create_account($data);

                $this->accountService->deposit($account->account_number, 200);
            } else {
                Log::error('Failed to create Paystack dedicated account', ['response' => $acc]);
                return $this->response->error(
                    'Failed to create payment account. Please try again later.',
                    500,
                    'PAYMENT_ACCOUNT_ERROR'
                );
            }

            $data['first_name'] = $validated['first_name'];
            $data['last_name'] = $validated['last_name'];
            $member = $this->memberService->create($data);

            if ($request->hasFile('avatar')) {
                $member->attach($request->file('avatar'), 'avatar');
            }
            // Create auth token
            $token = $user->createToken('auth_token')->plainTextToken;

            // Clear registration verification token
            Cache::forget('reg_verified:' . $email);

            // Fire registered event
            event(new Registered($user));

            Log::info('User registered successfully', ['user_id' => $user->id, 'email' => $email]);
            \DB::commit();

            return $this->response->created([
                'user' => (new UserResource($user))->toArray($request),
                'member_request' => [
                    'id' => $memberRequest->id,
                    'status' => $memberRequest->status,
                ],
                'token' => $token,
                'expires_at' => now()->addMinutes($this->authTokenTtlMinutes())->toISOString(),
            ], 'Registration completed successfully!');
        } catch (\Exception $e) {
            Log::error('Registration failed', ['error' => $e->getMessage()]);
            \DB::rollBack();
            return $this->response->error(
                'Failed to complete registration ',
                500,
                'REGISTRATION_ERROR',
                [],
                $e
            );
        }
    }

    private function extractPaystackCustomerIdentifier($response): ?string
    {
        if (!$response || !isset($response->status) || $response->status !== true) {
            return null;
        }

        $data = $response->data ?? null;
        if (!$data) {
            return null;
        }

        if (!empty($data->customer_code)) {
            return (string) $data->customer_code;
        }

        if (!empty($data->id)) {
            return (string) $data->id;
        }

        return null;
    }

    /**
     * Send OTP to email
     */
    public function sendOtp(SendOtpRequest $request): JsonResponse
    {
        try {
            $email = strtolower($request->email);
            $key = $this->rateLimitKey('otp_attempts', $request, $email);

            if (RateLimiter::tooManyAttempts($key, $this->otpMaxAttempts())) {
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
            Cache::put('otp:' . $email, $otp, now()->addMinutes($this->otpTtlMinutes()));

            // Increment rate limiter
            RateLimiter::hit($key, $this->rateLimitDecaySeconds());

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
    public function verifyOtp(VerifyOtpRequest $request): JsonResponse
    {
        try {
            $email = strtolower($request->email);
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
            $token = $this->createTemporaryToken('otp_verified', $email, $this->otpTokenTtlMinutes());

            Log::info('OTP verified successfully', ['email' => $email]);

            return $this->response->success([
                'verified' => true,
                'token' => $token,
                'expires_at' => now()->addMinutes($this->otpTokenTtlMinutes())->toISOString(),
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
            $normalizedEmail = strtolower((string) $request->input('email'));
            $key = $this->rateLimitKey('login_attempts', $request, $normalizedEmail);
            if (RateLimiter::tooManyAttempts($key, $this->loginMaxAttempts())) {
                return $this->response->error(
                    'Too many login attempts. Please try again later.',
                    429,
                    'RATE_LIMIT_EXCEEDED',
                    ['retry_after' => RateLimiter::availableIn($key)]
                );
            }

            $fields = $request->validated();
            $user = User::where('email', strtolower($fields['email']))->first();
            // Increment rate limiter on failed attempt
            if (!$user || !Hash::check($fields['password'], $user->password)) {
                RateLimiter::hit($key, $this->rateLimitDecaySeconds());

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
            Log::info('Login successful', ['user_id' => $user->id, 'email' => $user->email]);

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
                'expires_at' => now()->addMinutes($this->authTokenTtlMinutes())->toISOString(),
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
        $user = $request->user();
        $result = $this->authService->logout($request);

        if (($result['success'] ?? false) === true && $user) {
            event(new AuthActivityChanged('logout', [
                'source' => 'api',
                'guard' => 'sanctum',
                'organization_id' => $user->organization_id,
                'user_id' => $user->id,
                'user_name' => $user->name,
                'user_email' => $user->email,
                'ip' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]));
        }

        return $this->serviceResponse($result, 'Logged out successfully');
    }

    public function updateDeviceToken(Request $request)
    {
        $request->validate([
            'token' => 'required|string',
            'platform' => 'required|in:ios,android',
        ]);

        $request->user()->update([
            'fcm_token' => $request->token,
            'fcm_platform' => $request->platform,
        ]);

        return $this->response->success($request->user(), 'Device token updated successfully');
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
     * Update current authenticated user profile
     */
    public function updateProfile(Request $request): JsonResponse
    {
        try {
            $user = $request->user();

            if (!$user) {
                return $this->response->unauthorized('User not authenticated');
            }

            $validated = $request->validate([
                'name' => 'sometimes|string|max:255',
            ]);

            if (!empty($validated['name'])) {
                $user->update(['name' => $validated['name']]);
            }

            return $this->response->success(
                (new UserResource($user))->toArray($request),
                'User profile updated successfully'
            );
        } catch (\Exception $e) {
            return $this->response->error(
                'Failed to update user profile: ' . $e->getMessage(),
                500,
                'USER_PROFILE_UPDATE_ERROR',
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
        return $this->serviceResponse(
            $this->authService->refresh($request),
            'Token refreshed successfully'
        );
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
    public function sendPasswordResetPin(SendPasswordResetPinRequest $request): JsonResponse
    {
        return $this->serviceResponse(
            $this->authService->sendPasswordResetPin($request, strtolower($request->email)),
            'Password reset PIN sent successfully. Please check your email.'
        );
    }

    /**
     * Verify password reset PIN
     */
    public function verifyPasswordResetPin(VerifyPasswordResetPinRequest $request): JsonResponse
    {
        return $this->serviceResponse(
            $this->authService->verifyPasswordResetPin(
                strtolower($request->email),
                (string) $request->pin
            ),
            'PIN verified successfully. You can now reset your password.'
        );
    }

    /**
     * Reset password after PIN verification
     */
    public function resetPassword(ResetPasswordRequest $request): JsonResponse
    {
        return $this->serviceResponse(
            $this->authService->resetPassword(
                strtolower($request->email),
                (string) $request->password,
                $request->input('reset_token')
            ),
            'Password reset successfully. Please login with your new password.'
        );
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
     * Create and persist a short-lived verification token linked to an email.
     */
    protected function createTemporaryToken(string $namespace, string $email, int $ttlMinutes): string
    {
        $token = Str::random(64);
        Cache::put($namespace . ':token:' . $token, $email, now()->addMinutes($ttlMinutes));
        Cache::put($namespace . ':email:' . $email, true, now()->addMinutes($ttlMinutes));

        return $token;
    }

    /**
     * Validate a short-lived verification token and consume it.
     */
    protected function verifyTemporaryToken(string $namespace, string $token, string $email): bool
    {
        $tokenCacheKey = $namespace . ':token:' . $token;
        $cachedEmail = Cache::get($tokenCacheKey);

        if ($cachedEmail !== $email) {
            return false;
        }

        Cache::forget($tokenCacheKey);
        Cache::forget($namespace . ':email:' . $email);

        return true;
    }

    /**
     * Setup MFA for authenticated user
     */
    public function setupMFA(SetupMfaRequest $request): JsonResponse
    {
        return $this->serviceResponse(
            $this->authService->setupMFA($request),
            'MFA setup initiated successfully.'
        );
    }

    /**
     * Verify MFA setup with code
     */
    public function verifyMFASetup(VerifyMfaSetupRequest $request): JsonResponse
    {
        return $this->serviceResponse(
            $this->authService->verifyMFASetup($request),
            'MFA enabled successfully. Please save your backup codes.'
        );
    }

    /**
     * Disable MFA for authenticated user
     */
    public function disableMFA(DisableMfaRequest $request): JsonResponse
    {
        return $this->serviceResponse(
            $this->authService->disableMFA($request),
            'MFA disabled successfully.'
        );
    }

    /**
     * Get MFA status for authenticated user
     */
    public function getMFAStatus(Request $request): JsonResponse
    {
        return $this->serviceResponse(
            $this->authService->getMFAStatus($request),
            'MFA status retrieved successfully.'
        );
    }

    /**
     * Get all active sessions for authenticated user
     */
    public function getSessions(Request $request): JsonResponse
    {
        return $this->serviceResponse(
            $this->authService->getSessions($request),
            'Sessions retrieved successfully.'
        );
    }

    /**
     * Terminate specific session
     */
    public function terminateSession(Request $request, string $sessionId): JsonResponse
    {
        return $this->serviceResponse(
            $this->authService->terminateSession($request, $sessionId),
            'Session terminated successfully.'
        );
    }

    /**
     * Terminate all other sessions
     */
    public function terminateOtherSessions(Request $request): JsonResponse
    {
        return $this->serviceResponse(
            $this->authService->terminateOtherSessions($request),
            'All other sessions terminated successfully.'
        );
    }

    /**
     * Get security activity for authenticated user
     */
    public function getSecurityActivity(Request $request): JsonResponse
    {
        return $this->serviceResponse(
            $this->authService->getSecurityActivity($request),
            'Security activity retrieved successfully.'
        );
    }

    /**
     * Get lockout status for current IP
     */
    public function getLockoutStatus(Request $request): JsonResponse
    {
        return $this->serviceResponse(
            $this->authService->getLockoutStatus($request),
            'Lockout status retrieved successfully.'
        );
    }

    protected function authTokenTtlMinutes(): int
    {
        return (int) config('coco.auth.token_ttl_minutes', 20);
    }

    protected function otpTtlMinutes(): int
    {
        return (int) config('coco.auth.otp_ttl_minutes', 10);
    }

    protected function otpTokenTtlMinutes(): int
    {
        return (int) config('coco.auth.registration_ttl_minutes', 15);
    }

    protected function registrationTokenTtlMinutes(): int
    {
        return (int) config('coco.auth.registration_ttl_minutes', 15);
    }

    protected function passwordResetTokenTtlMinutes(): int
    {
        return (int) config('coco.auth.password_reset_ttl_minutes', 15);
    }

    protected function mfaSetupTtlMinutes(): int
    {
        return (int) config('coco.auth.mfa_setup_ttl_minutes', 30);
    }

    protected function loginMaxAttempts(): int
    {
        return (int) config('coco.auth.login_max_attempts', 5);
    }

    protected function otpMaxAttempts(): int
    {
        return (int) config('coco.auth.otp_max_attempts', 3);
    }

    protected function passwordResetMaxAttempts(): int
    {
        return (int) config('coco.auth.password_reset_max_attempts', 3);
    }

    protected function pinMaxAttempts(): int
    {
        return (int) config('coco.auth.pin_max_attempts', 5);
    }

    protected function rateLimitDecaySeconds(): int
    {
        return (int) config('coco.auth.rate_limit_decay_seconds', 3600);
    }

    protected function rateLimitKey(string $action, Request $request, ?string $identifier = null): string
    {
        $suffix = $identifier ?: $request->ip();
        return sprintf('%s:%s|%s', $action, strtolower((string) $suffix), $request->ip());
    }

    protected function serviceResponse(array $result, string $defaultSuccessMessage): JsonResponse
    {
        if (($result['success'] ?? false) === true) {
            return $this->response->success(
                $result['data'] ?? null,
                $result['message'] ?? $defaultSuccessMessage,
                $result['status'] ?? 200
            );
        }

        $error = $result['error'] ?? [];
        $details = [];
        if (isset($error['retry_after'])) {
            $details['retry_after'] = $error['retry_after'];
        }

        return $this->response->error(
            $error['message'] ?? 'Operation failed.',
            $result['status'] ?? 400,
            $error['code'] ?? 'SERVICE_ERROR',
            $details
        );
    }
}
