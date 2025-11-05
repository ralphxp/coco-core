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
            abort(404, "$schemeHost, not found ");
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
