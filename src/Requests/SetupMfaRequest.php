<?php

namespace Codizium\Core\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SetupMfaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'method' => 'required|string|in:totp,sms,email',
        ];
    }
}

