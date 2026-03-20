<?php

namespace Codizium\Core\Middlewares;

use Illuminate\Http\Request;
use Closure;
use Codizium\Core\Models\Organization;
use Codizium\Core\Services\OrganizationService;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;

class OrganizationMiddleware
{
    protected OrganizationService $organizationService;

    public function __construct(OrganizationService $organizationService)
    {
        $this->organizationService = $organizationService;
    }

    public function handle(Request $request, Closure $next)
    {
        $host = $request->getHost();
        $schemeHost = $request->getSchemeAndHttpHost();
        $uri = $request->getRequestUri();

        // if (in_array($host, ['localhost', '127.0.0.1', '::1'], true)) {
        //     \Log::info('Development environment detected, skipping organization resolution.');
        //     return $next($request);
        // }



        // Ensure we're on central DB to query organizations
        if (DB::getDefaultConnection() !== 'mysql') {
            DB::purge('mysql');
            DB::setDefaultConnection('mysql');
        }

        $organization = Organization::where('website', $host)
            ->orWhere('website', $schemeHost)
            ->orWhere('website', $uri)
            ->orWhere('is_default', true)
            ->first();

        if (!$organization) {
            if ($request->routeIs('logout') || $request->is('logout')) {
                \Log::info('Allowing logout without organization');
                return $next($request);
            }

            if ($request->wantsJson()) {
                return response()->json([
                    'status' => 'not found',
                    'message' => "$schemeHost, not found or registered",
                    'data' => []
                ], 404);
            }
            abort(404, "$schemeHost, not found or registered");
        }

        if (
            $organization->database_connection &&
            $organization->meta_data &&
            isset($organization->meta_data['database_name'])
        ) {
            $databaseName = config('coco.database_prefix', 'cocoty') . $organization->meta_data['database_name'];

            try {
                // Verify database exists
                if (!$this->organizationService->verifyTenantDatabase($databaseName)) {
                    \Log::error('Tenant database not found', ['database' => $databaseName]);

                    // For logout, allow it even if DB is missing
                    if ($request->routeIs('logout') || $request->is('logout')) {
                        \Log::warning('Allowing logout with missing tenant database');
                        return $next($request);
                    }

                    abort(500, "Database '{$databaseName}' not found");
                }

                // Switch to tenant database
                $this->organizationService->switchDatabase($databaseName, 'multi_tenancy');
                // $this->organizationService->runMigrations($databaseName);

                \Log::info('✅ Switched to tenant database', [
                    'database' => $databaseName,
                    'connection' => DB::getDefaultConnection(),
                ]);
            } catch (\Exception $e) {
                \Log::error('Failed to switch database', [
                    'database' => $databaseName,
                    'error' => $e->getMessage(),
                ]);

                // For logout, allow it even if switch fails
                if ($request->routeIs('logout') || $request->is('logout')) {
                    \Log::warning('Allowing logout despite database switch failure');
                    return $next($request);
                }

                throw $e;
            }
        }

        $request->attributes->set('organization', $organization);
        Config::set('app.name', $organization->name);
        \View::share('organization', $organization);
        app()->instance(Organization::class, $organization);
        config(['tenancy.organization' => $organization]);
        // dd($organization->hasFeature('finance'));

        return $next($request);
    }
}
