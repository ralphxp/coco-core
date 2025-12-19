<?php

namespace Codizium\CocoCore\Controllers\API;

use App\Models\User;
use Codizium\CocoCore\Controllers\BaseController;
use Codizium\CocoCore\Helpers\CoreJsonResponse;
use Codizium\CocoCore\Models\Organization;
use Codizium\CocoCore\Enums\ResponseStatus;
use Codizium\CocoCore\Requests\CreateUserRequest;
use Codizium\CocoCore\Resources\UserResource;
use Codizium\CocoCore\Services\MemberService;
use Illuminate\Database\Eloquent\Attributes\UseResource;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class UserAPIController extends BaseController
{
    protected CoreJsonResponse $response;

    public function __construct()
    {
        parent::__construct();
        $this->response = new CoreJsonResponse(null, request());
    }

    public function index(Organization $org, Request $request)
    {
        $users = $org->users;

        return $this->response->success(UserResource::collection($users)->toArray($request), 'Users retrieved successfully');
    }

    public function store(Organization $organization, MemberService $memberService, CreateUserRequest $request): JsonResponse
    {
        try {
            $user = User::create([
                ...$request->validated(),
                'name' => $request->first_name . ' ' . $request->last_name,
                'organization_id' => $organization->id
            ]);

            if ($request->hasFile('avatar')) {
                $user->attach($request->file('avatar'), 'profile-icon');
            }

            $user->assignRole($request->roles);

            if($request->roles == 'member')
            {
                $memberService->create($request->input());
            }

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

    public function update(Organization $organization, Request $request, $id): JsonResponse
    {
        try {
            $user = User::findOrFail($id);

            if ($request->hasFile('avatar')) {
                $user->attach($request->file('avatar'), 'profile-icon');
            }

            if ($request->password) {
                $user->update([
                    'password' => bcrypt($request->password)
                ]);
            }

            $user->update([
                ...$request->only(['first_name', 'last_name', 'username', 'email', 'phone']),
                'name' => $request->first_name . ' ' . $request->last_name,
            ]);

            // $user->removeRole($user->roles->pluck('name')->toArray());
            $user->assignRole($request->roles);

            return $this->response->success(
                $user,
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

    public function destroy($id): JsonResponse
    {
        try {
            $user = User::findOrFail($id);
            $user->deleteOrFail();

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
    public function show(Organization $organization, $id): JsonResponse
    {
        try {
            $user = User::where('organization_id', $organization->id)->findOrFail($id);

            return $this->response->success(
                $user,
                'User retrieved successfully'
            );
        } catch (\Exception $e) {
            return $this->response->notFound('User not found');
        }
    }

    /**
     * List users with pagination
     */
    public function list(Organization $organization, Request $request): JsonResponse
    {
        try {
            $perPage = $request->get('per_page', 15);
            $users = User::where('organization_id', $organization->id)->paginate($perPage);

            return $this->response->success(
                $users,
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
}
