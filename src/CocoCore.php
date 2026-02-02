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
            'auditor',
            'stakeholder',
            'supervisor',
            'head',
            'hrm',
            'accountant'
        ];

        try {
            // Check if roles table exists before seeding
            if (!Schema::hasTable('roles')) {
                \Log::warning('Roles table does not exist, skipping role seeding');
                return;
            }
            
            foreach ($roles as $role) {
                // Update existing roles with empty guard_name to use 'web' guard
                Role::where('name', $role)->where('guard_name', '')->update(['guard_name' => 'web']);
                
                Role::updateOrCreate([
                    'name' => $role,
                    'guard_name' => 'web',
                    
                ]);
            }
            \Log::info('Roles seeded successfully', ['roles_count' => count($roles)]);
        } catch (\Exception $e) {
            \Log::error('Failed to seed roles', ['error' => $e->getMessage()]);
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
