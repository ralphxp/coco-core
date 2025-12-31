<?php 
namespace Codizium\CocoCore\Controllers\API;

use Codizium\CocoCore\Controllers\BaseController;
use Codizium\CocoCore\Models\Organization;
use Illuminate\Http\Request;
use Codizium\CocoCore\Models\Role;

class RoleAPIController extends BaseController
{
    
    public function index(Organization $org)
    {
        return $this->response->success(Role::all(), "Roles retrieved");
    }
    
    public function store(Organization $org, Request $request)  {
        $role = Role::create($request->input());
        return $this->response->success($role->toArray(), "Role created", 201);
    }

    public function update(Organization $org, Request $request, $id)
    {
        $role = Role::findOrFail($id);
        $role->update($request->input());
        return $this->response->success($role->toArray(), "Role updated");
    }

    public function delete(Role $role)
    {
        $role->delete();
        return $this->response->success(null, "Role removed");
    }

    public function getPermissions(Role $role)
    {
        $permissions = $role->permissions;
        return $this->response->success($permissions, "Permissions retrieved");
    }
}