<?php

namespace Codizium\CocoCore\Requests;

use Illuminate\Foundation\Http\FormRequest;
use App\Models\User;

class CreateMemberRequest extends FormRequest
{
    public function authorize()
    {
        return true;
    }

    public function rules()
    {
        return [
            'user_id' => 'nullable|uuid|string|exists:' . User::class . ',id',
            'first_name' => 'required|string|max:255',
            'last_name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email,' . ($this->user_id ?? '') . ',id',
            'phone_number' => 'required|string|max:36|unique:users,phone,' . ($this->user_id ?? '') . ',id',
            'date_of_birth' => 'nullable|date|max:255',
            'national_id_number' => 'nullable|string|max:255',
            'address' => 'nullable|string|max:255',
            'city' => 'nullable|string|max:255',
            'state' => 'nullable|string|max:255',
            'country' => 'nullable|string|max:255',
            'status'  => 'nullable|string|max:255',
        ];
    }
}
