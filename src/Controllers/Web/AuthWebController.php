<?php

namespace Codizium\Core\Controllers\Web;

use Codizium\Core\Controllers\BaseController;
use Codizium\Core\Events\AuthActivityChanged;
use Codizium\Core\Models\Organization;
use Codizium\Core\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AuthWebController extends BaseController
{
    public function showLogin(): View
    {
        return view('codizium-core::auth.login');
    }

    public function login(Organization$org, Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
            'remember' => ['nullable', 'boolean'],
        ]);

        if (
            !Auth::attempt([
                'email' => strtolower($validated['email']),
                'password' => $validated['password'],
            ], $request->boolean('remember'))
        ) {
            return back()->withErrors([
                'email' => __('These credentials do not match our records.'),
            ])->withInput($request->only('email', 'remember'));
        }

        $request->session()->regenerate();
        $user = Auth::user();
        if ($user) {
            event(new AuthActivityChanged('login', [
                'source' => 'web',
                'guard' => 'web',
                'organization_id' => $user->organization_id,
                'user_id' => $user->id,
                'user_name' => $user->name,
                'user_email' => $user->email,
                'ip' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]));
        }

        return redirect()->intended(route('home'));
    }

    public function showRegister(): View
    {
        return view('codizium-core::auth.register');
    }

    public function register(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:' . User::class . ',email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'email' => strtolower($validated['email']),
            'password' => Hash::make($validated['password']),
        ]);

        Auth::login($user);
        $request->session()->regenerate();

        event(new AuthActivityChanged('register', [
            'source' => 'web',
            'guard' => 'web',
            'organization_id' => $user->organization_id,
            'user_id' => $user->id,
            'user_name' => $user->name,
            'user_email' => $user->email,
            'ip' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]));

        return redirect()->route('core.users');
    }

    public function showForgotPassword(): View
    {
        return view('codizium-core::auth.forgot-password');
    }

    public function sendResetLink(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
        ]);

        $status = Password::sendResetLink([
            'email' => strtolower($validated['email']),
        ]);

        if ($status === Password::RESET_LINK_SENT) {
            return back()->with('status', __($status));
        }

        return back()->withErrors([
            'email' => __($status),
        ])->withInput($request->only('email'));
    }

    public function showResetPassword(Request $request, string $token): View
    {
        return view('codizium-core::auth.reset-password', [
            'token' => $token,
            'email' => (string) $request->query('email', ''),
        ]);
    }

    public function resetPassword(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $status = Password::reset(
            [
                'email' => strtolower($validated['email']),
                'password' => $validated['password'],
                'password_confirmation' => $validated['password_confirmation'],
                'token' => $validated['token'],
            ],
            function ($user, $password): void {
                $user->forceFill([
                    'password' => Hash::make($password),
                    'remember_token' => Str::random(60),
                ])->save();

                event(new PasswordReset($user));
            }
        );

        if ($status === Password::PASSWORD_RESET) {
            return redirect()->route('core.auth.login')->with('status', __($status));
        }

        return back()->withErrors([
            'email' => [__($status)],
        ]);
    }

    public function showVerifyNotice(): View|RedirectResponse
    {
        $user = Auth::user();
        if ($user && method_exists($user, 'hasVerifiedEmail') && $user->hasVerifiedEmail()) {
            return redirect()->route('core.users');
        }

        return view('codizium-core::auth.verify-email');
    }

    public function resendVerification(Request $request): RedirectResponse
    {
        $user = $request->user();
        if (!$user) {
            return redirect()->route('core.auth.login');
        }

        if (method_exists($user, 'hasVerifiedEmail') && $user->hasVerifiedEmail()) {
            return redirect()->route('core.users');
        }

        if (method_exists($user, 'sendEmailVerificationNotification')) {
            $user->sendEmailVerificationNotification();
        }

        return back()->with('status', __('Verification link sent.'));
    }

    public function logout(Request $request): RedirectResponse
    {
        $user = Auth::user();
        if ($user) {
            event(new AuthActivityChanged('logout', [
                'source' => 'web',
                'guard' => 'web',
                'organization_id' => $user->organization_id,
                'user_id' => $user->id,
                'user_name' => $user->name,
                'user_email' => $user->email,
                'ip' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]));
        }

        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('core.auth.login');
    }

    public function createSanctumToken(Request $request): JsonResponse
    {
        $user = $request->user();
        if (!$user || !method_exists($user, 'createToken')) {
            return response()->json([
                'message' => 'Sanctum token creation is not available for this user.',
            ], 422);
        }

        $validated = $request->validate([
            'token_name' => ['required', 'string', 'max:120'],
            'abilities' => ['nullable', 'array'],
            'abilities.*' => ['string', 'max:120'],
        ]);

        $token = $user->createToken(
            $validated['token_name'],
            $validated['abilities'] ?? ['*']
        );

        return response()->json([
            'token' => $token->plainTextToken,
            'token_name' => $validated['token_name'],
            'abilities' => $validated['abilities'] ?? ['*'],
        ]);
    }

    public function revokeCurrentSanctumToken(Request $request): JsonResponse
    {
        $token = $request->user()?->currentAccessToken();
        if ($token) {
            $token->delete();
        }

        return response()->json([
            'message' => 'Current Sanctum token revoked.',
        ]);
    }
}
