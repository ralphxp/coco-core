<?php

namespace Codizium\CocoCore\Controllers\API;

use App\Http\Requests\Auth\LoginRequest;
use App\Models\User;
use Codizium\CocoCore\Controllers\BaseController;
use Codizium\CocoCore\Helpers\CoreJsonResponse;
use Codizium\CocoCore\Enums\ResponseStatus;
use Codizium\CocoCore\Requests\CreateUserRequest;
use Codizium\CocoCore\Resources\UserResource;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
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

    public function register_user(CreateUserRequest $request): JsonResponse
    {
        try {
            $validated = $request->validated();

            $user = User::create([
                ...$validated,
                'name' => "{$validated['first_name']} {$validated['last_name']}"
            ]);

            if ($request->hasFile('avatar')) {
                $user->attach($request->file('avatar'), 'avatar');
            }

            $user->assignRole($request->input("role"));

            $user->createToken('auth');
            event(new Registered($user));

            return $this->response->created(
                (new UserResource($user))->toArray($request),
                'User registered successfully',
                [],
                true // Encrypt sensitive data
            );
        } catch (\Exception $e) {
            return $this->response->error(
                'Failed to register user: ' . $e->getMessage(),
                500,
                'USER_REGISTRATION_ERROR',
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

            return $this->response->success([
                'user' => (new UserResource($user))->toArray($request),
                'token' => $token,
                'expires_at' => now()->addMinutes(20)->toISOString(),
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
                'expires_at' => now()->addMinutes(20)->toISOString(),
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
}
