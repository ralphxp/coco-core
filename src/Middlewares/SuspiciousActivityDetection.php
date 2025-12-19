<?php

namespace Codizium\CocoCore\Middlewares;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Auth;

class SuspiciousActivityDetection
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
        $ip = $request->ip();
        $user = Auth::user();
        $userId = $user ? $user->id : null;

        // Check for suspicious patterns
        $suspiciousPatterns = [
            'multiple_failed_logins' => $this->checkMultipleFailedLogins($ip, $userId),
            'rapid_requests' => $this->checkRapidRequests($ip),
            'unusual_user_agent' => $this->checkUnusualUserAgent($request->userAgent()),
            'suspicious_ip' => $this->checkSuspiciousIP($ip),
            'honeypot_triggered' => $this->checkHoneypotFields($request),
        ];

        $isSuspicious = in_array(true, $suspiciousPatterns);

        if ($isSuspicious) {
            Log::channel('security')->alert('Suspicious Activity Detected', [
                'ip' => $ip,
                'user_id' => $userId,
                'url' => $request->fullUrl(),
                'user_agent' => $request->userAgent(),
                'patterns' => array_keys(array_filter($suspiciousPatterns)),
            ]);

            // You can implement blocking logic here
            // For now, we'll just log and continue
        }

        $response = $next($request);

        // Track successful/failed responses
        $this->trackResponse($ip, $userId, $response->getStatusCode());

        return $response;
    }

    /**
     * Check for multiple failed login attempts
     */
    private function checkMultipleFailedLogins(string $ip, ?string $userId): bool
    {
        $key = "failed_logins:{$ip}:{$userId}";
        $attempts = Cache::get($key, 0);

        if ($attempts >= config('coco.max_failed_logins', 5)) {
            return true;
        }

        return false;
    }

    /**
     * Check for rapid requests (potential DoS)
     */
    private function checkRapidRequests(string $ip): bool
    {
        $key = "requests:{$ip}";
        $requests = Cache::get($key, 0);

        if ($requests >= config('coco.max_requests_per_minute', 60)) {
            return true;
        }

        return false;
    }

    /**
     * Check for unusual user agent
     */
    private function checkUnusualUserAgent(?string $userAgent): bool
    {
        if (!$userAgent) {
            return true;
        }

        $suspiciousAgents = [
            'bot', 'crawler', 'spider', 'scanner', 'hack', 'exploit'
        ];

        foreach ($suspiciousAgents as $agent) {
            if (str_contains(strtolower($userAgent), $agent)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Check if IP is in suspicious list
     */
    private function checkSuspiciousIP(string $ip): bool
    {
        $suspiciousIPs = config('coco.suspicious_ips', []);
        return in_array($ip, $suspiciousIPs);
    }

    /**
     * Check for honeypot fields (hidden fields that shouldn't be filled)
     */
    private function checkHoneypotFields(Request $request): bool
    {
        $honeypotFields = config('coco.honeypot_fields', ['website_url', 'phone_number_hidden']);

        foreach ($honeypotFields as $field) {
            if ($request->has($field) && !empty($request->input($field))) {
                return true;
            }
        }

        return false;
    }

    /**
     * Track response for future analysis
     */
    private function trackResponse(string $ip, ?string $userId, int $statusCode): void
    {
        // Track failed logins
        if ($statusCode === 401) {
            $key = "failed_logins:{$ip}:{$userId}";
            Cache::increment($key, 1, 3600); // 1 hour
        }

        // Track requests per minute
        $key = "requests:{$ip}";
        Cache::increment($key, 1, 60); // 1 minute
    }
}