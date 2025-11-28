<?php

namespace Codizium\CocoCore\Middlewares;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

class RateLimitingIntegration
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure(\Illuminate\Http\Request): (\Illuminate\Http\Response|\Illuminate\Http\RedirectResponse)  $next
     * @param  string  $limiterName
     * @return \Illuminate\Http\Response|\Illuminate\Http\RedirectResponse
     */
    public function handle(Request $request, Closure $next, string $limiterName = 'api')
    {
        $key = $this->resolveRequestSignature($request);

        $limiter = RateLimiter::limiter($limiterName);

        if ($limiter) {
            $limiter($request);
        } else {
            // Fallback to default rate limiting
            $maxAttempts = config('coco.rate_limit_attempts', 60);
            $decayMinutes = config('coco.rate_limit_decay', 1);

            if (RateLimiter::tooManyAttempts($key, $maxAttempts)) {
                Log::warning('Rate limit exceeded', [
                    'key' => $key,
                    'ip' => $request->ip(),
                    'url' => $request->fullUrl(),
                    'user_agent' => $request->userAgent(),
                    'retry_after' => RateLimiter::availableIn($key)
                ]);

                return response()->json([
                    'error' => 'Too many requests',
                    'message' => 'Rate limit exceeded. Please try again later.',
                    'retry_after' => RateLimiter::availableIn($key)
                ], 429)->header('Retry-After', RateLimiter::availableIn($key));
            }

            RateLimiter::hit($key, $decayMinutes * 60);
        }

        $response = $next($request);

        // Add rate limit headers to response
        if (method_exists($response, 'header')) {
            $remaining = RateLimiter::remaining($key, $maxAttempts ?? 60);
            $response->header('X-RateLimit-Remaining', $remaining);
            $response->header('X-RateLimit-Limit', $maxAttempts ?? 60);
        }

        return $response;
    }

    /**
     * Resolve request signature for rate limiting
     */
    protected function resolveRequestSignature(Request $request): string
    {
        $user = $request->user();

        if ($user) {
            return sha1($user->getAuthIdentifier());
        }

        // Use IP + route for anonymous users
        return sha1($request->ip() . '|' . $request->route()?->getName() ?? $request->path());
    }
}