<?php

namespace Codizium\CocoCore\Middlewares;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Throwable;

class ExceptionLogging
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
        try {
            return $next($request);
        } catch (Throwable $e) {
            $this->logException($e, $request);
            throw $e; // Re-throw to let other middleware handle it
        }
    }

    /**
     * Log exception details
     */
    private function logException(Throwable $e, Request $request): void
    {
        $context = [
            'exception_class' => get_class($e),
            'message' => $e->getMessage(),
            'file' => $e->getFile(),
            'line' => $e->getLine(),
            'code' => $e->getCode(),
            'url' => $request->fullUrl(),
            'method' => $request->method(),
            'ip' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'user_id' => auth()->id(),
            'request_data' => $this->sanitizeRequestData($request),
            'headers' => $this->sanitizeHeaders($request->headers->all()),
            'session' => $request->hasSession() ? 'present' : 'none',
            'timestamp' => now()->toISOString(),
        ];

        // Add stack trace if in debug mode or if it's a critical error
        if (config('app.debug', false) || $this->isCriticalException($e)) {
            $context['trace'] = $e->getTraceAsString();
        }

        // Determine log level based on exception type
        $level = $this->determineLogLevel($e);

        Log::channel('exceptions')->$level('Exception occurred', $context);

        // If it's a critical error, also log to main log
        if ($this->isCriticalException($e)) {
            Log::critical('Critical exception: ' . $e->getMessage(), $context);
        }
    }

    /**
     * Sanitize request data for logging
     */
    private function sanitizeRequestData(Request $request): array
    {
        $data = $request->all();

        // Remove sensitive fields
        $sensitiveFields = ['password', 'password_confirmation', 'api_key', 'secret', 'token', 'credit_card'];

        foreach ($sensitiveFields as $field) {
            if (isset($data[$field])) {
                $data[$field] = '[REDACTED]';
            }
        }

        return $data;
    }

    /**
     * Sanitize headers for logging
     */
    private function sanitizeHeaders(array $headers): array
    {
        $sanitized = [];
        $sensitiveHeaders = ['authorization', 'x-api-key', 'cookie', 'set-cookie'];

        foreach ($headers as $key => $value) {
            if (in_array(strtolower($key), $sensitiveHeaders)) {
                $sanitized[$key] = '[REDACTED]';
            } else {
                $sanitized[$key] = is_array($value) ? $value : (string)$value;
            }
        }

        return $sanitized;
    }

    /**
     * Determine if exception is critical
     */
    private function isCriticalException(Throwable $e): bool
    {
        $criticalExceptions = [
            \Illuminate\Database\QueryException::class,
            \Illuminate\Database\Eloquent\ModelNotFoundException::class,
            \Illuminate\Auth\AuthenticationException::class,
            \Illuminate\Auth\Access\AuthorizationException::class,
            \Symfony\Component\HttpKernel\Exception\HttpException::class,
        ];

        foreach ($criticalExceptions as $criticalClass) {
            if ($e instanceof $criticalClass) {
                return true;
            }
        }

        return false;
    }

    /**
     * Determine log level based on exception
     */
    private function determineLogLevel(Throwable $e): string
    {
        if ($e instanceof \Illuminate\Validation\ValidationException) {
            return 'info';
        }

        if ($e instanceof \Symfony\Component\HttpKernel\Exception\NotFoundHttpException) {
            return 'info';
        }

        if ($e instanceof \Illuminate\Auth\AuthenticationException) {
            return 'warning';
        }

        if ($e instanceof \Illuminate\Auth\Access\AuthorizationException) {
            return 'warning';
        }

        // Default to error for unknown exceptions
        return 'error';
    }
}