<?php

namespace Codizium\CocoCore\Middlewares;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class HttpsEnforcement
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
        // Check if HTTPS is enforced
        $enforceHttps = config('coco.enforce_https', true);

        if ($enforceHttps && !$request->secure()) {
            Log::warning('HTTPS Enforcement: Insecure request redirected', [
                'ip' => $request->ip(),
                'url' => $request->fullUrl(),
                'user_agent' => $request->userAgent()
            ]);

            // Redirect to HTTPS
            $url = 'https://' . $request->getHost() . $request->getRequestUri();
            return redirect($url, 301);
        }

        $response = $next($request);

        // Add HSTS header if HTTPS
        if ($request->secure() && method_exists($response, 'header')) {
            $hstsMaxAge = config('coco.hsts_max_age', 31536000); // 1 year
            $response->header('Strict-Transport-Security', 'max-age=' . $hstsMaxAge . '; includeSubDomains; preload');
        }

        return $response;
    }
}