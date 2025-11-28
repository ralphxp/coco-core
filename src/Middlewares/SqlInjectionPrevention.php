<?php

namespace Codizium\CocoCore\Middlewares;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class SqlInjectionPrevention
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
        // Common SQL injection patterns
        $suspiciousPatterns = [
            '/(\bUNION\b|\bSELECT\b|\bINSERT\b|\bUPDATE\b|\bDELETE\b|\bDROP\b|\bCREATE\b|\bALTER\b)/i',
            '/(--|#|\/\*|\*\/)/', // Comments
            '/(\bor\b\s+\d+\s*=\s*\d+|\band\b\s+\d+\s*=\s*\d+)/i', // Tautologies
            '/(\bEXEC\b|\bEXECUTE\b|\bXP_CMDSHELL\b)/i', // System commands
            '/(\bSCRIPT\b|\bJAVA\b|\bVB\b)/i', // Script injections
            '/(\bWAITFOR\b|\bDELAY\b)/i', // Time-based attacks
        ];

        $input = $request->all();
        $isSuspicious = $this->checkForSqlInjection($input, $suspiciousPatterns);

        if ($isSuspicious) {
            Log::warning('SQL Injection Prevention: Suspicious input detected', [
                'ip' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'url' => $request->fullUrl(),
                'input_keys' => array_keys($input)
            ]);

            return response()->json([
                'error' => 'Invalid input detected',
                'message' => 'Your request contains potentially harmful content'
            ], 400);
        }

        return $next($request);
    }

    /**
     * Check for SQL injection patterns
     */
    private function checkForSqlInjection(array $input, array $patterns): bool
    {
        foreach ($input as $value) {
            if (is_string($value)) {
                foreach ($patterns as $pattern) {
                    if (preg_match($pattern, $value)) {
                        // Additional check: if it contains SQL keywords and special chars
                        if (preg_match('/[;\'\"\\(\\)]/', $value) && preg_match('/\b(SELECT|INSERT|UPDATE|DELETE|DROP|CREATE|ALTER|UNION)\b/i', $value)) {
                            return true;
                        }
                    }
                }
            } elseif (is_array($value)) {
                if ($this->checkForSqlInjection($value, $patterns)) {
                    return true;
                }
            }
        }

        return false;
    }
}