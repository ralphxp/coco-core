<?php

namespace Codizium\Core\Controllers\Web;

use Codizium\Core\Models\MemberRequest;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Codizium\Core\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Routing\Controller;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class CoreWebController extends Controller
{
    public function index(): View
    {
        $currentUser = auth()->user();
        $organizationId = $this->resolveOrganizationId();
        $canManageAll = $this->canManageAll($currentUser);

        $usersBaseQuery = User::query()->withDeactivated();
        $this->scopeUsers($usersBaseQuery, $organizationId, $canManageAll, (string) $currentUser?->id);

        $rolesQuery = Role::query();
        $permissionsQuery = Permission::query();
        $this->scopeAccessControlled($rolesQuery, $organizationId, $canManageAll);
        $this->scopeAccessControlled($permissionsQuery, $organizationId, $canManageAll);

        $memberRequestsQuery = MemberRequest::query()->withDeactivated();
        if (!$canManageAll) {
            if ($organizationId) {
                $memberRequestsQuery->where('organization_id', $organizationId);
            } else {
                $memberRequestsQuery->whereRaw('1 = 0');
            }
        }

        $totalUsers = (clone $usersBaseQuery)->count();
        $deactivatedUsers = (clone $usersBaseQuery)
            ->whereHas('status', fn ($query) => $query->where('is_active', false))
            ->count();
        $activeUsers = max(0, $totalUsers - $deactivatedUsers);

        $monthMap = collect(range(5, 0))
            ->mapWithKeys(function (int $offset): array {
                $month = Carbon::now()->startOfMonth()->subMonths($offset);

                return [$month->format('Y-m') => [
                    'label' => $month->format('M Y'),
                    'value' => 0,
                ]];
            });

        $usersByMonth = (clone $usersBaseQuery)
            ->select(DB::raw("DATE_FORMAT(created_at, '%Y-%m') as ym"), DB::raw('count(*) as total'))
            ->where('created_at', '>=', Carbon::now()->startOfMonth()->subMonths(5))
            ->groupBy('ym')
            ->orderBy('ym')
            ->get()
            ->keyBy('ym');

        $usersMonthly = $monthMap
            ->map(function (array $row, string $ym) use ($usersByMonth): array {
                $row['value'] = (int) ($usersByMonth[$ym]->total ?? 0);
                return $row;
            })
            ->values();

        $memberRequestsByStatus = (clone $memberRequestsQuery)
            ->select('status', DB::raw('count(*) as total'))
            ->groupBy('status')
            ->orderByDesc('total')
            ->get()
            ->map(fn ($row): array => [
                'label' => (string) ($row->status ?? 'pending'),
                'value' => (int) $row->total,
            ])
            ->values();

        $roleOwnership = collect([
            ['label' => 'Global', 'value' => (clone $rolesQuery)->whereNull('organization_id')->count()],
            ['label' => 'Organization', 'value' => (clone $rolesQuery)->whereNotNull('organization_id')->count()],
        ])->filter(fn (array $item): bool => $item['value'] > 0)->values();

        return view('codizium-core::pages.core.index', [
            'organizationId' => $organizationId,
            'canManageAll' => $canManageAll,
            'stats' => [
                'users' => $totalUsers,
                'activeUsers' => $activeUsers,
                'deactivatedUsers' => $deactivatedUsers,
                'roles' => (clone $rolesQuery)->count(),
                'permissions' => (clone $permissionsQuery)->count(),
                'memberRequests' => (clone $memberRequestsQuery)->count(),
                'pendingMemberRequests' => (clone $memberRequestsQuery)->where('status', 'pending')->count(),
            ],
            'analytics' => [
                'usersMonthly' => $usersMonthly,
                'memberRequestsByStatus' => $memberRequestsByStatus,
                'rolesByOwnership' => $roleOwnership,
            ],
        ]);
    }

    public function users(): View
    {
        $currentUser = auth()->user();
        $organizationId = $this->resolveOrganizationId();
        $canManageAll = $this->canManageAll($currentUser);

        $usersQuery = User::query()
            ->withDeactivated()
            ->with(['roles:id,name', 'status'])
            ->latest();
        $this->scopeUsers($usersQuery, $organizationId, $canManageAll, (string) $currentUser?->id);

        $users = $usersQuery->limit(500)->get(['id', 'name', 'email', 'username', 'phone', 'organization_id', 'created_at']);

        $rolesQuery = Role::query()->orderBy('name');
        $this->scopeAccessControlled($rolesQuery, $organizationId, $canManageAll);
        $roleOptions = $rolesQuery->get(['id', 'name', 'organization_id']);

        $roleDistribution = $users
            ->flatMap(fn (User $user) => $user->roles->pluck('name'))
            ->countBy()
            ->map(fn ($value, $label): array => [
                'label' => (string) $label,
                'value' => (int) $value,
            ])
            ->values()
            ->take(8);

        $activeUsers = $users->filter(fn (User $user): bool => $user->isActive())->count();
        $deactivatedUsers = max(0, $users->count() - $activeUsers);

        return view('codizium-core::pages.core.users', [
            'items' => $users,
            'roles' => $roleOptions,
            'organizationId' => $organizationId,
            'canManageAll' => $canManageAll,
            'analytics' => [
                'rolesDistribution' => $roleDistribution,
                'statusDistribution' => [
                    ['label' => 'Active', 'value' => $activeUsers],
                    ['label' => 'Deactivated', 'value' => $deactivatedUsers],
                ],
            ],
        ]);
    }

    private function canManageAll($user): bool
    {
        return (bool) ($user && method_exists($user, 'hasRole') && $user->hasRole('super-admin'));
    }

    private function resolveOrganizationId(): ?string
    {
        $user = auth()->user();
        $organizationId = $user?->organization_id ?? $user?->member?->organization_id;

        if (!$organizationId && function_exists('organization')) {
            $organizationId = optional(organization())->id;
        }

        return $organizationId ? (string) $organizationId : null;
    }

    private function scopeUsers(Builder $query, ?string $organizationId, bool $canManageAll, ?string $fallbackUserId): void
    {
        if ($canManageAll) {
            return;
        }

        if ($organizationId) {
            $query->where('organization_id', $organizationId);
            return;
        }

        if ($fallbackUserId) {
            $query->whereKey($fallbackUserId);
            return;
        }

        $query->whereRaw('1 = 0');
    }

    private function scopeAccessControlled(Builder $query, ?string $organizationId, bool $canManageAll): void
    {
        if ($canManageAll) {
            return;
        }

        if ($organizationId) {
            $query->where(function (Builder $builder) use ($organizationId): void {
                $builder->where('organization_id', $organizationId)
                    ->orWhereNull('organization_id');
            });
            return;
        }

        $query->whereNull('organization_id');
    }
}
