<?php

namespace Codizium\CocoCore\Middlewares;

use Illuminate\Http\Request;
use Closure;
use Codizium\CocoCore\Models\Organization;

class OrganizationMiddleware
{
    public function handle(Request $request, Closure $next)
    {
        $uri = $request->getRequestUri();
        $host = $request->getHost();
        $schemeHost = $request->getSchemeAndHttpHost();

        $exists = Organization::where('website', $host)
            ->orWhere('website', $schemeHost)
            ->orWhere('website', $uri)
            ->exists();

        if (! $exists) {
            if($request->wantsJson()){
                return response()->json([
                    'status'=> 'not found',
                    'message'=> "$schemeHost, not found or registered ",
                    'data' => []
                ], 404);
            }
            abort(404, "$schemeHost, not found or registered ");
        }

        $organization = Organization::where('website', $host)
            ->orWhere('website', $schemeHost)
            ->orWhere('website', $uri)
            ->first();


        $organization->setFeatureValue('finance', 'true');

        $request->merge(['organization' => $organization]);
        app()->instance(Organization::class, $organization);
        return $next($request);
    }
}
