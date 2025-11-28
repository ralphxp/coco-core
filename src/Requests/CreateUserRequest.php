<?php

namespace Codizium\CocoCore\Requests;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules;

class CreateUserRequest extends FormRequest
{
    public function rules()
    {
        return [
            'first_name' => 'required|string|max:255',
            'last_name' => 'required|string|max:255',
            'username' => 'nullable|string|lowercase|max:255|unique:' . User::class . ',username',
            'meta_info' => 'nullable|array',
            'phone' => 'nullable|string|max:100|unique:' . User::class . ',phone',
            'organization_id' => 'nullable|uuid',
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:' . User::class],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
            'roles' => 'required'
        ];
    }
}
