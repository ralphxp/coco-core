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
            // Step 1: Basic Organization Information (nested structure from React form)
            'basicInfo.name' => 'required|string|max:255',
            'basicInfo.type' => 'nullable|string|max:100',
            'basicInfo.industry' => 'nullable|string|max:100',
            'basicInfo.description' => 'nullable|string|max:500',
            'basicInfo.has_existing_domain' => 'nullable|boolean',
            'basicInfo.website' => 'nullable|string|max:255',
            'basicInfo.app_url' => 'nullable|string|max:50',

            // Step 2: Contact Details (nested)
            'contactDetails.email' => 'required|email|max:255|unique:' . Organization::class . ',email',
            'contactDetails.phone' => 'required|string|max:50|unique:' . Organization::class . ',phone',
            'contactDetails.address' => 'nullable|string|max:255',
            'contactDetails.city' => 'nullable|string|max:100',
            'contactDetails.state' => 'nullable|string|max:100',
            'contactDetails.zip' => 'nullable|string|max:20',
            'contactDetails.country' => 'nullable|string|max:100',

            // Step 3: Administrator Account (nested)
            'adminInfo.first_name' => 'required|string|max:255',
            'adminInfo.last_name' => 'required|string|max:255',
            'adminInfo.username' => 'nullable|string|lowercase|max:255|unique:' . \App\Models\User::class . ',username',
            'adminInfo.phone' => 'nullable|string|max:100|unique:' . \App\Models\User::class . ',phone',
            'adminInfo.email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:' . \App\Models\User::class . ',email'],
            'adminInfo.password' => ['required', 'confirmed', Rules\Password::defaults()],
            'adminInfo.password_confirmation' => 'required_with:adminInfo.password',
        ];

        // Conditional validation based on has_existing_domain
        if ($this->boolean('basicInfo.has_existing_domain')) {
            $rules['basicInfo.website'] = 'required|string|max:255|regex:/^[a-zA-Z0-9][a-zA-Z0-9-]*\.[a-zA-Z]{2,}/|unique:' . Organization::class . ',website';
            $rules['basicInfo.app_url'] = 'nullable';
        } else {
            $rules['basicInfo.website'] = 'nullable';
            $rules['basicInfo.app_url'] = 'required|string|max:50|regex:/^[a-z][a-z0-9-]*$/';
        }

        return $rules;
    }

    public function messages()
    {
        return [
            // Organization messages
            'basicInfo.name.required' => 'Organization name is required',
            'basicInfo.website.required' => 'Domain is required',
            'basicInfo.website.regex' => 'Please enter a valid domain (e.g., example.com)',
            'basicInfo.website.unique' => 'This domain is already registered',
            'basicInfo.app_url.required' => 'App subdomain is required',
            'basicInfo.app_url.regex' => 'App subdomain must contain only lowercase letters, numbers, and hyphens',
            'basicInfo.app_url.max' => 'App subdomain must be less than 50 characters',

            // Contact messages
            'contactDetails.email.required' => 'Organization email is required',
            'contactDetails.email.email' => 'Please enter a valid email address',
            'contactDetails.email.unique' => 'This email is already registered',
            'contactDetails.phone.required' => 'Phone number is required',
            'contactDetails.phone.unique' => 'This phone number is already registered',

            // Admin user messages
            'adminInfo.first_name.required' => 'First name is required',
            'adminInfo.last_name.required' => 'Last name is required',
            'adminInfo.email.required' => 'Admin email is required',
            'adminInfo.email.unique' => 'This email is already registered',
            'adminInfo.password.required' => 'Password is required',
            'adminInfo.password.confirmed' => 'Passwords do not match',
        ];
    }
}
