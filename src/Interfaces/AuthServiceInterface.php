<?php

namespace Codizium\CocoCore\Interfaces;

use Codizium\CocoCore\Models\Member;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

/**
 * Authentication Service Interface for dependency injection
 * 
 * Defines the contract for authentication-related operations in the coco-core module.
 * Provides methods for user authentication, JWT token management, and security operations.
 */
interface AuthServiceInterface
{
    /**
     * Authenticate user with credentials
     * 
     * @param array $credentials Login credentials
     * @return array Authentication result with token
     * @throws \Exception If authentication fails
     */
    public function authenticate(array $credentials): array;

    /**
     * Register new user
     * 
     * @param array $data User registration data
     * @return array Registration result with user and token
     * @throws \Exception If registration fails
     */
    public function register(array $data): array;

    /**
     * Generate JWT token for user
     * 
     * @param Member $user User instance
     * @param string $expiresAt Token expiration time
     * @return string
     */
    public function generateToken(Member $user, string $expiresAt = '+1 day'): string;

    /**
     * Validate JWT token
     * 
     * @param string $token JWT token
     * @return array|null Token payload or null if invalid
     */
    public function validateToken(string $token): ?array;

    /**
     * Refresh JWT token
     * 
     * @param string $refreshToken Refresh token
     * @return array New token pair
     * @throws \Exception If refresh token is invalid or expired
     */
    public function refreshToken(string $refreshToken): array;

    /**
     * Logout user and invalidate token
     * 
     * @param string $token JWT token to invalidate
     * @return bool
     * @throws \Exception If token invalidation fails
     */
    public function logout(string $token): bool;

    /**
     * Get current authenticated user
     * 
     * @param Request $request Request instance
     * @return Member|null
     */
    public function getCurrentUser(Request $request): ?Member;

    /**
     * Check if user is authenticated
     * 
     * @param Request $request Request instance
     * @return bool
     */
    public function isAuthenticated(Request $request): bool;

    /**
     * Request password reset
     * 
     * @param string $email User email
     * @return array Reset token and instructions
     * @throws \Exception If user not found or reset fails
     */
    public function requestPasswordReset(string $email): array;

    /**
     * Reset password with token
     * 
     * @param array $data Reset data including token and new password
     * @return bool
     * @throws \Exception If token is invalid or reset fails
     */
    public function resetPassword(array $data): bool;

    /**
     * Verify user email address
     * 
     * @param string $token Verification token
     * @return bool
     * @throws \Exception If verification fails
     */
    public function verifyEmail(string $token): bool;

    /**
     * Generate email verification token
     * 
     * @param string $userId User ID
     * @return string Verification token
     * @throws \Exception If user not found
     */
    public function generateEmailVerificationToken(string $userId): string;

    /**
     * Enable two-factor authentication for user
     * 
     * @param string $userId User ID
     * @return array Secret and QR code
     * @throws \Exception If user not found or setup fails
     */
    public function enableTwoFactor(string $userId): array;

    /**
     * Verify two-factor authentication code
     * 
     * @param string $userId User ID
     * @param string $code TOTP code
     * @return bool
     * @throws \Exception If user not found
     */
    public function verifyTwoFactorCode(string $userId, string $code): bool;

    /**
     * Disable two-factor authentication for user
     * 
     * @param string $userId User ID
     * @param string $code TOTP code for confirmation
     * @return bool
     * @throws \Exception If user not found or code verification fails
     */
    public function disableTwoFactor(string $userId, string $code): bool;

    /**
     * Check if user has two-factor authentication enabled
     * 
     * @param string $userId User ID
     * @return bool
     */
    public function hasTwoFactorEnabled(string $userId): bool;

    /**
     * Get user active sessions
     * 
     * @param string $userId User ID
     * @return Collection
     */
    public function getActiveSessions(string $userId): Collection;

    /**
     * Revoke user session
     * 
     * @param string $userId User ID
     * @param string $sessionId Session ID
     * @return bool
     * @throws \Exception If session not found or revocation fails
     */
    public function revokeSession(string $userId, string $sessionId): bool;

    /**
     * Revoke all user sessions
     * 
     * @param string $userId User ID
     * @return bool
     * @throws \Exception If revocation fails
     */
    public function revokeAllSessions(string $userId): bool;

    /**
     * Log authentication attempt
     * 
     * @param array $data Log data
     * @return void
     */
    public function logAuthenticationAttempt(array $data): void;

    /**
     * Check for suspicious login activity
     * 
     * @param string $userId User ID
     * @param array $requestData Request data
     * @return bool True if suspicious activity detected
     */
    public function checkSuspiciousActivity(string $userId, array $requestData): bool;

    /**
     * Get user login history
     * 
     * @param string $userId User ID
     * @param int $limit Number of records to retrieve
     * @return Collection
     */
    public function getLoginHistory(string $userId, int $limit = 50): Collection;

    /**
     * Rate limit authentication attempts
     * 
     * @param string $identifier User identifier (IP, email, etc.)
     * @param string $action Action being rate limited
     * @param int $maxAttempts Maximum attempts allowed
     * @param int $decayMinutes Decay period in minutes
     * @return bool True if allowed, false if rate limited
     */
    public function rateLimitAttempt(string $identifier, string $action, int $maxAttempts = 5, int $decayMinutes = 15): bool;
}