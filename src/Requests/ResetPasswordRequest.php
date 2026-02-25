<?php

namespace Codizium\Core\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ResetPasswordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'email' => 'required|email|lowercase',
            'password' => 'required|string|min:8|confirmed',
            'reset_token' => 'nullable|string|min:32',
        ];
    }
}

