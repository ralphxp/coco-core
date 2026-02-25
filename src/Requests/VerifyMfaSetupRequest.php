<?php

namespace Codizium\Core\Requests;

use Illuminate\Foundation\Http\FormRequest;

class VerifyMfaSetupRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'code' => 'required|string|min:4|max:10',
        ];
    }
}

