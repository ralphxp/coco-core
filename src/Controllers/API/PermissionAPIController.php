<?php 
namespace Codizium\CocoCore\Controllers\API;

use Codizium\CocoCore\Controllers\BaseController;
use Codizium\CocoCore\Models\Organization;
use Illuminate\Http\Request;
use Codizium\CocoCore\Models\Permission;

class PermissionAPIController extends BaseController
{
    
    public function index(Organization $org)
    {
        return $this->response->success(Permission::all(), "Roles retrieved");
    }
    
    public function store(Organization $org, Request $request)  {
        $permission = Permission::create($request->input());
        return $this->response->success($permission->toArray(), "Permission created", 201);
    }

    public function update(Organization $org, Request $request, $id)
    {
        $permission = Permission::findOrFail($id);
        $permission->update($request->input());
        return $this->response->success($permission->toArray(), "Permission updated");
    }

    public function delete(Permission $permission)
    {
        $permission->delete();
        return $this->response->success(null, "Permission removed");
    }
}