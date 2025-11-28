<?php

namespace Codizium\CocoCore\Middlewares;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

class EnhancedRequestValidation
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
        // Basic input sanitization
        $input = $this->sanitizeInput($request->all());

        // Validate common security concerns
        $validator = Validator::make($input, [
            // Add your validation rules here
            // For example:
            // 'email' => 'sometimes|email',
            // 'name' => 'sometimes|string|max:255',
        ]);

        if ($validator->fails()) {
            Log::warning('Enhanced Request Validation: Validation failed', [
                'errors' => $validator->errors(),
                'ip' => $request->ip(),
                'url' => $request->fullUrl()
            ]);
            return response()->json([
                'error' => 'Invalid input data',
                'details' => $validator->errors()
            ], 422);
        }

        // Replace request input with sanitized data
        $request->merge($input);

        return $next($request);
    }

    /**
     * Sanitize input data
     */
    private function sanitizeInput(array $input): array
    {
        $sanitized = [];

        foreach ($input as $key => $value) {
            if (is_string($value)) {
                // Basic XSS prevention - remove script tags
                $sanitized[$key] = strip_tags($value);
                // You can add more sanitization here
            } elseif (is_array($value)) {
                $sanitized[$key] = $this->sanitizeInput($value);
            } else {
                $sanitized[$key] = $value;
            }
        }

        return $sanitized;
    }
}