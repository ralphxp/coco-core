<?php
namespace Codizium\Core\Controllers\Edu;

use Codizium\Core\Controllers\BaseController;
use Codizium\Core\Models\Organization;
use Illimi\Staff\Models\Staff;

class DashboardController extends BaseController
{

    public function index(Organization $org)
    {
        $user = user();

        if($user->hasAnyRole(['teacher'])) $user->staff =  $this->teacher($user);

        return view('codizium-core::dashboard.edu.home', ['user' => $user]);
    }

    protected function teacher($user)
    {
        $staff = Staff::where(['user_id' => $user->id])->firstOrFail();
        
        return $staff->load(['subjects', 'classes']);
    }

}