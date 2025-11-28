<?php

namespace Codizium\CocoCore\Middlewares;

use Closure;
use Illuminate\Http\Request;

class SecureHeaders
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure(\Illuminate\Http\Request): (\Illuminate\Http\Response|\Illuminate\Http\RedirectResponse)  $next
     * @return \Illuminate\Http\Response|\Illuminate\Http\RedirectResponse
     */
    public function handle(Request $request, Closure $next)
    {
        $response = $next($request);

        if (!method_exists($response, 'header')) {
            return $response;
        }

        // Content Security Policy
        $csp = config('coco.csp', "default-src 'self'; script-src 'self' 'unsafe-inline'; style-src 'self' 'unsafe-inline'; img-src 'self' data: https:; font-src 'self' data:; connect-src 'self'");
        $response->header('Content-Security-Policy', $csp);

        // X-Frame-Options
        $response->header('X-Frame-Options', 'SAMEORIGIN');

        // X-Content-Type-Options
        $response->header('X-Content-Type-Options', 'nosniff');

        // Referrer-Policy
        $response->header('Referrer-Policy', 'strict-origin-when-cross-origin');

        // Permissions-Policy
        $permissions = config('coco.permissions_policy', 'geolocation=(), microphone=(), camera=()');
        $response->header('Permissions-Policy', $permissions);

        // X-XSS-Protection (for older browsers)
        $response->header('X-XSS-Protection', '1; mode=block');

        // Cross-Origin-Embedder-Policy
        $response->header('Cross-Origin-Embedder-Policy', 'require-corp');

        // Cross-Origin-Opener-Policy
        $response->header('Cross-Origin-Opener-Policy', 'same-origin');

        // Cross-Origin-Resource-Policy
        $response->header('Cross-Origin-Resource-Policy', 'same-origin');

        return $response;
    }
}