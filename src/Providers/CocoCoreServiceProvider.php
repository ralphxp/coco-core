<?php

namespace Codizium\CocoCore\Providers;

use Codizium\CocoCore\CocoCore;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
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

        $this->loadViewsFrom(__DIR__ . '/../../resources/views', 'coco-core');
        $this->loadMigrationsFrom(__DIR__ . '/../../database/migrations');

        Route::middleware('web')
            ->group(function () {
                $this->loadRoutesFrom(__DIR__ . '/../../routes/web.php');
            });

        // Register API routes
        Route::prefix('api/'.config('coco.api_prefix', 'v1'))
            ->middleware('api')
            ->group(function () {
                $this->loadRoutesFrom(__DIR__ . '/../../routes/api.php');
            });

        $this->mergeConfigFrom(
            __DIR__ . '/../../config/coco.php',
            'coco'
        );

        $this->publishes([
            __DIR__ . '/../../config/coco.php' => config_path('coco.php'),
        ], 'coco-config');

        // ❌ DON'T seed roles during boot - it queries the database!
        // $this->seed_roles();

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
            'auditor',
            'stakeholder',
            'supervisor',
            'examinar',
            'invigilator',
            'class-head',
            'hrm',
            'accountant'
        ];

        // Check if we have a database connection set up
        try {
            if (!Schema::hasTable('roles')) {
                \Log::warning('Roles table does not exist, skipping role seeding');
                return;
            }

            foreach ($roles as $role) {
                Role::createOrFirst([
                    'name' => $role,
                    'guard_name' => 'web' // Add guard name
                ]);
            }

            \Log::info('Roles seeded successfully');
        } catch (\Exception $e) {
            \Log::warning('Could not seed roles: ' . $e->getMessage());
            // Don't throw - this is non-critical during boot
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

        config(['coco.available_features' => $features]);
    }
}
