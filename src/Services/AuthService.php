<?php

namespace Codizium\Core\Services;

use Codizium\Core\Interfaces\AuthServiceInterface;
use Codizium\Core\Jobs\SendOtpJob;
use Codizium\Core\Models\User;
use Codizium\Core\Models\PasswordResetPin;
use Codizium\Core\Helpers\CoreJsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

/**
 * Comprehensive Authentication Service
 * 
 * Handles all authentication operations:
 * - Login/logout with rate limiting
 * - Password reset with PIN
 * - MFA setup and verification
 * - Session management
 * - Security monitoring
 */
class AuthService implements AuthServiceInterface
{
    protected CoreJsonResponse $response;

    public function __construct()
    {
        $this->response = new CoreJsonResponse(null, request());
    }

    /**
     * Attempt user login
     */
    public function login(array $credentials, Request $request): array
    {
        $key = 'login_attempts:' . $request->ip();
        
        $loginMaxAttempts = (int) config('coco.auth.login_max_attempts', 5);
        if (RateLimiter::tooManyAttempts($key, $loginMaxAttempts)) {
            return [
                'success' => false,
                'error' => [
                    'code' => 'RATE_LIMIT_EXCEEDED',
                    'message' => 'Too many login attempts. Please try again later.',
                    'retry_after' => RateLimiter::availableIn($key),
                ],
                'status' => 429,
            ];
        }

        $user = User::where('email', $credentials['email'])->first();

        if (!$user || !Hash::check($credentials['password'], $user->password)) {
            RateLimiter::hit($key);
            return [
                'success' => false,
                'error' => [
                    'code' => 'INVALID_CREDENTIALS',
                    'message' => 'Invalid email or password.',
                ],
                'status' => 401,
            ];
        }

        if ($user->two_factor_enabled) {
            return [
                'success' => false,
                'error' => [
                    'code' => 'MFA_REQUIRED',
                    'message' => 'Two-factor authentication is required.',
                ],
                'status' => 200,
                'requires_mfa' => true,
            ];
        }

        RateLimiter::clear($key);
        $token = $user->createToken('auth_coco_token')->plainTextToken;

        Log::info('Login successful', ['user_id' => $user->id]);

        return [
            'success' => true,
                'data' => [
                    'user' => $user,
                    'token' => $token,
                    'expires_at' => now()->addMinutes($this->authTokenTtlMinutes())->toISOString(),
                ],
            'message' => 'Login successful',
            'status' => 200,
        ];
    }

    /**
     * Logout user
     */
    public function logout(Request $request): array
    {
        try {
            $request->user()->tokens()->delete();
            return [
                'success' => true,
                'message' => 'Logged out successfully',
                'status' => 200,
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'error' => [
                    'code' => 'LOGOUT_ERROR',
                    'message' => 'Logout failed: ' . $e->getMessage(),
                ],
                'status' => 500,
            ];
        }
    }

    /**
     * Refresh authentication token
     */
    public function refresh(Request $request): array
    {
        try {
            $user = $request->user();
            if (!$user) {
                return [
                    'success' => false,
                    'error' => ['code' => 'UNAUTHORIZED', 'message' => 'User not authenticated'],
                    'status' => 401,
                ];
            }

            $request->user()->currentAccessToken()->delete();
            $token = $user->createToken('auth_coco_token')->plainTextToken;

            return [
                'success' => true,
                'data' => [
                    'token' => $token,
                    'expires_at' => now()->addMinutes($this->authTokenTtlMinutes())->toISOString(),
                ],
                'status' => 200,
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'error' => ['code' => 'TOKEN_REFRESH_ERROR', 'message' => $e->getMessage()],
                'status' => 500,
            ];
        }
    }

    /**
     * Send password reset PIN
     */
    public function sendPasswordResetPin(Request $request, string $email): array
    {
        $user = User::where('email', $email)->first();
        if (!$user) {
            return [
                'success' => true,
                'data' => ['email' => $email, 'expires_in' => $this->passwordResetTokenTtlMinutes() * 60],
                'message' => 'If the account exists, a password reset PIN has been sent.',
                'status' => 200,
            ];
        }

        $key = $this->rateLimitKey('password_reset_attempts', $request, $email);
        
        if (RateLimiter::tooManyAttempts($key, $this->passwordResetMaxAttempts())) {
            return [
                'success' => false,
                'error' => [
                    'code' => 'RATE_LIMIT_EXCEEDED',
                    'message' => 'Too many reset requests.',
                    'retry_after' => RateLimiter::availableIn($key),
                ],
                'status' => 429,
            ];
        }

        PasswordResetPin::where('email', $email)->where('used', false)->update(['used' => true]);

        $pin = str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        
        PasswordResetPin::create([
            'email' => $email,
            'pin' => $pin,
            'expires_at' => now()->addMinutes($this->passwordResetTokenTtlMinutes()),
        ]);
        
        RateLimiter::hit($key, $this->rateLimitDecaySeconds());
        $userName = $user->name ?? $user->first_name ?? 'User';

        SendOtpJob::dispatch(
            $email,
            $pin,
            $userName,
            'Password Reset'
        )->onQueue('default');

        Log::info('Password reset PIN sent', ['email' => $email]);

        return [
            'success' => true,
            'data' => ['email' => $email, 'expires_in' => $this->passwordResetTokenTtlMinutes() * 60],
            'status' => 200,
        ];
    }

    /**
     * Verify password reset PIN
     */
    public function verifyPasswordResetPin(string $email, string $pin): array
    {
        $resetPin = PasswordResetPin::findValidPin($email, $pin);

        if (!$resetPin) {
            return [
                'success' => false,
                'error' => ['code' => 'INVALID_PIN', 'message' => 'Invalid or expired PIN.'],
                'status' => 400,
            ];
        }

        $resetPin->incrementAttempts();

        if ($resetPin->hasExceededMaxAttempts((int) config('coco.auth.pin_max_attempts', 5))) {
            $resetPin->markAsUsed();
            return [
                'success' => false,
                'error' => ['code' => 'PIN_ATTEMPTS_EXCEEDED', 'message' => 'Too many attempts.'],
                'status' => 400,
            ];
        }

        $resetPin->markAsUsed();
        $resetToken = $this->createTemporaryToken('password_reset_verified', $email, $this->passwordResetTokenTtlMinutes());

        return [
            'success' => true,
            'data' => [
                'verified' => true,
                'reset_token' => $resetToken,
                'expires_at' => now()->addMinutes($this->passwordResetTokenTtlMinutes())->toISOString(),
            ],
            'status' => 200,
        ];
    }

    /**
     * Complete password reset
     */
    public function resetPassword(string $email, string $password, ?string $resetToken = null): array
    {
        $isVerified = false;
        if (!empty($resetToken)) {
            $isVerified = $this->verifyTemporaryToken('password_reset_verified', $resetToken, $email);
        }
        if (!$isVerified) {
            // Backward compatibility with previous email-bound cache key.
            $isVerified = (bool) Cache::get('password_reset_verified:' . $email);
        }

        if (!$isVerified) {
            return [
                'success' => false,
                'error' => ['code' => 'RESET_EXPIRED', 'message' => 'Reset session expired.'],
                'status' => 400,
            ];
        }

        $user = User::where('email', $email)->first();
        if (!$user) {
            return [
                'success' => false,
                'error' => ['code' => 'USER_NOT_FOUND', 'message' => 'User not found.'],
                'status' => 404,
            ];
        }

        $user->update(['password' => Hash::make($password)]);
        Cache::forget('password_reset_verified:' . $email);
        $user->tokens()->delete();

        Log::info('Password reset completed', ['user_id' => $user->id]);

        return [
            'success' => true,
            'message' => 'Password reset successfully.',
            'status' => 200,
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
     * Setup MFA for user
     */
    public function setupMFA(Request $request): array
    {
        $user = $request->user();
        if (!$user) {
            return ['success' => false, 'error' => ['code' => 'UNAUTHORIZED', 'message' => 'User not authenticated'], 'status' => 401];
        }

        $method = (string) $request->input('method');
        $secret = null;
        $backupCodes = [];

        if ($method === 'totp') {
            $secret = base64_encode(random_bytes(32));
            for ($i = 0; $i < 10; $i++) {
                $backupCodes[] = strtoupper(substr(md5(uniqid($user->id . $i, true)), 0, 8));
            }
        }

        Cache::put('mfa_setup:' . $user->id, [
            'method' => $method,
            'secret' => $secret,
            'backup_codes' => $backupCodes,
            'created_at' => now()->toISOString(),
        ], now()->addMinutes($this->mfaSetupTtlMinutes()));

        return [
            'success' => true,
            'data' => [
                'method' => $method,
                'secret' => $secret,
                'backup_codes' => $backupCodes,
                'expires_in' => $this->mfaSetupTtlMinutes() * 60,
            ],
            'status' => 200,
        ];
    }

    /**
     * Verify MFA setup
     */
    public function verifyMFASetup(Request $request): array
    {
        $user = $request->user();
        if (!$user) {
            return ['success' => false, 'error' => ['code' => 'UNAUTHORIZED', 'message' => 'User not authenticated'], 'status' => 401];
        }

        $pendingSetup = Cache::get('mfa_setup:' . $user->id);
        
        if (!$pendingSetup) {
            return ['success' => false, 'error' => ['code' => 'MFA_SETUP_EXPIRED', 'message' => 'Setup session expired.'], 'status' => 400];
        }

        $user->update([
            'two_factor_secret' => $pendingSetup['secret'],
            'two_factor_method' => $pendingSetup['method'],
            'two_factor_enabled' => true,
            'two_factor_verified_at' => now(),
        ]);

        Cache::forget('mfa_setup:' . $user->id);

        return [
            'success' => true,
            'data' => ['verified' => true, 'backup_codes' => $pendingSetup['backup_codes']],
            'status' => 200,
        ];
    }

    /**
     * Disable MFA
     */
    public function disableMFA(Request $request): array
    {
        $user = $request->user();
        if (!$user) {
            return ['success' => false, 'error' => ['code' => 'UNAUTHORIZED', 'message' => 'User not authenticated'], 'status' => 401];
        }

        if (!Hash::check((string) $request->input('password'), $user->password)) {
            return ['success' => false, 'error' => ['code' => 'INVALID_PASSWORD', 'message' => 'Invalid password.'], 'status' => 401];
        }

        $user->update([
            'two_factor_secret' => null,
            'two_factor_method' => null,
            'two_factor_enabled' => false,
            'two_factor_verified_at' => null,
        ]);

        return ['success' => true, 'message' => 'MFA disabled successfully.', 'status' => 200];
    }

    /**
     * Get MFA status
     */
    public function getMFAStatus(Request $request): array
    {
        $user = $request->user();
        if (!$user) {
            return ['success' => false, 'error' => ['code' => 'UNAUTHORIZED', 'message' => 'User not authenticated'], 'status' => 401];
        }

        return [
            'success' => true,
            'data' => [
                'is_enabled' => $user->two_factor_enabled ?? false,
                'method' => $user->two_factor_method ?? null,
                'is_verified' => $user->two_factor_verified_at !== null,
            ],
            'status' => 200,
        ];
    }

    /**
     * Get all active sessions
     */
    public function getSessions(Request $request): array
    {
        $user = $request->user();
        if (!$user) {
            return ['success' => false, 'error' => ['code' => 'UNAUTHORIZED', 'message' => 'User not authenticated'], 'status' => 401];
        }

        $tokens = $user->tokens()->where('name', 'auth_coco_token')->get();
        $currentTokenId = $request->user()->currentAccessToken()->id;

        $sessions = $tokens->map(function ($token) use ($currentTokenId) {
            $deviceInfo = $this->extractDeviceInfo($token->user_agent ?? '');
            return [
                'id' => $token->id,
                'device_id' => $token->id,
                'device_info' => $deviceInfo['device_type'],
                'platform' => $deviceInfo['platform'],
                'ip_address' => $token->ip_address ?? 'Unknown',
                'user_agent' => $token->user_agent ?? 'Unknown',
                'created_at' => $token->created_at->toISOString(),
                'last_activity_at' => ($token->last_used_at ?? $token->created_at)->toISOString(),
                'expires_at' => now()->addMinutes($this->authTokenTtlMinutes())->toISOString(),
                'is_active' => $token->id === $currentTokenId,
                'is_current' => $token->id === $currentTokenId,
            ];
        });

        return ['success' => true, 'data' => ['sessions' => $sessions], 'status' => 200];
    }

    /**
     * Terminate specific session
     */
    public function terminateSession(Request $request, string $sessionId): array
    {
        $user = $request->user();
        if (!$user) {
            return ['success' => false, 'error' => ['code' => 'UNAUTHORIZED', 'message' => 'User not authenticated'], 'status' => 401];
        }

        $currentTokenId = $request->user()->currentAccessToken()->id;
        
        if ($sessionId === (string) $currentTokenId) {
            return ['success' => false, 'error' => ['code' => 'CANNOT_TERMINATE_CURRENT', 'message' => 'Cannot terminate current session'], 'status' => 400];
        }

        $deleted = $user->tokens()->where('id', $sessionId)->delete();
        if ($deleted === 0) {
            return ['success' => false, 'error' => ['code' => 'SESSION_NOT_FOUND', 'message' => 'Session not found.'], 'status' => 404];
        }

        return ['success' => true, 'message' => 'Session terminated successfully.', 'status' => 200];
    }

    /**
     * Terminate all other sessions
     */
    public function terminateOtherSessions(Request $request): array
    {
        $user = $request->user();
        if (!$user) {
            return ['success' => false, 'error' => ['code' => 'UNAUTHORIZED', 'message' => 'User not authenticated'], 'status' => 401];
        }

        $currentTokenId = $request->user()->currentAccessToken()->id;
        
        $user->tokens()->where('id', '!=', $currentTokenId)->where('name', 'auth_coco_token')->delete();

        return ['success' => true, 'message' => 'All other sessions terminated successfully.', 'status' => 200];
    }

    /**
     * Get security activity
     */
    public function getSecurityActivity(Request $request): array
    {
        $user = $request->user();
        if (!$user) {
            return ['success' => false, 'error' => ['code' => 'UNAUTHORIZED', 'message' => 'User not authenticated'], 'status' => 401];
        }

        $limit = $request->get('limit', 10);
        
        $recentTokens = $user->tokens()->where('name', 'auth_coco_token')->orderBy('last_used_at', 'desc')->limit($limit)->get();

        $activities = $recentTokens->map(function ($token) {
            return [
                'id' => $token->id,
                'type' => 'login',
                'description' => 'Login from ' . $this->extractDeviceInfo($token->user_agent ?? '')['platform'],
                'ip_address' => $token->ip_address ?? 'Unknown',
                'device_info' => $token->user_agent ?? 'Unknown',
                'timestamp' => ($token->last_used_at ?? $token->created_at)->toISOString(),
                'status' => 'success',
            ];
        });

        return ['success' => true, 'data' => ['activities' => $activities], 'status' => 200];
    }

    /**
     * Get lockout status
     */
    public function getLockoutStatus(Request $request): array
    {
        $email = strtolower((string) $request->query('email', ''));
        $key = $this->rateLimitKey('login_attempts', $request, $email);
        $loginMaxAttempts = (int) config('coco.auth.login_max_attempts', 5);
        
        return [
            'success' => true,
            'data' => [
                'is_locked' => RateLimiter::tooManyAttempts($key, $loginMaxAttempts),
                'remaining_seconds' => RateLimiter::availableIn($key),
                'attempts_remaining' => max(0, $loginMaxAttempts - RateLimiter::attempts($key)),
            ],
            'status' => 200,
        ];
    }

    /**
     * Extract device info from user agent
     */
    protected function extractDeviceInfo(string $userAgent): array
    {
        $type = preg_match('/(Mobile|Tablet|Android|iPhone|iPad|iPod)/i', $userAgent) ? 'Mobile/Tablet Device' : 'Desktop Device';
        
        $os = 'Unknown';
        if (preg_match('/Windows/i', $userAgent)) $os = 'Windows';
        elseif (preg_match('/Macintosh|Mac OS/i', $userAgent)) $os = 'macOS';
        elseif (preg_match('/Android/i', $userAgent)) $os = 'Android';
        elseif (preg_match('/iOS|iPhone|iPad|iPod/i', $userAgent)) $os = 'iOS';

        return ['device_type' => $type, 'platform' => $os];
    }

    protected function authTokenTtlMinutes(): int
    {
        return (int) config('coco.auth.token_ttl_minutes', 20);
    }

    protected function passwordResetTokenTtlMinutes(): int
    {
        return (int) config('coco.auth.password_reset_ttl_minutes', 15);
    }

    protected function passwordResetMaxAttempts(): int
    {
        return (int) config('coco.auth.password_reset_max_attempts', 3);
    }

    protected function mfaSetupTtlMinutes(): int
    {
        return (int) config('coco.auth.mfa_setup_ttl_minutes', 30);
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
}
