<?php

namespace Codizium\CocoCore\Middlewares;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class ApiKeyAuthentication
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
        $apiKey = $request->header('X-API-Key') ?? $request->input('api_key');

        if (!$apiKey) {
            Log::warning('API Key Authentication: No API key provided', [
                'ip' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'url' => $request->fullUrl()
            ]);
            return response()->json(['error' => 'API key required'], 401);
        }

        // Validate API key - you can implement your own validation logic here
        // For example, check against a database or config
        $validKeys = config('coco.api_keys', []);

        if (!in_array($apiKey, $validKeys)) {
            Log::warning('API Key Authentication: Invalid API key', [
                'ip' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'url' => $request->fullUrl(),
                'api_key' => substr($apiKey, 0, 8) . '...' // Log partial key for debugging
            ]);
            return response()->json(['error' => 'Invalid API key'], 401);
        }

        // Optionally, you can attach the API key info to the request
        $request->merge(['api_key_validated' => true]);

        return $next($request);
    }
}