<?php

namespace Codizium\Core\Middlewares;

use Closure;
use Codizium\Core\Models\Organization;
use Codizium\Core\Support\FeatureRegistry;
use Illuminate\Http\Request;

class EnsureFeatureEnabled
{
    public function handle(Request $request, Closure $next, string $feature)
    {
        $featureKey = FeatureRegistry::normalizeKey($feature);
        if ($featureKey === '') {
            return $next($request);
        }

        $user = $request->user();
        if ($user && method_exists($user, 'hasRole') && $user->hasRole('super-admin')) {
            return $next($request);
        }

        $organization = $this->resolveOrganization($request);
        if (
            !$organization
            || !method_exists($organization, 'hasFeature')
            || !$organization->hasFeature($featureKey)
        ) {
            $message = "Feature '{$featureKey}' is not enabled for this organization.";

            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'status' => 'error',
                    'message' => $message,
                ], 403);
            }

            abort(403, $message);
        }

        return $next($request);
    }

    private function resolveOrganization(Request $request): ?Organization
    {
        $organization = $request->attributes->get('organization');
        if ($organization instanceof Organization) {
            return $organization;
        }

        if (function_exists('organization')) {
            $resolved = organization();
            if ($resolved instanceof Organization) {
                return $resolved;
            }
        }

        $organizationId = $request->user()?->organization_id ?? $request->user()?->member?->organization_id;
        if ($organizationId) {
            return Organization::query()->find($organizationId);
        }

        return null;
    }
}
