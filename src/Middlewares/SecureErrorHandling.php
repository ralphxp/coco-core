<?php

namespace Codizium\CocoCore\Middlewares;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Throwable;

class SecureErrorHandling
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
            $response = $next($request);
            return $response;
        } catch (Throwable $e) {
            return $this->handleException($e, $request);
        }
    }

    /**
     * Handle exceptions securely
     */
    private function handleException(Throwable $e, Request $request)
    {
        // Log the full error details
        Log::error('Application Error', [
            'message' => $e->getMessage(),
            'file' => $e->getFile(),
            'line' => $e->getLine(),
            'trace' => $e->getTraceAsString(),
            'url' => $request->fullUrl(),
            'method' => $request->method(),
            'ip' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'user_id' => auth()->id(),
        ]);

        // Determine if this is a sensitive error
        $isSensitive = $this->isSensitiveError($e);

        if ($isSensitive) {
            // Return generic error message
            $errorMessage = config('app.debug', false)
                ? 'An error occurred: ' . $e->getMessage()
                : 'An internal server error occurred. Please try again later.';

            $statusCode = $this->getAppropriateStatusCode($e);
        } else {
            // For non-sensitive errors, we can be more specific
            $errorMessage = $e->getMessage();
            $statusCode = $this->getAppropriateStatusCode($e);
        }

        // Add security headers even on error
        $response = response()->json([
            'error' => true,
            'message' => $errorMessage,
            'timestamp' => now()->toISOString(),
        ], $statusCode);

        // Add security headers
        $response->header('X-Content-Type-Options', 'nosniff');
        $response->header('X-Frame-Options', 'DENY');
        $response->header('X-XSS-Protection', '1; mode=block');

        return $response;
    }

    /**
     * Check if error contains sensitive information
     */
    private function isSensitiveError(Throwable $e): bool
    {
        $message = strtolower($e->getMessage());
        $sensitivePatterns = [
            'sql',
            'database',
            'pdo',
            'mysql',
            'postgresql',
            'password',
            'token',
            'key',
            'secret',
            'config',
            'env',
        ];

        foreach ($sensitivePatterns as $pattern) {
            if (str_contains($message, $pattern)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Get appropriate HTTP status code for the error
     */
    private function getAppropriateStatusCode(Throwable $e): int
    {
        // You can customize this based on exception types
        if ($e instanceof \Illuminate\Database\QueryException) {
            return 500;
        }

        if ($e instanceof \Illuminate\Auth\AuthenticationException) {
            return 401;
        }

        if ($e instanceof \Illuminate\Auth\Access\AuthorizationException) {
            return 403;
        }

        if ($e instanceof \Illuminate\Validation\ValidationException) {
            return 422;
        }

        if ($e instanceof \Symfony\Component\HttpKernel\Exception\NotFoundHttpException) {
            return 404;
        }

        // Default to 500 for unknown errors
        return 500;
    }
}