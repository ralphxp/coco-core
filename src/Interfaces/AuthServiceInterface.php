<?php

namespace Codizium\Core\Interfaces;

use Illuminate\Http\Request;

interface AuthServiceInterface
{
    public function login(array $credentials, Request $request): array;

    public function logout(Request $request): array;

    public function refresh(Request $request): array;

    public function sendPasswordResetPin(Request $request, string $email): array;

    public function verifyPasswordResetPin(string $email, string $pin): array;

    public function resetPassword(string $email, string $password, ?string $resetToken = null): array;

    public function setupMFA(Request $request): array;

    public function verifyMFASetup(Request $request): array;

    public function disableMFA(Request $request): array;

    public function getMFAStatus(Request $request): array;

    public function getSessions(Request $request): array;

    public function terminateSession(Request $request, string $sessionId): array;

    public function terminateOtherSessions(Request $request): array;

    public function getSecurityActivity(Request $request): array;

    public function getLockoutStatus(Request $request): array;
}
