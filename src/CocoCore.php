<?php

namespace Codizium\CocoCore;

use App\Models\User;
use Codizium\CocoCore\Middleware\EnsureAccountIsActive;
use Codizium\CocoCore\Middlewares\OrganizationMiddleware;
use Illuminate\Support\Facades\Route;

class CocoCore
{
    public function ping()
    {
        return "coco-core installed";
    }

    public function api_routes()
    {
        Route::name('core-api.')
            ->prefix('core')
            ->group(function () {
                // api routes
                Route::resource('users', \Codizium\CocoCore\Controllers\API\UserAPIController::class)->except(['edit', 'create']);
                Route::post('lookup/username', [\Codizium\CocoCore\Controllers\API\UserAPIController::class, 'lookupUsername'])->name('username-lookup');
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
