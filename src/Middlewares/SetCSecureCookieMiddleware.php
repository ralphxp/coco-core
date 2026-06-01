<?php

namespace Codizium\Core\Middlewares;

use Closure;
use Codizium\Core\Services\CSecure;
use Illuminate\Http\Request;

class SetCSecureCookieMiddleware
{
    public function __construct(
        protected CSecure $secure
    ) {
    }

    public function handle(Request $request, Closure $next)
    {
        $response = $next($request);

        $user = $request->user();

        if (! $user) {
            return $response;
        }

        // Cookie already present and valid — skip reissue to avoid overhead.
        if ($request->cookie('_csk')) {
            return $response;
        }

        $userId = (string) $user->getAuthIdentifier();
        $sessionKey = $this->secure->deriveSessionKey($userId, session()->getId());

        return $response->withCookie(
            cookie(
                '_csk',
                $sessionKey,
                (int) config('session.lifetime', 120),
                '/',
                null,
                app()->isProduction(), // Secure flag — HTTPS only in production
                false,                 // NOT httpOnly — JS must read it to decrypt
                false,
                'Strict'
            )
        );
    }
}
