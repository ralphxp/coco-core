<?php 
namespace Codizium\Core\Controllers\API;

use Codizium\Core\Controllers\BaseController;
use Codizium\Core\Models\Organization;
use Illuminate\Http\Request;
use Spatie\Permission\Models\Permission;

class PermissionAPIController extends BaseController
{
    protected function assertCanManagePermissions(): void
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
        $query = Permission::query()->where('guard_name', 'web');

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
        $this->assertCanManagePermissions();

        $organizationId = $this->organizationId($org);
        $canManageAll = (bool) auth()->user()?->hasRole('super-admin');

        $perPage = (int) $request->query('per_page', 50);
        $perPage = max(1, min(200, $perPage));

        $permissions = $this->scopedQuery($organizationId, $canManageAll)
            ->orderBy('name')
            ->paginate($perPage);

        return $this->response->success($permissions, "Permissions retrieved");
    }
    
    public function store(Organization $org, Request $request)
    {
        $this->assertCanManagePermissions();

        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:150', 'regex:/^[A-Za-z0-9._-]+$/'],
            'global' => ['sometimes', 'boolean'],
        ]);

        $organizationId = $this->organizationId($org);
        $canManageAll = (bool) auth()->user()?->hasRole('super-admin');

        $name = strtolower(trim((string) $validated['name']));
        $targetOrganizationId = ($canManageAll && (bool) ($validated['global'] ?? false)) ? null : $organizationId;

        $existing = Permission::query()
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
            return $this->response->error("Permission '{$name}' already exists.", 422, 'PERMISSION_EXISTS');
        }

        $permission = Permission::query()->create([
            'name' => $name,
            'guard_name' => 'web',
            'organization_id' => $targetOrganizationId,
        ]);

        return $this->response->success($permission->fresh(), "Permission created", 201);
    }

    public function update(Organization $org, Request $request, $id)
    {
        $this->assertCanManagePermissions();

        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:150', 'regex:/^[A-Za-z0-9._-]+$/'],
        ]);

        $organizationId = $this->organizationId($org);
        $canManageAll = (bool) auth()->user()?->hasRole('super-admin');

        $permission = $this->scopedQuery($organizationId, $canManageAll)->findOrFail($id);

        $name = strtolower(trim((string) $validated['name']));
        $permission->update(['name' => $name]);

        return $this->response->success($permission->fresh(), "Permission updated");
    }

    public function destroy(Organization $org, string $id)
    {
        $this->assertCanManagePermissions();

        $organizationId = $this->organizationId($org);
        $canManageAll = (bool) auth()->user()?->hasRole('super-admin');

        $permission = $this->scopedQuery($organizationId, $canManageAll)->findOrFail($id);
        $permission->delete();
        return $this->response->success(null, "Permission removed");
    }
}
