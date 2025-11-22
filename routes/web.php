<?php

use Illuminate\Support\Facades\Route;

Route::middleware('auth')
    ->group(function () {
        Route::name('core.')
            ->prefix('core')
            ->group(function () {
                Route::view('users', 'coco-core::pages.users.index', [
                    // 'users' => User::all()
                ])->name('users');
            });

        Route::name('org.')
            ->prefix('org')
            ->group(function () {
                Route::view('settings', 'coco-core::pages.settings.index')->name('settings');
            });
    });
