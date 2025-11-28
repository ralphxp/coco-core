<?php

use Illuminate\Support\Facades\Route;

Route::middleware(['auth','throttle:codizium_core'])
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

        // Management Interface Routes
        Route::name('management.')
            ->prefix('management')
            ->group(function () {
                Route::view('/', 'coco-core::pages.management.index')->name('index');
                Route::view('settings', 'coco-core::pages.management.index')->name('settings');
                Route::view('artifacts', 'coco-core::pages.management.index')->name('artifacts');
                Route::view('features', 'coco-core::pages.management.index')->name('features');
                Route::view('admin', 'coco-core::pages.management.index#admin')->name('admin');
                Route::view('analytics', 'coco-core::pages.management.index')->name('analytics');
            });
    });
