<?php

namespace Codizium\CocoCore\Middlewares;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Auth;

class SecurityEventLogging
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
        $startTime = microtime(true);

        $response = $next($request);

        $endTime = microtime(true);
        $duration = round(($endTime - $startTime) * 1000, 2); // in milliseconds

        $user = Auth::user();
        $userId = $user ? $user->id : null;

        $logData = [
            'method' => $request->method(),
            'url' => $request->fullUrl(),
            'ip' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'user_id' => $userId,
            'status_code' => $response->getStatusCode(),
            'duration_ms' => $duration,
            'request_size' => strlen($request->getContent()),
            'response_size' => method_exists($response, 'getContent') ? strlen($response->getContent()) : 0,
        ];

        // Log security events
        if ($this->isSecurityEvent($request, $response)) {
            Log::channel('security')->warning('Security Event', $logData);
        } elseif (config('coco.log_all_requests', false)) {
            Log::channel('security')->info('Request Logged', $logData);
        }

        return $response;
    }

    /**
     * Determine if this is a security-related event
     */
    private function isSecurityEvent(Request $request, $response): bool
    {
        // Check for suspicious patterns
        $suspiciousIndicators = [
            $response->getStatusCode() >= 400, // Error responses
            str_contains(strtolower($request->userAgent() ?? ''), 'bot'),
            str_contains(strtolower($request->userAgent() ?? ''), 'crawler'),
            $request->ip() === '127.0.0.1' && $request->header('X-Forwarded-For'), // Proxy attempt
            preg_match('/(\.\.|\/etc\/|\/var\/|\/usr\/)/', $request->getPathInfo()), // Path traversal
            count($request->all()) > 100, // Too many parameters
        ];

        return in_array(true, $suspiciousIndicators);
    }
}