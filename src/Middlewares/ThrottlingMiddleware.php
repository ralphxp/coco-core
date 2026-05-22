<?php

namespace Codizium\Core\Middlewares;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Log;

class ThrottlingMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure(\Illuminate\Http\Request): (\Illuminate\Http\Response|\Illuminate\Http\RedirectResponse)  $next
     * @param  int  $maxAttempts
     * @param  int  $decayMinutes
     * @param  string  $by
     * @return \Illuminate\Http\Response|\Illuminate\Http\RedirectResponse
     */
    public function handle(Request $request, Closure $next, int $maxAttempts = 60, int $decayMinutes = 1, string $by = 'ip')
    {
        $key = $this->generateThrottleKey($request, $by);

        if (RateLimiter::tooManyAttempts($key, $maxAttempts)) {
            Log::warning('Throttling: Rate limit exceeded', [
                'key' => $key,
                'by' => $by,
                'max_attempts' => $maxAttempts,
                'decay_minutes' => $decayMinutes,
                'ip' => $request->ip(),
                'url' => $request->fullUrl(),
                'retry_after' => RateLimiter::availableIn($key)
            ]);

            return response()->json([
                'error' => 'Too many requests',
                'message' => 'Rate limit exceeded. Please try again later.',
                'retry_after' => RateLimiter::availableIn($key)
            ], 429)->header('Retry-After', RateLimiter::availableIn($key));
        }

        RateLimiter::hit($key, $decayMinutes * 60);

        $response = $next($request);

        // Add rate limit headers
        if (method_exists($response, 'header')) {
            $remaining = RateLimiter::remaining($key, $maxAttempts);
            $retryAfter = RateLimiter::availableIn($key);
            $resetAt = $retryAfter > 0 ? (time() + $retryAfter) : time();
            $response->header('X-RateLimit-Remaining', $remaining);
            $response->header('X-RateLimit-Limit', $maxAttempts);
            // `availableAt` is not a public facade method; compute a unix timestamp from `availableIn`.
            $response->header('X-RateLimit-Reset', $resetAt);
        }

        return $response;
    }

    /**
     * Generate throttle key based on criteria
     */
    private function generateThrottleKey(Request $request, string $by): string
    {
        $baseKey = 'throttle:' . $by . ':';

        switch ($by) {
            case 'ip':
                return $baseKey . $request->ip();

            case 'user':
                $user = $request->user();
                return $baseKey . ($user ? $user->id : $request->ip());

            case 'route':
                return $baseKey . ($request->route() ? $request->route()->getName() : $request->path()) . ':' . $request->ip();

            case 'endpoint':
                return $baseKey . $request->method() . ':' . $request->path() . ':' . $request->ip();

            case 'user_route':
                $user = $request->user();
                $userId = $user ? $user->id : 'guest';
                $route = $request->route() ? $request->route()->getName() : $request->path();
                return $baseKey . $userId . ':' . $route;

            default:
                return $baseKey . $request->ip();
        }
    }
}
