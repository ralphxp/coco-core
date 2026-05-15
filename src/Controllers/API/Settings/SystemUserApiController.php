<?php

namespace Codizium\Core\Controllers\API\Settings;

use Codizium\Core\Controllers\BaseController;
use Codizium\Core\Models\Role;
use Codizium\Core\Models\Permission;
use Codizium\Core\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Spatie\Permission\PermissionRegistrar;

class SystemUserApiController extends BaseController
{
    public function index(Request $request)
    {
        $organizationId = auth()->user()->organization_id;

        $query = User::withoutGlobalScope(\Codizium\Core\Scopes\OrganizationScope::class)
            ->with(['roles', 'permissions']);

        if ($organizationId) {
            $query->where('users.organization_id', $organizationId);
        }

        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function($q) use ($search) {
                $q->where('users.name', 'like', "%{$search}%")
                  ->orWhere('users.email', 'like', "%{$search}%");
            });
        }

        if ($request->filled('role')) {
            $selectedRole = $request->input('role');
            $query->whereExists(function ($sub) use ($selectedRole, $organizationId) {
                $sub->selectRaw('1')
                    ->from('model_has_roles')
                    ->join('roles', 'roles.id', '=', 'model_has_roles.role_id')
                    ->whereColumn('model_has_roles.model_id', 'users.id')
                    ->whereIn('model_has_roles.model_type', [
                        User::class,
                        \App\Models\User::class,
                        'user',
                    ])
                    ->where('roles.name', $selectedRole)
                    ->where('roles.guard_name', config('auth.defaults.guard', 'web'))
                    ->where(function ($q) use ($organizationId) {
                        $q->whereNull('roles.organization_id');
                        if ($organizationId) {
                            $q->orWhere('roles.organization_id', $organizationId);
                        }
                    });
            });
        }

        // Sorting
        $sortField = $request->input('sort_by', 'created_at');
        $sortOrder = $request->input('sort_order', 'desc');

        if ($sortField === 'role') {
            $query->orderBy(
                Role::select('name')
                    ->join('model_has_roles', 'roles.id', '=', 'model_has_roles.role_id')
                    ->whereColumn('model_has_roles.model_id', 'users.id')
                    ->whereIn('model_has_roles.model_type', [
                        User::class,
                        \App\Models\User::class,
                        'user',
                    ])
                    ->where('roles.guard_name', config('auth.defaults.guard', 'web'))
                    ->where(function ($q) use ($organizationId) {
                        $q->whereNull('roles.organization_id');
                        if ($organizationId) {
                            $q->orWhere('roles.organization_id', $organizationId);
                        }
                    })
                    ->orderBy('name', 'asc')
                    ->limit(1),
                $sortOrder
            );
        } else {
            $query->orderBy("users.{$sortField}", $sortOrder);
        }

        $users = $query->paginate(25);

        $userIds = collect($users->items())
            ->pluck('id')
            ->filter()
            ->values()
            ->all();

        if (!empty($userIds)) {
            $rolesByUser = Role::withoutGlobalScope(\Codizium\Core\Scopes\OrganizationScope::class)
                ->select([
                    'model_has_roles.model_id as model_id',
                    'roles.id',
                    'roles.name',
                ])
                ->join('model_has_roles', 'model_has_roles.role_id', '=', 'roles.id')
                ->whereIn('model_has_roles.model_id', $userIds)
                ->whereIn('model_has_roles.model_type', [
                    User::class,
                    \App\Models\User::class,
                    'user',
                ])
                ->when($organizationId, function ($query) use ($organizationId) {
                    $query->where(function ($q) use ($organizationId) {
                        $q->whereNull('roles.organization_id')
                          ->orWhere('roles.organization_id', $organizationId);
                    });
                })
                ->where('roles.guard_name', config('auth.defaults.guard', 'web'))
                ->get()
                ->groupBy('model_id');

            $permissionsByUser = Permission::withoutGlobalScope(\Codizium\Core\Scopes\OrganizationScope::class)
                ->select([
                    'model_has_permissions.model_id as model_id',
                    'permissions.id',
                    'permissions.name',
                ])
                ->join('model_has_permissions', 'model_has_permissions.permission_id', '=', 'permissions.id')
                ->whereIn('model_has_permissions.model_id', $userIds)
                ->whereIn('model_has_permissions.model_type', [
                    User::class,
                    \App\Models\User::class,
                    'user',
                ])
                ->when($organizationId, function ($query) use ($organizationId) {
                    $query->where(function ($q) use ($organizationId) {
                        $q->whereNull('permissions.organization_id')
                          ->orWhere('permissions.organization_id', $organizationId);
                    });
                })
                ->where('permissions.guard_name', config('auth.defaults.guard', 'web'))
                ->get()
                ->groupBy('model_id');

            $users->setCollection(
                $users->getCollection()->map(function ($user) use ($rolesByUser, $permissionsByUser) {
                    $payload = $user->toArray();
                    $payload['roles'] = collect($rolesByUser->get($user->id, []))
                        ->map(fn ($row) => ['id' => $row->id, 'name' => $row->name])
                        ->values()
                        ->all();
                    $payload['permissions'] = collect($permissionsByUser->get($user->id, []))
                        ->map(fn ($row) => ['id' => $row->id, 'name' => $row->name])
                        ->values()
                        ->all();
                    return $payload;
                })
            );
        }

        $rolesQuery = Role::withoutGlobalScope(\Codizium\Core\Scopes\OrganizationScope::class)->orderBy('name');
        if ($organizationId) {
            $rolesQuery->where(function ($q) use ($organizationId) {
                $q->where('organization_id', $organizationId)
                  ->orWhereNull('organization_id');
            });
        } else {
            $rolesQuery->whereNull('organization_id');
        }

        if ($request->filled('role_search')) {
            $rolesQuery->where('name', 'like', "%{$request->role_search}%");
        }
        $roles = $rolesQuery->get(['id', 'name']);

        $permissionsQuery = Permission::withoutGlobalScope(\Codizium\Core\Scopes\OrganizationScope::class)->orderBy('name');
        if ($organizationId) {
            $permissionsQuery->where(function ($q) use ($organizationId) {
                $q->where('organization_id', $organizationId)
                  ->orWhereNull('organization_id');
            });
        } else {
            $permissionsQuery->whereNull('organization_id');
        }

        if ($request->filled('permission_search')) {
            $permissionsQuery->where('name', 'like', "%{$request->permission_search}%");
        }
        $permissions = $permissionsQuery->get(['id', 'name']);

        return response()->json([
            'users' => $users,
            'roles' => $roles,
            'permissions' => $permissions
        ]);
    }

    public function store(Request $request)
    {
        $organizationId = auth()->user()->organization_id;

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'phone' => 'nullable|string|max:255',
            'password' => 'required|string|min:8',
            'roles' => 'required|array|min:1',
            'roles.*' => 'integer|exists:roles,id',
            'permissions' => 'nullable|array',
            'permissions.*' => 'integer|exists:permissions,id',
            'is_active' => 'boolean'
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
            'password' => Hash::make($validated['password']),
            'organization_id' => $organizationId,
        ]);

        if (isset($validated['roles']) && !empty($validated['roles'])) {
            $roleNames = Role::withoutGlobalScope(\Codizium\Core\Scopes\OrganizationScope::class)
                ->whereIn('id', $validated['roles'])
                ->where(function ($q) use ($organizationId) {
                    $q->where('organization_id', $organizationId)->orWhereNull('organization_id');
                })
                ->pluck('name')
                ->values()
                ->all();

            if (count($roleNames) !== count($validated['roles'])) {
                return response()->json(['message' => 'One or more selected roles are not available in this organization.'], 422);
            }

            $user->syncRoles($roleNames);
        }

        if (isset($validated['permissions']) && !empty($validated['permissions'])) {
            $permissionNames = Permission::withoutGlobalScope(\Codizium\Core\Scopes\OrganizationScope::class)
                ->whereIn('id', $validated['permissions'])
                ->where(function ($q) use ($organizationId) {
                    $q->where('organization_id', $organizationId)->orWhereNull('organization_id');
                })
                ->pluck('name')
                ->values()
                ->all();

            if (count($permissionNames) !== count($validated['permissions'])) {
                return response()->json(['message' => 'One or more selected permissions are not available in this organization.'], 422);
            }

            $user->syncPermissions($permissionNames);
        }

        if (isset($validated['is_active'])) {
            if ($validated['is_active']) {
                $user->activate('Initial activation');
            } else {
                $user->deactivate('Initial deactivation');
            }
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return response()->json(['message' => 'User created successfully.', 'data' => $user->fresh()->load(['roles', 'permissions'])], 201);
    }

    public function update(Request $request, string $id)
    {
        $organizationId = auth()->user()->organization_id;

        $userQuery = User::withoutGlobalScope(\Codizium\Core\Scopes\OrganizationScope::class);
        if ($organizationId) {
            $userQuery->where('organization_id', $organizationId);
        }
        $user = $userQuery->findOrFail($id);
        
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users')->ignore($user->id)],
            'phone' => 'nullable|string|max:255',
            'password' => 'nullable|string|min:8',
            'roles' => 'nullable|array',
            'roles.*' => 'integer|exists:roles,id',
            'permissions' => 'nullable|array',
            'permissions.*' => 'integer|exists:permissions,id',
            'is_active' => 'boolean'
        ]);

        $updateData = [
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
        ];

        if (!empty($validated['password'])) {
            $updateData['password'] = Hash::make($validated['password']);
        }

        $user->update($updateData);

        if (isset($validated['roles'])) {
            $roleNames = Role::withoutGlobalScope(\Codizium\Core\Scopes\OrganizationScope::class)
                ->whereIn('id', $validated['roles'])
                ->where(function ($q) use ($organizationId) {
                    $q->where('organization_id', $organizationId)->orWhereNull('organization_id');
                })
                ->pluck('name')
                ->values()
                ->all();

            if (count($roleNames) !== count($validated['roles'])) {
                return response()->json(['message' => 'One or more selected roles are not available in this organization.'], 422);
            }

            $user->syncRoles($roleNames);
        }

        if (isset($validated['permissions'])) {
            $permissionNames = Permission::withoutGlobalScope(\Codizium\Core\Scopes\OrganizationScope::class)
                ->whereIn('id', $validated['permissions'])
                ->where(function ($q) use ($organizationId) {
                    $q->where('organization_id', $organizationId)->orWhereNull('organization_id');
                })
                ->pluck('name')
                ->values()
                ->all();

            if (count($permissionNames) !== count($validated['permissions'])) {
                return response()->json(['message' => 'One or more selected permissions are not available in this organization.'], 422);
            }

            $user->syncPermissions($permissionNames);
        }

        if (isset($validated['is_active'])) {
            if ($validated['is_active']) {
                $user->activate('Administrative update');
            } else {
                $user->deactivate('Administrative update');
            }
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return response()->json(['message' => 'User updated successfully.', 'data' => $user->fresh()->load(['roles', 'permissions'])]);
    }

    public function destroy(string $id)
    {
        $organizationId = auth()->user()->organization_id;

        $userQuery = User::withoutGlobalScope(\Codizium\Core\Scopes\OrganizationScope::class);
        if ($organizationId) {
            $userQuery->where('organization_id', $organizationId);
        }
        $user = $userQuery->findOrFail($id);
        
        if ($user->id === auth()->id()) {
            return response()->json(['message' => 'You cannot delete your own account.'], 403);
        }

        $user->delete();

        return response()->json(['message' => 'User deleted successfully.']);
    }

    public function storeRole(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
        ]);

        $role = Role::create([
            'name' => strtolower(str_replace(' ', '-', $validated['name'])),
            'guard_name' => 'web'
        ]);

        return response()->json(['message' => 'Role created successfully.', 'data' => ['id' => $role->id, 'name' => $role->name]], 201);
    }

    public function storePermission(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
        ]);

        $permission = Permission::create([
            'name' => strtolower(str_replace(' ', '-', $validated['name'])),
            'guard_name' => 'web'
        ]);

        return response()->json(['message' => 'Permission created successfully.', 'data' => ['id' => $permission->id, 'name' => $permission->name]], 201);
    }
}
