<?php 
namespace Codizium\Core\Controllers\API;

use Codizium\Core\Controllers\BaseController;
use Codizium\Core\Models\Organization;
use Illuminate\Http\Request;
use Spatie\Permission\Models\Role;

class RoleAPIController extends BaseController
{
    protected function assertCanManageRoles(): void
    {
        $user = auth()->user();

        if (!$user) {
            abort(401);
        }

        if ($user->hasAnyRole(['super-admin', 'organization-admin', 'admin'])) {
            return;
        }

        abort(403);
    }

    protected function organizationId(?Organization $org): ?string
    {
        return $org?->id
            ?? (app()->bound(Organization::class) ? app(Organization::class)->id : null)
            ?? auth()->user()?->organization_id;
    }

    protected function scopedQuery(?string $organizationId, bool $canManageAll)
    {
        $query = Role::query()->where('guard_name', 'web');

        if ($canManageAll) {
            return $query;
        }

        if ($organizationId) {
            return $query->where(function ($q) use ($organizationId) {
                $q->whereNull('organization_id')->orWhere('organization_id', $organizationId);
            });
        }

        return $query->whereNull('organization_id');
    }
    
    public function index(Organization $org, Request $request)
    {
        $this->assertCanManageRoles();

        $organizationId = $this->organizationId($org);
        $canManageAll = (bool) auth()->user()?->hasRole('super-admin');

        $perPage = (int) $request->query('per_page', 50);
        $perPage = max(1, min(200, $perPage));

        $roles = $this->scopedQuery($organizationId, $canManageAll)
            ->orderBy('name')
            ->paginate($perPage);

        return $this->response->success($roles, "Roles retrieved");
    }
    
    public function store(Organization $org, Request $request)
    {
        $this->assertCanManageRoles();

        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:100', 'regex:/^[A-Za-z0-9._-]+$/'],
            'global' => ['sometimes', 'boolean'],
        ]);

        $organizationId = $this->organizationId($org);
        $canManageAll = (bool) auth()->user()?->hasRole('super-admin');

        $name = strtolower(trim((string) $validated['name']));
        $targetOrganizationId = ($canManageAll && (bool) ($validated['global'] ?? false)) ? null : $organizationId;

        $existing = Role::query()
            ->where('guard_name', 'web')
            ->where('name', $name)
            ->where(function ($q) use ($targetOrganizationId) {
                if ($targetOrganizationId === null) {
                    $q->whereNull('organization_id');
                } else {
                    $q->where('organization_id', $targetOrganizationId);
                }
            })
            ->exists();

        if ($existing) {
            return $this->response->error("Role '{$name}' already exists.", 422, 'ROLE_EXISTS');
        }

        $role = Role::query()->create([
            'name' => $name,
            'guard_name' => 'web',
            'organization_id' => $targetOrganizationId,
        ]);

        return $this->response->success($role->fresh(), "Role created", 201);
    }

    public function update(Organization $org, Request $request, $id)
    {
        $this->assertCanManageRoles();

        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:100', 'regex:/^[A-Za-z0-9._-]+$/'],
        ]);

        $organizationId = $this->organizationId($org);
        $canManageAll = (bool) auth()->user()?->hasRole('super-admin');

        $role = $this->scopedQuery($organizationId, $canManageAll)->findOrFail($id);

        if ($role->name === 'super-admin') {
            return $this->response->error('The super-admin role cannot be modified.', 403, 'ROLE_PROTECTED');
        }

        $name = strtolower(trim((string) $validated['name']));
        $role->update(['name' => $name]);

        return $this->response->success($role->fresh(), "Role updated");
    }

    public function destroy(Organization $org, string $id)
    {
        $this->assertCanManageRoles();

        $organizationId = $this->organizationId($org);
        $canManageAll = (bool) auth()->user()?->hasRole('super-admin');

        $role = $this->scopedQuery($organizationId, $canManageAll)->findOrFail($id);

        if ($role->name === 'super-admin') {
            return $this->response->error('The super-admin role cannot be deleted.', 403, 'ROLE_PROTECTED');
        }

        $role->delete();
        return $this->response->success(null, "Role removed");
    }

    public function getPermissions(Organization $org, string $id)
    {
        $this->assertCanManageRoles();

        $organizationId = $this->organizationId($org);
        $canManageAll = (bool) auth()->user()?->hasRole('super-admin');

        $role = $this->scopedQuery($organizationId, $canManageAll)->findOrFail($id);
        $permissions = $role->permissions()->orderBy('name')->get(['id', 'name', 'guard_name']);
        return $this->response->success($permissions, "Permissions retrieved");
    }
}
