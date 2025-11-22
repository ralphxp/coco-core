<?php

namespace Codizium\CocoCore\Middlewares;

use Illuminate\Http\Request;
use Closure;
use Codizium\CocoCore\Models\Organization;
use Codizium\CocoCore\Services\OrganizationService;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;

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

        if((
            $schemeHost == config('app.url') || 
            $host == parse_url(config('app.url'), PHP_URL_HOST) || 
            $host == 'localhost')) {
            \Log::info('Development environment detected, skipping organization resolution.');
            // dd('dev');
            return $next($request);
        }

        \Log::info('🔵 Organization Middleware', [
            'url' => $request->url(),
            'method' => $request->method(),
            'route' => $request->route()?->getName(),
        ]);

        // Ensure we're on central DB to query organizations
        if (DB::getDefaultConnection() !== 'mysql') {
            DB::purge('mysql');
            DB::setDefaultConnection('mysql');
        }

        $organization = Organization::where('website', $host)
            ->orWhere('website', $schemeHost)
            ->orWhere('website', $uri)
            ->first();

        if (!$organization) {
            \Log::warning('Organization not found', [
                'host' => $host,
                'url' => $request->url(),
            ]);

            // For logout, just continue without organization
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

        \Log::info('Organization found', [
            'name' => $organization->name,
            'id' => $organization->id,
        ]);

        if ($organization->meta_data && isset($organization->meta_data['database_name'])) {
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

        $request->merge(['organization' => $organization]);
        app()->instance(Organization::class, $organization);
        config(['tenancy.organization' => $organization]);
        
        return $next($request);
    }
}