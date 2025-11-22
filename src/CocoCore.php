<?php

namespace Codizium\CocoCore;

use App\Models\User;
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

    public function seed_roles()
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
                    'guard_name' => 'web'
                ]);
            }
        }
    }
}
