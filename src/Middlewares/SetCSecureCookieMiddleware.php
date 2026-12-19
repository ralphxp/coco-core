<?php

namespace Codizium\Core\Middlewares;

use Closure;
use Codizium\Core\Services\CSecure;
use Illuminate\Http\Request;

/**
 * Issues the _csk cookie: the key the browser uses to decrypt secure responses.
 *
 * Signed-in users get HMAC(secret, userId + sessionId); visitors get HMAC(secret, 'guest:' + sessionId).
 * Either way the key belongs to one session, so the master secret never has to reach the browser.
 */
class SetCSecureCookieMiddleware
{
    public function __construct(
        protected CSecure $secure
    ) {
    }

    public function handle(Request $request, Closure $next)
    {
        $response = $next($request);

        if (! $request->hasSession()) {
            return $response;
        }

        $user = $request->user();
        $owner = $user ? (string) $user->getAuthIdentifier() : 'guest:';
        $expected = $this->secure->deriveSessionKey($owner, $request->session()->getId());

        // Reissue whenever the cookie no longer matches this session and user,
        // e.g. after signing in or out, when the session id is regenerated.
        if (hash_equals($expected, (string) $request->cookie('_csk', ''))) {
            return $response;
        }

        return $response->withCookie(
            cookie(
                '_csk',
                $expected,
                (int) config('session.lifetime', 120),
                '/',
                null,
                app()->isProduction(), // Secure flag: HTTPS only in production
                false,                 // NOT httpOnly: JS must read it to decrypt
                false,
                'Strict'
            )
        );
    }
}
