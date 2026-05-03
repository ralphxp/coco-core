<?php

namespace Codizium\Core\Middlewares;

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
        $user = Auth::user();

        if (!$user) {
            if ($request->expectsJson()) {
                return response()->json(['error' => 'Unauthorized'], 401);
            }
            return redirect()->route('login');
        }

        if (method_exists($user, 'hasRole') && $user->hasRole('super-admin')) {
            return $next($request);
        }

        $roles = collect(preg_split('/[|,]/', (string) $role))
            ->map(fn ($value) => trim((string) $value))
            ->filter()
            ->values()
            ->all();

        $authorized = false;
        foreach ($roles as $candidate) {
            if (method_exists($user, 'hasRole') && $user->hasRole($candidate)) {
                $authorized = true;
                break;
            }
        }

        if (! $authorized) {
            if ($request->expectsJson()) {
                return response()->json(['error' => 'Forbidden: Insufficient permissions'], 403);
            }
            abort(403, 'Insufficient permissions.');
        }

        return $next($request);
    }
}
