<?php

namespace Codizium\CocoCore;

use App\Models\User;
use Illuminate\Support\Facades\Route;

class CocoCore
{
    public function ping()
    {
        return "coco-core installed";
    }

    public function api()
    {
        Route::get("", [\Codizium\CocoCore\Controllers\API\AppApiController::class,"index"])->name("app");
        Route::get("/health", [\Codizium\CocoCore\Controllers\API\AppApiController::class, 'health'])->name('app-health');
        Route::prefix('auth')
        ->name('api')
        ->group(function () {
            Route::post('/register', [\Codizium\CocoCore\Controllers\API\AuthAPIController::class,'register'])->name('register');
            Route::post('/login', [\Codizium\CocoCore\Controllers\API\AuthAPIController::class,'login'])->name('login');
        });
    }
    public function api_routes()
    {
        Route::post('auth/logout', [\Codizium\CocoCore\Controllers\API\AuthAPIController::class,'logout'])->name('api.logout');
        Route::name('core-api.')
            ->prefix('core')
            ->group(function () {
                // api routes
                Route::resource('users', \Codizium\CocoCore\Controllers\API\UserAPIController::class)->except(['edit', 'create']);
                Route::post('lookup/username', [\Codizium\CocoCore\Controllers\API\UserAPIController::class, 'lookupUsername'])->name('username-lookup');

                // member routes
                Route::resource('members', \Codizium\CocoCore\Controllers\API\MemberAPIController::class)->except(['edit', 'create']);

                // organization route
                Route::resource('organizations', \Codizium\CocoCore\Controllers\API\OrganizationAPIController::class)->except('edit', 'creat');
            });
    }

    public function web_routes()
    {
        Route::name('core.')
            ->prefix('core')
            ->group(function () {
                Route::view( 'users', 'coco-core::pages.users.index', [
                    'users' => User::all()
                ])->name('users');
            });

        Route::name('org.')
            ->prefix('org')
            ->group(function () {
                Route::view('settings', 'coco-core::pages.settings.index')->name('settings');
            });
    }

    public function routes()
    {
        Route::name('core-public.')
            ->prefix('core')
            ->group(function () {});
    }
}
