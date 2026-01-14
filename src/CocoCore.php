<?php

namespace Codizium\CocoCore;

use App\Models\User;
use Codizium\CocoCore\Models\Organization;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Role;

class CocoCore
{
    public function ping()
    {
        return "coco-core installed";
    }

    public function migrationPath(): string
    {
        return dirname(__DIR__) . DIRECTORY_SEPARATOR . 'database' . DIRECTORY_SEPARATOR . 'migrations';
    }


    public function routes()
    {
        Route::name('core-public.')
            ->prefix('core')
            ->group(function () {});
    }

    public function seed_roles( $org = null)
    {
        $roles = [
            'super-admin',
            'organization-admin',
            'admin',
            'cashier',
            'member',
            'cashier',
            'auditor',
            'stakeholder',
            'supervisor',
            'head',
            'hrm',
            'accountant'
        ];

        if (Schema::hasTable('roles')) {
            foreach ($roles as $role) {
                Role::createOrFirst([
                    'name' => $role,
                    'guard_name' => 'web',
                    
                ], ['organization_id' => $org?->id ?? null]);
            }
        }
    }

    public function org_settings()
    {
        return [
            'cr_org_allow_inapp_member_sinup'=> false,
            'cr_org_allow_devidence_balance'=> true,
            'cr_org_allow_loans_application'=> false,
            'cr_org_allow_multiple_loan_applications'=> false,
            'cr_org_allow_mfa_inapp' => false,

        ];
    }
}
