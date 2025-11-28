<?php

namespace Codizium\CocoCore\Middlewares;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class CorsMiddleware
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
        $origin = $request->header('Origin');

        // Check if origin is allowed
        if ($origin && !$this->isOriginAllowed($origin)) {
            Log::warning('CORS: Origin not allowed', [
                'origin' => $origin,
                'ip' => $request->ip(),
                'url' => $request->fullUrl()
            ]);

            return response()->json(['error' => 'CORS policy violation'], 403);
        }

        $response = $next($request);

        // Add CORS headers
        if (method_exists($response, 'header')) {
            $allowedOrigins = config('coco.cors.allowed_origins', ['*']);
            $allowedMethods = config('coco.cors.allowed_methods', 'GET, POST, PUT, DELETE, OPTIONS');
            $allowedHeaders = config('coco.cors.allowed_headers', 'Content-Type, Authorization, X-API-Key');
            $maxAge = config('coco.cors.max_age', 86400); // 24 hours

            if (in_array('*', $allowedOrigins)) {
                $response->header('Access-Control-Allow-Origin', '*');
            } elseif ($origin && in_array($origin, $allowedOrigins)) {
                $response->header('Access-Control-Allow-Origin', $origin);
                $response->header('Vary', 'Origin');
            }

            $response->header('Access-Control-Allow-Methods', $allowedMethods);
            $response->header('Access-Control-Allow-Headers', $allowedHeaders);
            $response->header('Access-Control-Max-Age', $maxAge);

            // Allow credentials if specific origins are set
            if (!in_array('*', $allowedOrigins)) {
                $response->header('Access-Control-Allow-Credentials', 'true');
            }
        }

        return $response;
    }

    /**
     * Check if origin is in whitelist
     */
    private function isOriginAllowed(string $origin): bool
    {
        $allowedOrigins = config('coco.cors.allowed_origins', ['*']);

        // Allow all origins
        if (in_array('*', $allowedOrigins)) {
            return true;
        }

        // Check exact match
        if (in_array($origin, $allowedOrigins)) {
            return true;
        }

        // Check wildcard patterns
        foreach ($allowedOrigins as $allowed) {
            if (str_contains($allowed, '*')) {
                $pattern = str_replace('*', '.*', preg_quote($allowed, '/'));
                if (preg_match('/^' . $pattern . '$/', $origin)) {
                    return true;
                }
            }
        }

        return false;
    }
}