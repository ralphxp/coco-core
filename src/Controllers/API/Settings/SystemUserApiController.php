<?php

namespace Codizium\Core\Controllers\API\Settings;

use Codizium\Core\Controllers\BaseController;
use Codizium\Core\Traits\SecureResponse;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
use Codizium\Core\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Spatie\Permission\PermissionRegistrar;
use Codizium\Core\Models\Organization;

class SystemUserApiController extends BaseController
{
    use SecureResponse;

    private const MAX_PER_PAGE = 100;

    private const SORT_FIELDS = [
        'created_at',
        'name',
        'email',
        'phone',
        'role',
    ];

    public function index(Organization $organization, Request $request)
    {
        $organizationId = $organization->id;

        $query = User::with(['roles:id,name', 'permissions:id,name']);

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
            $query->role($request->input('role'));
        }

        // Sorting
        $sortField = (string) $request->input('sort_by', 'created_at');
        if (!in_array($sortField, self::SORT_FIELDS, true)) {
            $sortField = 'created_at';
        }

        $sortOrder = strtolower((string) $request->input('sort_order', 'desc'));
        $sortOrder = in_array($sortOrder, ['asc', 'desc'], true) ? $sortOrder : 'desc';

        if ($sortField === 'role') {
            $query->orderBy(
                Role::select('name')
                    ->join('model_has_roles', 'roles.id', '=', 'model_has_roles.role_id')
                    ->whereColumn('model_has_roles.model_id', 'users.id')
                    ->whereIn('model_has_roles.model_type', [User::class, \App\Models\User::class, 'user'])
                    ->where('roles.guard_name', config('auth.defaults.guard', 'web'))
                    ->where(function ($q) use ($organizationId) {
                        $q->whereNull('roles.organization_id')
                          ->orWhere('roles.organization_id', $organizationId);
                    })
                    ->orderBy('name', 'asc')
                    ->limit(1),
                $sortOrder
            );
        } else {
            $query->orderBy("users.{$sortField}", $sortOrder);
        }

        $perPage = (int) $request->input('per_page', 25);
        $perPage = max(1, min(self::MAX_PER_PAGE, $perPage));
        $users = $query->paginate($perPage);

        // Fetch available roles and permissions for the organization
        $roles = Role::where(function($q) use ($organizationId) {
                $q->where('organization_id', $organizationId)
                  ->orWhereNull('organization_id');
            })
            ->when($request->filled('role_search'), fn($q) => $q->where('name', 'like', "%{$request->role_search}%"))
            ->orderBy('name')
            ->get(['id', 'name']);

        $permissions = Permission::where(function($q) use ($organizationId) {
                $q->where('organization_id', $organizationId)
                  ->orWhereNull('organization_id');
            })
            ->when($request->filled('permission_search'), fn($q) => $q->where('name', 'like', "%{$request->permission_search}%"))
            ->orderBy('name')
            ->get(['id', 'name']);

        return $this->respondWithSecurity([
            'users' => $users,
            'roles' => $roles,
            'permissions' => $permissions
        ], 'Settings users retrieved successfully.', 200, $request);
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

        if (!empty($validated['roles'])) {
            $roleNames = Role::whereIn('id', $validated['roles'])
                ->where(fn($q) => $q->where('organization_id', $organizationId)->orWhereNull('organization_id'))
                ->pluck('name');
            $user->syncRoles($roleNames);
        }

        if (!empty($validated['permissions'])) {
            $permissionNames = Permission::whereIn('id', $validated['permissions'])
                ->where(fn($q) => $q->where('organization_id', $organizationId)->orWhereNull('organization_id'))
                ->pluck('name');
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

        return $this->respondWithSecurity(
            $user->fresh()->load(['roles', 'permissions']),
            'User created successfully.',
            201,
            $request
        );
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
            $roleNames = Role::whereIn('id', $validated['roles'])
                ->where(fn($q) => $q->where('organization_id', $organizationId)->orWhereNull('organization_id'))
                ->pluck('name');
            $user->syncRoles($roleNames);
        }

        if (isset($validated['permissions'])) {
            $permissionNames = Permission::whereIn('id', $validated['permissions'])
                ->where(fn($q) => $q->where('organization_id', $organizationId)->orWhereNull('organization_id'))
                ->pluck('name');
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

        return $this->respondWithSecurity(
            $user->fresh()->load(['roles', 'permissions']),
            'User updated successfully.',
            200,
            $request
        );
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
            return $this->respondErrorWithSecurity(
                'You cannot delete your own account.',
                403,
                [],
                request()
            );
        }

        $user->delete();

        return $this->respondWithSecurity(null, 'User deleted successfully.', 200, request());
    }

    public function removeRole(Request $request, string $userId, string $roleId)
    {
        $organizationId = auth()->user()?->organization_id;

        $userQuery = User::withoutGlobalScope(\Codizium\Core\Scopes\OrganizationScope::class);
        if ($organizationId) {
            $userQuery->where('organization_id', $organizationId);
        }
        $user = $userQuery->findOrFail($userId);

        $role = Role::query()
            ->whereKey($roleId)
            ->where(function ($q) use ($organizationId) {
                $q->whereNull('organization_id')
                    ->orWhere('organization_id', $organizationId);
            })
            ->firstOrFail();

        if ((string) $user->id === (string) auth()->id() && $user->hasRole($role->name)) {
            // Prevent self lockout: require at least one role remaining.
            $rolesCount = $user->roles()->count();
            if ($rolesCount <= 1) {
                return $this->respondErrorWithSecurity(
                    'You cannot remove your last role from your own account.',
                    422,
                    [],
                    $request
                );
            }
        }

        $user->removeRole($role->name);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return $this->respondWithSecurity(
            $user->fresh()->load(['roles:id,name', 'permissions:id,name']),
            'Role removed successfully.',
            200,
            $request
        );
    }

    public function storeRole(Request $request)
    {
        $organizationId = auth()->user()?->organization_id;
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
        ]);

        $role = Role::create([
            'name' => strtolower(str_replace(' ', '-', $validated['name'])),
            'guard_name' => 'web',
            'organization_id' => $organizationId,
        ]);

        return $this->respondWithSecurity(
            ['id' => $role->id, 'name' => $role->name],
            'Role created successfully.',
            201,
            $request
        );
    }

    public function storePermission(Request $request)
    {
        $organizationId = auth()->user()?->organization_id;
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
        ]);

        $permission = Permission::create([
            'name' => strtolower(str_replace(' ', '-', $validated['name'])),
            'guard_name' => 'web',
            'organization_id' => $organizationId,
        ]);

        return $this->respondWithSecurity(
            ['id' => $permission->id, 'name' => $permission->name],
            'Permission created successfully.',
            201,
            $request
        );
    }
}
