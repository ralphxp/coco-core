<?php

namespace Codizium\CocoCore\Controllers\API;

use App\Http\Requests\Auth\LoginRequest;
use App\Models\User;
use Codizium\CocoCore\Controllers\BaseController;
use Codizium\CocoCore\Requests\CreateUserRequest;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;

class AuthAPIController extends BaseController
{


    public function register_user(CreateUserRequest $request)
    {
        $user = User::create([
            ...$request->all(),
            'name' => "{$request->get('first_name')} {$request->get('last_name')}"
        ]);

        if ($request->hasFile('avatar')) {
            $user->attach($request->file('avatar'), 'avatar');
        }

        $user->assignRole($request->input("role"));

        $user->createToken('auth');
        event(new Registered($user));

        return $this->sendResponse($user, 'User created successfully');
    }

    public function login(LoginRequest $request)
    {
        $fields = $request->validated();

        $user = User::where('email', $fields['email'])->first();

        if (!$user || !Hash::check($fields['password'], $user->password)) {
            return $this->sendError('Bad credentials', 400);
        }

        $token = $user->createToken('usertoken')->plainTextToken;

        return $this->sendResponse([
            'user' => $user,
            'token' => $token,
        ], 'success');
    }

    public function logout(Request $request)
    {
        $request->user()->tokens()->delete();

        return $this->sendSuccess('Logged out');
    }
}
