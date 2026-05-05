<?php

namespace Codizium\Core\Middlewares;

use Closure;
use Codizium\Core\Models\Organization;
use Codizium\Core\Services\OrganizationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\View;

class OrganizationMiddleware
{
    public function __construct(
        protected OrganizationService $organizationService
    ) {
    }

    public function handle(Request $request, Closure $next)
    {
        $this->ensureCentralDatabaseConnection();

        // dd(user()->assignRole('admin'));

        $organization = $this->resolveOrganization($request);

        if (!$organization) {
            return $this->handleMissingOrganization($request, $next);
        }

        if ($this->hasTenantDatabase($organization)) {
            $this->switchToTenantDatabase($organization, $request);
        }

        $this->bindOrganizationToRequest($request, $organization);

        return $next($request);
    }


    /**
     * Always start from the central DB before resolving the organization.
     * This guards against residual tenant connections on the same process.
     */
    protected function ensureCentralDatabaseConnection(): void
    {
        $central = 'mysql';

        if (DB::getDefaultConnection() !== $central) {
            DB::purge($central);
            DB::setDefaultConnection($central);
        }
    }

    /**
     * Resolve organization using the following priority:
     *  1. Session (user explicitly switched/selected an org in the UI)
     *  2. Authenticated user's default organization
     *  3. Host/domain match against stored websites
     *  4. System default organization
     *
     * The session is intentionally authoritative here because the UI
     * allows users to switch between organizations. Cache invalidation
     * is handled at the model/service level whenever org data changes.
     */
    protected function resolveOrganization(Request $request): ?Organization
    {
        $host = $request->getHost();
        $schemeHost = $request->getSchemeAndHttpHost();
        $user = $request->user();

        // 1. UI-selected org stored in session — only trust if it matches current user or host
        $sessionOrg = Session::get('organization');
        if ($sessionOrg instanceof Organization) {
            $matchesUser = $user && $user->organization_id === $sessionOrg->id;
            $matchesHost = in_array($host, [$sessionOrg->website, $schemeHost], true)
                || str_contains((string) $sessionOrg->website, $host);

            if ($matchesUser || $matchesHost) {
                return $sessionOrg;
            }

            // Stale session — clear it to prevent cross-tenant leakage
            Session::forget('organization');
        }

        // 2. Authenticated user's linked organization
        if ($user && $user->organization instanceof Organization) {
            return $user->organization;
        }

        // 3. Match by host or scheme+host (never by $uri — too broad)
        $organization = Organization::query()
            ->where('website', $host)
            ->orWhere('website', $schemeHost)
            ->first();

        if ($organization) {
            return $organization;
        }

        // 4. Fall back to the system-wide default org — only for unauthenticated/landing requests
        if (!$user) {
            return Organization::where('is_default', true)->first();
        }

        return null;
    }

    /**
     * Determine whether the organization has a dedicated tenant database.
     */
    protected function hasTenantDatabase(Organization $organization): bool
    {
        return $organization->database_connection
            && is_array($organization->meta_data)
            && !empty($organization->meta_data['database_name']);
    }

    /**
     * Switch the active DB connection to the tenant's database.
     * Logout requests are always allowed through, even when the switch fails.
     */
    protected function switchToTenantDatabase(Organization $organization, Request $request): void
    {
        $prefix = config('coco.database_prefix', 'cocoty');
        $databaseName = $prefix . $organization->meta_data['database_name'];
        $connection = config('coco.tenant_connection', 'multi_tenancy');
        $isLogout = $request->routeIs('logout') || $request->is('logout');

        try {
            if (!$this->organizationService->verifyTenantDatabase($databaseName)) {
                Log::error('Tenant database not found', [
                    'organization' => $organization->id,
                    'database' => $databaseName,
                ]);

                if ($isLogout) {
                    Log::warning('Allowing logout with missing tenant database', [
                        'organization' => $organization->id,
                    ]);
                    return;
                }

                abort(500, "Tenant database '{$databaseName}' not found.");
            }

            $this->organizationService->switchDatabase($databaseName, $connection);

            Log::info('Switched to tenant database', [
                'organization' => $organization->id,
                'database' => $databaseName,
                'connection' => DB::getDefaultConnection(),
            ]);
        } catch (\Throwable $e) {
            Log::error('Failed to switch to tenant database', [
                'organization' => $organization->id,
                'database' => $databaseName,
                'error' => $e->getMessage(),
            ]);

            if ($isLogout) {
                Log::warning('Allowing logout despite database switch failure', [
                    'organization' => $organization->id,
                ]);
                return;
            }

            throw $e;
        }
    }

    /**
     * Bind the resolved organization everywhere it is needed in the app.
     */
    protected function bindOrganizationToRequest(Request $request, Organization $organization): void
    {
        $request->attributes->set('organization', $organization);

        Config::set('app.name', $organization->name);
        Config::set('tenancy.organization', $organization);

        View::share('organization', $organization);

        app()->instance(Organization::class, $organization);
    }

    /**
     * Handle requests that could not be matched to any organization.
     */
    protected function handleMissingOrganization(Request $request, $next): mixed
    {
        // Always allow logout to proceed — the session will be cleared anyway.
        if ($request->routeIs('logout') || $request->is('logout')) {
            Log::info('Allowing logout request with no resolved organization.');
            return redirect('/'); // or return $next($request) if preferred
        }
        $mainHost = parse_url(config('app.url'), PHP_URL_HOST);
        $currentHost = $request->getHost();

        // Allow all requests on the main SaaS domain to proceed without an organization
        if ($currentHost === $mainHost) {
            return $next($request);
        }

        $schemeHost = $request->getSchemeAndHttpHost();

        Log::warning('No organization resolved for request', [
            'host' => $schemeHost,
            'uri' => $request->getRequestUri(),
        ]);

        if ($request->expectsJson()) {
            return response()->json([
                'status' => 'not_found',
                'message' => "Host '{$schemeHost}' is not registered to any organization.",
                'data' => [],
            ], 404);
        }

        abort(404, "Host '{$schemeHost}' is not registered to any organization.");
    }
}