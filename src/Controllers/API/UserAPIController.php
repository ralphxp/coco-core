<?php

namespace Codizium\CocoCore\Controllers\API;

use App\Models\User;
use Codizium\CocoCore\Controllers\BaseController;
use Codizium\CocoCore\Models\Organization;
use Codizium\CocoCore\Requests\CreateUserRequest;
use Illuminate\Http\Request;

class UserAPIController extends BaseController
{

    public function index() {}

    public function store(Organization $organization, CreateUserRequest $request)
    {
        $user = User::create([
            ...$request->validated(),
            'name' => $request->first_name . ' ' . $request->last_name,
            'organization_id' => $organization->id
        ]);

        if ($request->hasFile('avatar')) {
            $user->attach($request->file('avatar'), 'profile-icon');
        }

        $user->assignRole($request->roles);

        return $this->sendResponse($user->toArray(), 'User created successfully.');
    }

    public function update(Organization $organization, Request $request, $id)
    {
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

        $user->removeRole($user->roles->pluck('name')->toArray());
        $user->assignRole($request->roles);

        return $this->sendSuccess('User updated successfully');
    }

    public function destroy($id)
    {
        $user = User::findOrFail($id);
        $user->deleteOrFail();

        return $this->sendSuccess('User account deleted');
    }

    public function lookupUsername(Request $request)
    {
        $user = User::where('username', 'like', '%' . $request->username . '%')->get()->first();

        if (!$user) {
            return $this->sendSuccess('ok');
        }

        return $this->sendError('username taken');
    }
}
