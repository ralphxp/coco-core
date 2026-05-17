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
        // This legacy blade page performed heavy DB reads and posted writes to web routes.
        // Access control is now managed through the API-driven System Users screen.
        return redirect()->route('users.index');
    }

    public function storeRole(Request $request): RedirectResponse
    {
        abort(410, 'This web endpoint is deprecated. Use the Core Settings API endpoints.');
    }

    public function syncRolePermissions(Request $request): RedirectResponse
    {
        abort(410, 'This web endpoint is deprecated. Use the Core Settings API endpoints.');
    }

    public function destroyRole(Request $request, Role $role): RedirectResponse
    {
        abort(410, 'This web endpoint is deprecated. Use the Core Settings API endpoints.');
    }

    public function storePermission(Request $request): RedirectResponse
    {
        abort(410, 'This web endpoint is deprecated. Use the Core Settings API endpoints.');
    }

    public function destroyPermission(Request $request, Permission $permission): RedirectResponse
    {
        abort(410, 'This web endpoint is deprecated. Use the Core Settings API endpoints.');
    }

    public function syncUserRoles(Request $request): RedirectResponse
    {
        abort(410, 'This web endpoint is deprecated. Use the Core Settings API endpoints.');
    }

    public function syncUserPermissions(Request $request): RedirectResponse
    {
        abort(410, 'This web endpoint is deprecated. Use the Core Settings API endpoints.');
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
