<?php

namespace Codizium\CocoCore\Middlewares;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class RoleBasedAccessControl
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure(\Illuminate\Http\Request): (\Illuminate\Http\Response|\Illuminate\Http\RedirectResponse)  $next
     * @param  string  $role
     * @return \Illuminate\Http\Response|\Illuminate\Http\RedirectResponse
     */
    public function handle(Request $request, Closure $next, $role = 'admin')
    {
        // $user = Auth::user();

        // if (!$user) {
        //     return response()->json(['error' => 'Unauthorized'], 401);
        // }

        // if (!$user->hasRole($role)) {
        //     return response()->json(['error' => 'Forbidden: Insufficient permissions'], 403);
        // }

        return $next($request);
    }
}