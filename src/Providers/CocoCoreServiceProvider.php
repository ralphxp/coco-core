<?php

namespace Codizium\CocoCore\Providers;

use Codizium\CocoCore\CocoCore;
use Illuminate\Support\ServiceProvider;

use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Role;

class CocoCoreServiceProvider extends ServiceProvider
{
    public function register()
    {
        $this->app->bind("coco-core", function () {
            return new CocoCore;
        });

        require_once __DIR__ . "/../Helpers/functions.php";
    }

    public function boot()
    {
        $this->loadRoutesFrom(__DIR__ . '/../../routes/web.php');
        $this->loadViewsFrom(__DIR__ . '/../../resources/views', 'coco-core');
        $this->loadMigrationsFrom(__DIR__ . '/../../database/migrations');

        $this->mergeConfigFrom(
            __DIR__ . '/../../config/coco.php',
            'coco'
        );

        $this->publishes([
            __DIR__ . '/../../config/coco.php' => config_path('coco.php'),
        ], 'coco-config');

        $this->seed_roles();
        $this->setFeatures();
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
            'examinar',
            'invigilator',
            'class-head',
            'hrm',
            'accountant'
        ];

        if (Schema::hasTable('roles')) {
            foreach ($roles as $role) {
                Role::createOrFirst([
                    'name' => $role
                ]);
            }
        }
    }

    public function setFeatures()
    {
        $features = [
            'finance',
            'pos',
            'inventory',
            'loan'
        ];
        
    }
}
