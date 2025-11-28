<?php

namespace Codizium\CocoCore\Middlewares;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class XssProtection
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
        // Check for potential XSS patterns in input
        $suspiciousPatterns = [
            '/<script[^>]*>.*?<\/script>/is',
            '/javascript:/i',
            '/vbscript:/i',
            '/onload\s*=/i',
            '/onerror\s*=/i',
            '/onclick\s*=/i',
            '/onmouseover\s*=/i',
        ];

        $input = $request->all();
        $sanitizedInput = $this->sanitizeXss($input);

        // Check for suspicious content
        $isSuspicious = $this->checkForXssPatterns($input, $suspiciousPatterns);

        if ($isSuspicious) {
            Log::warning('XSS Protection: Suspicious input detected', [
                'ip' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'url' => $request->fullUrl(),
                'input_keys' => array_keys($input)
            ]);

            // You can choose to block or sanitize
            // For now, we'll sanitize and continue
        }

        // Merge sanitized input
        $request->merge($sanitizedInput);

        // Add XSS protection headers to response
        $response = $next($request);

        if (method_exists($response, 'header')) {
            $response->header('X-XSS-Protection', '1; mode=block');
            $response->header('X-Content-Type-Options', 'nosniff');
        }

        return $response;
    }

    /**
     * Sanitize input for XSS
     */
    private function sanitizeXss(array $input): array
    {
        $sanitized = [];

        foreach ($input as $key => $value) {
            if (is_string($value)) {
                // Remove script tags and other dangerous elements
                $sanitized[$key] = strip_tags($value, '<p><br><strong><em><u><a><ul><ol><li>');
                // Additional sanitization can be added here
            } elseif (is_array($value)) {
                $sanitized[$key] = $this->sanitizeXss($value);
            } else {
                $sanitized[$key] = $value;
            }
        }

        return $sanitized;
    }

    /**
     * Check for XSS patterns
     */
    private function checkForXssPatterns(array $input, array $patterns): bool
    {
        foreach ($input as $value) {
            if (is_string($value)) {
                foreach ($patterns as $pattern) {
                    if (preg_match($pattern, $value)) {
                        return true;
                    }
                }
            } elseif (is_array($value)) {
                if ($this->checkForXssPatterns($value, $patterns)) {
                    return true;
                }
            }
        }

        return false;
    }
}