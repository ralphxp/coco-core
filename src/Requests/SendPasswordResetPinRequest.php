<?php

namespace Codizium\Core\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SendPasswordResetPinRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'email' => 'required|email|lowercase',
        ];
    }
}

