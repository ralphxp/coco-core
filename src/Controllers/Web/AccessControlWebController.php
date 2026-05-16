<?php

namespace Codizium\Core\Controllers\Web;

use Codizium\Core\Controllers\BaseController;
use Codizium\Core\Events\CoreEntityChanged;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Codizium\Core\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AccessControlWebController extends BaseController
{
    public function index(Request $request): View
    {
        $user = user();
        $this->authorizeAccess($request);
        $organizationId = $this->organizationId($request);
        $canManageAll = $this->canManageAll($user);

        $roleOptions = $this->accessibleRolesQuery($organizationId, $canManageAll)
            ->with(['permissions:id,name'])
            ->orderBy('name')
            ->get(['id', 'name', 'guard_name']);

        $roles = $this->accessibleRolesQuery($organizationId, $canManageAll)
            ->with(['permissions:id,name'])
            ->withCount(['permissions', 'users'])
            ->orderBy('name')
            ->get(['id', 'name', 'guard_name']);

        $permissionOptions = $this->accessiblePermissionsQuery($organizationId, $canManageAll)
            ->orderBy('name')
            ->get(['id', 'name', 'guard_name']);

        $permissions = $this->accessiblePermissionsQuery($organizationId, $canManageAll)
            ->withCount(['roles', 'users'])
            ->orderBy('name')
            ->get(['id', 'name', 'guard_name']);

        $users = $this->accessibleUsersQuery($organizationId, $canManageAll, $user?->id)
            ->with(['roles:id,name', 'permissions:id,name'])
            ->orderBy('name')
            ->get(['id', 'name', 'email']);

        $manageableRoles = $canManageAll
            ? $roleOptions
            : $roleOptions->where('organization_id', $organizationId)->values();

        $rolePermissionMap = $manageableRoles
            ->mapWithKeys(fn (Role $role): array => [$role->name => $role->permissions->pluck('name')->values()->all()])
            ->toArray();

        $userRoleMap = $users
            ->mapWithKeys(fn (User $target): array => [$target->id => $target->roles->pluck('name')->values()->all()])
            ->toArray();

        $userPermissionMap = $users
            ->mapWithKeys(fn (User $target): array => [$target->id => $target->permissions->pluck('name')->values()->all()])
            ->toArray();

        return view('codizium-core::pages.access-control.index', [
            'activeTab' => $this->activeTab($request, 'roles'),
            'roles' => $roles,
            'manageableRoles' => $manageableRoles,
            'permissions' => $permissions,
            'permissionOptions' => $permissionOptions,
            'users' => $users,
            'rolePermissionMap' => $rolePermissionMap,
            'userRoleMap' => $userRoleMap,
            'userPermissionMap' => $userPermissionMap,
            'canManageAll' => $canManageAll,
            'organizationId' => $organizationId,
        ]);
    }

    public function storeRole(Request $request): RedirectResponse
    {
        $this->authorizeAccess($request);
        $tab = $this->activeTab($request, 'roles');

        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:100', 'regex:/^[A-Za-z0-9._-]+$/'],
        ]);

        $name = strtolower(trim($validated['name']));
        $organizationId = $this->organizationId($request);
        $canManageAll = $this->canManageAll($request->user());

        $existing = Role::query()
            ->where('name', $name)
            ->where('guard_name', 'web')
            ->first();

        if ($existing) {
            return $this->redirectToTab($tab)->withErrors([
                'role' => "Role '{$name}' already exists.",
            ]);
        }

        $role = Role::query()->create([
            'name' => $name,
            'guard_name' => 'web',
            'organization_id' => $canManageAll ? null : $organizationId,
        ]);
        $this->dispatchCoreEntityChanged('role', 'created', $this->rolePayload($role));

        return $this->redirectToTab($tab)->with('status', "Role '{$name}' created.");
    }

    public function syncRolePermissions(Request $request): RedirectResponse
    {
        $this->authorizeAccess($request);
        $tab = $this->activeTab($request, 'roles');

        $validated = $request->validate([
            'role' => ['required', 'string', 'max:100'],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['string', 'max:100'],
        ]);

        $organizationId = $this->organizationId($request);
        $canManageAll = $this->canManageAll($request->user());
        $role = $this->accessibleRolesQuery($organizationId, $canManageAll)
            ->where('name', $validated['role'])
            ->where('guard_name', 'web')
            ->first();

        if (!$role) {
            return $this->redirectToTab($tab)->withErrors([
                'role' => 'Selected role is not accessible.',
            ]);
        }

        if (!$canManageAll && $role->organization_id !== $organizationId) {
            return $this->redirectToTab($tab)->withErrors([
                'role' => 'You can only modify organization-owned roles.',
            ]);
        }

        $permissionNames = collect($validated['permissions'] ?? [])
            ->filter(fn ($name) => is_string($name) && $name !== '')
            ->values();

        $permissions = $this->accessiblePermissionsQuery($organizationId, $canManageAll)
            ->whereIn('name', $permissionNames)
            ->where('guard_name', 'web')
            ->get();

        if ($permissionNames->count() !== $permissions->count()) {
            return $this->redirectToTab($tab)->withErrors([
                'permissions' => 'One or more selected permissions are not accessible.',
            ]);
        }

        $previousPermissions = $role->permissions->pluck('name')->values()->all();
        $role->syncPermissions($permissions->pluck('name')->all());
        $role = $role->fresh()->load('permissions:id,name');
        $payload = $this->rolePayload($role);
        $payload['previous_permissions'] = $previousPermissions;
        $this->dispatchCoreEntityChanged('role', 'updated', $payload);

        return $this->redirectToTab($tab)->with('status', "Permissions synced for '{$role->name}'.");
    }

    public function destroyRole(Request $request, Role $role): RedirectResponse
    {
        $this->authorizeAccess($request);
        $tab = $this->activeTab($request, 'roles');

        $organizationId = $this->organizationId($request);
        $canManageAll = $this->canManageAll($request->user());

        $isAccessible = $this->accessibleRolesQuery($organizationId, $canManageAll)
            ->whereKey($role->getKey())
            ->exists();

        if (!$isAccessible) {
            return $this->redirectToTab($tab)->withErrors([
                'role' => 'You are not allowed to delete this role.',
            ]);
        }

        if (!$canManageAll && $role->organization_id !== $organizationId) {
            return $this->redirectToTab($tab)->withErrors([
                'role' => 'You can only delete organization-owned roles.',
            ]);
        }

        if ($role->name === 'super-admin') {
            return $this->redirectToTab($tab)->withErrors([
                'role' => 'The super-admin role cannot be deleted.',
            ]);
        }

        $payload = $this->rolePayload($role->load('permissions:id,name'));
        $role->delete();
        $this->dispatchCoreEntityChanged('role', 'deleted', $payload);

        return $this->redirectToTab($tab)->with('status', "Role '{$role->name}' deleted.");
    }

    public function storePermission(Request $request): RedirectResponse
    {
        $this->authorizeAccess($request);
        $tab = $this->activeTab($request, 'permissions');

        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:150', 'regex:/^[A-Za-z0-9._-]+$/'],
        ]);

        $name = strtolower(trim($validated['name']));
        $organizationId = $this->organizationId($request);
        $canManageAll = $this->canManageAll($request->user());

        $existing = Permission::query()
            ->where('name', $name)
            ->where('guard_name', 'web')
            ->first();

        if ($existing) {
            return $this->redirectToTab($tab)->withErrors([
                'permission' => "Permission '{$name}' already exists.",
            ]);
        }

        $permission = Permission::query()->create([
            'name' => $name,
            'guard_name' => 'web',
            'organization_id' => $canManageAll ? null : $organizationId,
        ]);
        $this->dispatchCoreEntityChanged('permission', 'created', $this->permissionPayload($permission));

        return $this->redirectToTab($tab)->with('status', "Permission '{$name}' created.");
    }

    public function destroyPermission(Request $request, Permission $permission): RedirectResponse
    {
        $this->authorizeAccess($request);
        $tab = $this->activeTab($request, 'permissions');

        $organizationId = $this->organizationId($request);
        $canManageAll = $this->canManageAll($request->user());
        $isAccessible = $this->accessiblePermissionsQuery($organizationId, $canManageAll)
            ->whereKey($permission->getKey())
            ->exists();

        if (!$isAccessible) {
            return $this->redirectToTab($tab)->withErrors([
                'permission' => 'You are not allowed to delete this permission.',
            ]);
        }

        if (!$canManageAll && $permission->organization_id !== $organizationId) {
            return $this->redirectToTab($tab)->withErrors([
                'permission' => 'You can only delete organization-owned permissions.',
            ]);
        }

        $payload = $this->permissionPayload($permission);
        $permission->delete();
        $this->dispatchCoreEntityChanged('permission', 'deleted', $payload);

        return $this->redirectToTab($tab)->with('status', "Permission '{$permission->name}' deleted.");
    }

    public function syncUserRoles(Request $request): RedirectResponse
    {
        $this->authorizeAccess($request);
        $tab = $this->activeTab($request, 'users');

        $validated = $request->validate([
            'user_id' => ['required', 'string'],
            'roles' => ['nullable', 'array'],
            'roles.*' => ['string', 'max:100'],
        ]);

        $organizationId = $this->organizationId($request);
        $canManageAll = $this->canManageAll($request->user());
        $user = $this->accessibleUsersQuery($organizationId, $canManageAll, $request->user()?->id)
            ->find($validated['user_id']);

        if (!$user) {
            return $this->redirectToTab($tab)->withErrors([
                'user' => 'Selected user is not accessible.',
            ]);
        }

        $roleNames = collect($validated['roles'] ?? [])
            ->filter(fn ($name) => is_string($name) && $name !== '')
            ->values();

        $roles = $this->accessibleRolesQuery($organizationId, $canManageAll)
            ->whereIn('name', $roleNames)
            ->where('guard_name', 'web')
            ->get();

        if ($roleNames->count() !== $roles->count()) {
            return $this->redirectToTab($tab)->withErrors([
                'roles' => 'One or more selected roles are not accessible.',
            ]);
        }

        $previousRoles = $user->roles->pluck('name')->values()->all();
        $user->syncRoles($roles->pluck('name')->all());
        $user = $user->fresh()->load(['roles:id,name', 'permissions:id,name', 'status']);
        $payload = $this->userPayload($user);
        $payload['previous_roles'] = $previousRoles;
        $this->dispatchCoreEntityChanged('user', 'updated', $payload);

        return $this->redirectToTab($tab)->with('status', "Roles synced for {$user->name}.");
    }

    public function syncUserPermissions(Request $request): RedirectResponse
    {
        $this->authorizeAccess($request);
        $tab = $this->activeTab($request, 'users');

        $validated = $request->validate([
            'user_id' => ['required', 'string'],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['string', 'max:100'],
        ]);

        $organizationId = $this->organizationId($request);
        $canManageAll = $this->canManageAll($request->user());
        $user = $this->accessibleUsersQuery($organizationId, $canManageAll, $request->user()?->id)
            ->find($validated['user_id']);

        if (!$user) {
            return $this->redirectToTab($tab)->withErrors([
                'user' => 'Selected user is not accessible.',
            ]);
        }

        $permissionNames = collect($validated['permissions'] ?? [])
            ->filter(fn ($name) => is_string($name) && $name !== '')
            ->values();

        $permissions = $this->accessiblePermissionsQuery($organizationId, $canManageAll)
            ->whereIn('name', $permissionNames)
            ->where('guard_name', 'web')
            ->get();

        if ($permissionNames->count() !== $permissions->count()) {
            return $this->redirectToTab($tab)->withErrors([
                'permissions' => 'One or more selected permissions are not accessible.',
            ]);
        }

        $previousPermissions = $user->permissions->pluck('name')->values()->all();
        $user->syncPermissions($permissions->pluck('name')->all());
        $user = $user->fresh()->load(['roles:id,name', 'permissions:id,name', 'status']);
        $payload = $this->userPayload($user);
        $payload['previous_permissions'] = $previousPermissions;
        $this->dispatchCoreEntityChanged('user', 'updated', $payload);

        return $this->redirectToTab($tab)->with('status', "Direct permissions synced for {$user->name}.");
    }

    protected function authorizeAccess(Request $request): void
    {
        $user = user();

        if (!$user) {
            abort(403);
        }

        if ($this->canManageAll($user)) {
            return;
        }

        if ($user->hasAnyRole(['organization-admin', 'admin'])) {
            return;
        }

        abort(403);
    }

    protected function canManageAll(?User $user): bool
    {
        return (bool) ($user && $user->hasRole('super-admin'));
    }

    protected function organizationId(Request $request): ?string
    {
        $organizationId = $request->user()?->organization_id;
        if (!$organizationId && function_exists('organization')) {
            $organizationId = optional(organization())->id;
        }

        return $organizationId;
    }

    protected function accessibleRolesQuery(?string $organizationId, bool $canManageAll): Builder
    {
        $query = Role::query();
        if ($canManageAll) {
            return $query;
        }

        if ($organizationId) {
            $query->where(function (Builder $builder) use ($organizationId): void {
                $builder->where('organization_id', $organizationId)
                    ->orWhereNull('organization_id');
            });
        } else {
            $query->whereNull('organization_id');
        }

        return $query;
    }

    protected function accessiblePermissionsQuery(?string $organizationId, bool $canManageAll): Builder
    {
        $query = Permission::query();
        if ($canManageAll) {
            return $query;
        }

        if ($organizationId) {
            $query->where(function (Builder $builder) use ($organizationId): void {
                $builder->where('organization_id', $organizationId)
                    ->orWhereNull('organization_id');
            });
        } else {
            $query->whereNull('organization_id');
        }

        return $query;
    }

    protected function accessibleUsersQuery(?string $organizationId, bool $canManageAll, ?string $fallbackUserId): Builder
    {
        $query = User::query();

        if ($canManageAll) {
            return $query;
        }

        if ($organizationId) {
            $query->where('organization_id', $organizationId);
        } elseif ($fallbackUserId) {
            $query->whereKey($fallbackUserId);
        }

        return $query;
    }

    protected function activeTab(Request $request, string $default): string
    {
        $tab = (string) $request->input('tab', $request->query('tab', $default));
        return in_array($tab, ['roles', 'permissions', 'users'], true) ? $tab : $default;
    }

    protected function redirectToTab(string $tab): RedirectResponse
    {
        return redirect()->route('core.access-control.index', ['tab' => $tab]);
    }

    protected function dispatchCoreEntityChanged(string $entity, string $action, array $payload): void
    {
        event(new CoreEntityChanged($entity, $action, $payload));
    }

    protected function rolePayload(Role $role): array
    {
        $role->loadMissing('permissions:id,name');

        return [
            'id' => $role->id,
            'organization_id' => $role->organization_id,
            'name' => $role->name,
            'status' => 'active',
            'permissions' => $role->permissions->pluck('name')->values()->all(),
            'meta' => [
                'users_count' => $role->users()->count(),
                'permissions_count' => $role->permissions()->count(),
            ],
            'created_at' => optional($role->created_at)->toISOString(),
            'updated_at' => optional($role->updated_at)->toISOString(),
        ];
    }

    protected function permissionPayload(Permission $permission): array
    {
        return [
            'id' => $permission->id,
            'organization_id' => $permission->organization_id,
            'name' => $permission->name,
            'status' => 'active',
            'meta' => [
                'roles_count' => $permission->roles()->count(),
                'users_count' => $permission->users()->count(),
            ],
            'created_at' => optional($permission->created_at)->toISOString(),
            'updated_at' => optional($permission->updated_at)->toISOString(),
        ];
    }

    protected function userPayload(User $user): array
    {
        $user->loadMissing(['roles:id,name', 'permissions:id,name', 'status']);

        return [
            'id' => $user->id,
            'organization_id' => $user->organization_id,
            'name' => $user->name,
            'email' => $user->email,
            'username' => $user->username,
            'phone' => $user->phone,
            'status' => $user->isActive() ? 'active' : 'deactivated',
            'roles' => $user->roles->pluck('name')->values()->all(),
            'permissions' => $user->permissions->pluck('name')->values()->all(),
            'created_at' => optional($user->created_at)->toISOString(),
            'updated_at' => optional($user->updated_at)->toISOString(),
        ];
    }
}
