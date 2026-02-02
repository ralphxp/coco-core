<?php

namespace Codizium\CocoCore\Requests;

use Codizium\CocoCore\Models\Organization;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules;

class CreateOrganizationRequest extends FormRequest
{
    public function authorize()
    {
        return true;
    }

    public function rules()
    {
        $rules = [
            // Step 1: Basic Organization Information
            'name' => 'required|string|max:255',
            'type' => 'nullable|string|max:100',
            'industry' => 'nullable|string|max:100',
            'description' => 'nullable|string|max:500',
            'has_existing_domain' => 'nullable|boolean',

            // Step 2: Contact Details
            'email' => 'required|email|max:255|unique:' . Organization::class . ',email',
            'phone' => 'required|string|max:50|unique:' . Organization::class . ',phone',
            'address' => 'nullable|string|max:255',
            'city' => 'nullable|string|max:100',
            'state' => 'nullable|string|max:100',
            'zip' => 'nullable|string|max:20',
            'country' => 'nullable|string|max:100',

            // Step 3: Administrator Account (following CreateUserRequest rules)
            'admin_first_name' => 'required|string|max:255',
            'admin_last_name' => 'required|string|max:255',
            'admin_username' => 'nullable|string|lowercase|max:255|unique:' . \App\Models\User::class . ',username',
            'admin_phone' => 'nullable|string|max:100|unique:' . \App\Models\User::class . ',phone',
            'admin_email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:' . \App\Models\User::class],
            'admin_password' => ['required', 'confirmed', Rules\Password::defaults()],
            'admin_password_confirmation' => 'required_with:admin_password',
        ];

        // Conditional validation based on has_existing_domain
        if ($this->boolean('has_existing_domain')) {
            $rules['website'] = 'required|string|max:255|regex:/^[a-zA-Z0-9][a-zA-Z0-9-]*\.[a-zA-Z]{2,}/|unique:' . Organization::class . ',website';
            $rules['app_url'] = 'nullable';
        } else {
            $rules['website'] = 'nullable';
            $rules['app_url'] = 'required|string|max:50|regex:/^[a-z][a-z0-9-]*$/';
        }

        return $rules;
    }

    public function messages()
    {
        return [
            // Organization messages
            'name.required' => 'Organization name is required',
            'website.required' => 'Domain is required',
            'website.regex' => 'Please enter a valid domain (e.g., example.com)',
            'website.unique' => 'This domain is already registered',
            'app_url.required' => 'App subdomain is required',
            'app_url.regex' => 'App subdomain must contain only lowercase letters, numbers, and hyphens',
            'app_url.max' => 'App subdomain must be less than 50 characters',
            'email.required' => 'Organization email is required',
            'email.email' => 'Please enter a valid email address',
            'email.unique' => 'This email is already registered',
            'phone.required' => 'Phone number is required',
            'phone.unique' => 'This phone number is already registered',

            // Admin user messages
            'admin_first_name.required' => 'First name is required',
            'admin_last_name.required' => 'Last name is required',
            'admin_email.required' => 'Admin email is required',
            'admin_email.unique' => 'This email is already registered',
            'admin_password.required' => 'Password is required',
            'admin_password.confirmed' => 'Passwords do not match',
        ];
    }
}
