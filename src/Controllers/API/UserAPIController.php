<?php

namespace Codizium\Core\Controllers\API;

use Codizium\Core\Controllers\BaseController;
use Codizium\Core\Events\CoreEntityChanged;
use Codizium\Core\Helpers\CoreJsonResponse;
use Codizium\Core\Models\User;
use Codizium\Core\Requests\CreateUserRequest;
use Codizium\Core\Resources\UserResource;
use Codizium\Core\Services\MemberService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Hash;

class UserAPIController extends BaseController
{
    protected CoreJsonResponse $response;

    public function __construct()
    {
        parent::__construct();
        $this->response = new CoreJsonResponse(null, request());
    }

    public function index(Request $request): JsonResponse
    {
        try {
            $organizationId = $this->resolveOrganizationId($request);
            $query = User::query()
                ->withDeactivated()
                ->with(['roles:id,name', 'status'])
                ->orderByDesc('created_at');

            $this->scopeUsersQuery(
                $query,
                $organizationId,
                $this->canManageAll($request->user()),
                (string) $request->user()?->id
            );

            if (!$request->boolean('with_deactivated', true)) {
                $query->active();
            }

            $users = $query->get(['id', 'name', 'email', 'username', 'phone', 'organization_id', 'created_at', 'updated_at']);

            return $this->response->success(
                UserResource::collection($users)->toArray($request),
                'Users retrieved successfully'
            );
        } catch (\Exception $e) {
            return $this->response->error(
                'Failed to retrieve users: ' . $e->getMessage(),
                500,
                'USER_LIST_ERROR',
                [],
                $e
            );
        }
    }

    public function store(MemberService $memberService, CreateUserRequest $request): JsonResponse
    {
        try {
            $organizationId = $this->resolveOrganizationId($request);
            if (!$organizationId && !$this->canManageAll($request->user())) {
                return $this->response->error(
                    'Organization is required to create users.',
                    422,
                    'ORGANIZATION_REQUIRED'
                );
            }

            $validated = $request->validated();
            $username = strtolower(trim((string) ($validated['username'] ?? '')));
            $user = User::create([
                'name' => trim(($validated['first_name'] ?? '').' '.($validated['last_name'] ?? '')),
                'email' => strtolower((string) $validated['email']),
                'phone' => $validated['phone'],
                'username' => $username !== '' ? $username : null,
                'password' => $validated['password'],
                'organization_id' => $organizationId,
            ]);

            if ($request->hasFile('avatar')) {
                $user->attach($request->file('avatar'), 'profile-icon');
            }

            $roles = collect($request->input('roles', []))
                ->filter(fn ($role) => is_string($role) && $role !== '')
                ->values()
                ->all();

            if (!empty($roles)) {
                $user->syncRoles($roles);
            }

            if (in_array('member', $roles, true)) {
                $memberService->create([
                    'organization_id' => $organizationId,
                    'user_id' => $user->id,
                    'first_name' => $validated['first_name'],
                    'last_name' => $validated['last_name'],
                    'email' => $validated['email'],
                    'phone_number' => $validated['phone'],
                    'status' => 'active',
                ]);
            }

            $user = $user->fresh()->load(['roles:id,name', 'status']);
            event(new CoreEntityChanged('user', 'created', $this->userPayload($user)));

            return $this->response->created(
                (new UserResource($user))->toArray($request),
                'User created successfully.'
            );
        } catch (\Exception $e) {
            return $this->response->error(
                'Failed to create user: ' . $e->getMessage(),
                500,
                'USER_CREATION_ERROR',
                [],
                $e
            );
        }
    }

    public function update(Request $request, string $id): JsonResponse
    {
        try {
            $validated = $request->validate([
                'first_name' => 'required|string|max:255',
                'last_name' => 'required|string|max:255',
                'username' => 'nullable|string|lowercase|max:255|unique:users,username,'.$id,
                'email' => 'required|string|lowercase|email|max:255|unique:users,email,'.$id,
                'phone' => 'required|string|max:20|unique:users,phone,'.$id,
                'password' => 'nullable|string|min:8|confirmed',
                'roles' => 'nullable|array',
                'roles.*' => 'string|max:100',
                'avatar' => 'nullable|image|max:5120',
            ]);

            $organizationId = $this->resolveOrganizationId($request);
            $query = User::query()
                ->withDeactivated()
                ->with(['roles:id,name', 'status']);

            $this->scopeUsersQuery(
                $query,
                $organizationId,
                $this->canManageAll($request->user()),
                (string) $request->user()?->id
            );

            $user = $query->findOrFail($id);
            $previous = $this->userPayload($user);

            if ($request->hasFile('avatar')) {
                $user->attach($request->file('avatar'), 'profile-icon');
            }

            $username = strtolower(trim((string) ($validated['username'] ?? '')));
            $user->update([
                'name' => trim(($validated['first_name'] ?? '').' '.($validated['last_name'] ?? '')),
                'username' => $username !== '' ? $username : null,
                'email' => strtolower((string) $validated['email']),
                'phone' => $validated['phone'],
            ]);

            if (!empty($validated['password'])) {
                $user->update([
                    'password' => Hash::make($validated['password']),
                ]);
            }

            if ($request->has('roles')) {
                $roles = collect($validated['roles'] ?? [])
                    ->filter(fn ($role) => is_string($role) && $role !== '')
                    ->values()
                    ->all();

                $user->syncRoles($roles);
            }

            $user = $user->fresh()->load(['roles:id,name', 'status']);
            $payload = $this->userPayload($user);
            $payload['previous_status'] = $previous['status'] ?? null;
            $payload['previous_roles'] = $previous['roles'] ?? [];
            $payload['previous_permissions'] = $previous['permissions'] ?? [];
            $payload['previous_name'] = $previous['name'] ?? null;
            $payload['previous_email'] = $previous['email'] ?? null;
            $payload['previous_phone'] = $previous['phone'] ?? null;
            event(new CoreEntityChanged('user', 'updated', $payload));

            return $this->response->success(
                (new UserResource($user))->toArray($request),
                'User updated successfully'
            );
        } catch (\Exception $e) {
            return $this->response->error(
                'Failed to update user: ' . $e->getMessage(),
                500,
                'USER_UPDATE_ERROR',
                [],
                $e
            );
        }
    }

    public function destroy(Request $request, string $id): JsonResponse
    {
        try {
            $organizationId = $this->resolveOrganizationId($request);
            $query = User::query()
                ->withDeactivated()
                ->with(['roles:id,name', 'status']);

            $this->scopeUsersQuery(
                $query,
                $organizationId,
                $this->canManageAll($request->user()),
                (string) $request->user()?->id
            );

            $user = $query->findOrFail($id);
            $payload = $this->userPayload($user);
            $user->deleteOrFail();
            event(new CoreEntityChanged('user', 'deleted', $payload));

            return $this->response->success(
                null,
                'User account deleted'
            );
        } catch (\Exception $e) {
            return $this->response->error(
                'Failed to delete user: ' . $e->getMessage(),
                500,
                'USER_DELETION_ERROR',
                [],
                $e
            );
        }
    }

    public function lookupUsername(Request $request): JsonResponse
    {
        try {
            $user = User::where('username', 'like', '%' . $request->username . '%')->first();

            if (!$user) {
                return $this->response->success(
                    ['available' => true],
                    'Username is available'
                );
            }

            return $this->response->error(
                'Username is already taken',
                409,
                'USERNAME_TAKEN'
            );
        } catch (\Exception $e) {
            return $this->response->error(
                'Failed to check username availability: ' . $e->getMessage(),
                500,
                'USERNAME_CHECK_ERROR',
                [],
                $e
            );
        }
    }

    /**
     * Get user by ID
     */
    public function show(Request $request, string $id): JsonResponse
    {
        try {
            $organizationId = $this->resolveOrganizationId($request);
            $query = User::query()->withDeactivated()->with(['roles:id,name', 'status']);
            $this->scopeUsersQuery(
                $query,
                $organizationId,
                $this->canManageAll($request->user()),
                (string) $request->user()?->id
            );
            $user = $query->findOrFail($id);

            return $this->response->success(
                (new UserResource($user))->toArray($request),
                'User retrieved successfully'
            );
        } catch (\Exception $e) {
            return $this->response->notFound('User not found');
        }
    }

     /**
     * List users with pagination
     */
    public function list(Request $request): JsonResponse
    {
        try {
            $perPage = $request->get('per_page', 15);
            $organizationId = $this->resolveOrganizationId($request);
            $query = User::query()->withDeactivated()->with(['roles:id,name', 'status']);
            $this->scopeUsersQuery(
                $query,
                $organizationId,
                $this->canManageAll($request->user()),
                (string) $request->user()?->id
            );
            $users = $query->orderByDesc('created_at')->paginate($perPage);

            return $this->response->success(
                UserResource::collection($users)->toArray($request),
                'Users retrieved successfully'
            );
        } catch (\Exception $e) {
            return $this->response->error(
                'Failed to retrieve users: ' . $e->getMessage(),
                500,
                'USER_LIST_ERROR',
                [],
                $e
            );
        }
    }

    private function canManageAll($user): bool
    {
        return (bool) ($user && method_exists($user, 'hasRole') && $user->hasRole('super-admin'));
    }

    private function resolveOrganizationId(Request $request): ?string
    {
        $organizationId = $request->input('organization_id')
            ?? $request->user()?->organization_id
            ?? $request->user()?->member?->organization_id
            ?? (function_exists('organization') ? optional(organization())->id : null);

        return $organizationId ? (string) $organizationId : null;
    }

    private function scopeUsersQuery(Builder $query, ?string $organizationId, bool $canManageAll, ?string $fallbackUserId): void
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

    private function userPayload(User $user): array
    {
        $user->loadMissing(['roles:id,name', 'status']);

        return [
            'id' => $user->id,
            'organization_id' => $user->organization_id,
            'name' => $user->name,
            'email' => $user->email,
            'username' => $user->username,
            'phone' => $user->phone,
            'status' => $user->isActive() ? 'active' : 'deactivated',
            'roles' => $user->roles->pluck('name')->values()->all(),
            'permissions' => method_exists($user, 'getAllPermissions')
                ? $user->getAllPermissions()->pluck('name')->values()->all()
                : [],
            'created_at' => optional($user->created_at)->toISOString(),
            'updated_at' => optional($user->updated_at)->toISOString(),
        ];
    }
}
