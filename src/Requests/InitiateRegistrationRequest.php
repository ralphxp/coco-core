<?php

namespace Codizium\Core\Requests;

use Codizium\Core\Models\User;
use Illuminate\Foundation\Http\FormRequest;

class InitiateRegistrationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'email' => 'required|email|lowercase|unique:' . User::class . ',email',
        ];
    }
}

