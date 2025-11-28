<?php

namespace Codizium\CocoCore\Middlewares;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Auth;

class RequestResponseLogging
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

        // Log incoming request
        $this->logRequest($request);

        $response = $next($request);

        $endTime = microtime(true);
        $duration = round(($endTime - $startTime) * 1000, 2);

        // Log response
        $this->logResponse($request, $response, $duration);

        return $response;
    }

    /**
     * Log incoming request
     */
    private function logRequest(Request $request): void
    {
        $user = Auth::user();

        $logData = [
            'method' => $request->method(),
            'url' => $request->fullUrl(),
            'ip' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'user_id' => $user ? $user->id : null,
            'headers' => $this->sanitizeHeaders($request->headers->all()),
            'query_params' => $request->query(),
            'body_size' => strlen($request->getContent()),
        ];

        Log::channel('requests')->info('Incoming Request', $logData);
    }

    /**
     * Log response
     */
    private function logResponse(Request $request, $response, float $duration): void
    {
        $logData = [
            'method' => $request->method(),
            'url' => $request->fullUrl(),
            'status_code' => $response->getStatusCode(),
            'duration_ms' => $duration,
            'response_size' => method_exists($response, 'getContent') ? strlen($response->getContent()) : 0,
            'headers' => method_exists($response, 'headers') ? $this->sanitizeHeaders($response->headers->all()) : [],
        ];

        $level = $response->getStatusCode() >= 400 ? 'warning' : 'info';
        Log::channel('requests')->$level('Response', $logData);
    }

    /**
     * Sanitize headers for logging (remove sensitive ones)
     */
    private function sanitizeHeaders(array $headers): array
    {
        $sensitiveHeaders = ['authorization', 'x-api-key', 'cookie', 'set-cookie'];

        $sanitized = [];
        foreach ($headers as $key => $value) {
            if (in_array(strtolower($key), $sensitiveHeaders)) {
                $sanitized[$key] = '[REDACTED]';
            } else {
                $sanitized[$key] = is_array($value) ? $value : (string)$value;
            }
        }

        return $sanitized;
    }
}