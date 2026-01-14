<?php 
namespace Codizium\CocoCore\Requests;

use Codizium\CocoCore\Models\Organization;
use Illuminate\Foundation\Http\FormRequest;

class CreateOrganizationRequest extends FormRequest
{
    public function authorize()
    {
        return true;
    }

    public function rules()
    {
        return [
            'type' => 'nullable|string|max:36',
            'name'=> 'required|string|max:255',
            'phone'=> 'required|string|max:36|unique:'.Organization::class.',phone',
            'email'=> 'required|email|max:36|unique:'.Organization::class.',email',
            'rc_number'=> 'required|string|max:30|unique:'.Organization::class.',rc_number',
            'firs_tin'=> 'required|string|max:30|unique:'.Organization::class.',firs_tin',
            'address' => 'nullable|string|max:255',
            'city' => 'nullable|string|max:255',
            'state' => 'nullable|string|max:255',
            'zip' => 'nullable|string|max:36',
            'website' => 'required|url|max:255|unique:'.Organization::class.',website',
            'database_connection' => 'required|bool',
            'meta_data' => 'array',
            'meta_data.database_name'=> 'nullable|string|max:255|unique:'.Organization::class.',meta_data->database_name',
            // 'meta_data.*'=> 'required',
            'description' => 'nullable|string|max:500',
            // admin user info
            'admin_email' => 'required|email|max:255|unique:'.\App\Models\User::class.',email',
            'admin_first_name' => 'required|string|max:255',
            'admin_last_name' => 'nullable|string|max:255',
            'admin_password' => 'required|string|min:6',
        ];

    }
}