<?php

use Codizium\CocoCore\CocoCore;
use Codizium\CocoCore\Controllers\Web\MemberWebController;
use Codizium\CocoCore\Controllers\Web\OrganizationCreationController;
use Illuminate\Support\Facades\Route;

// Organization Creation Routes (public)
Route::name('core.')
    ->prefix('core')
    ->group(function () {
        Route::get('/create', [OrganizationCreationController::class, 'index'])->name('create-organization');
        Route::post('/create', [OrganizationCreationController::class, 'store'])->name('store-organization');
    });

// \CocoCore::seed_roles();
Route::middleware(['auth', 'throttle:codizium_core'])
    ->group(function () {
        Route::name('core.')
            ->prefix('core')
            ->group(function () {
                Route::view('users', 'coco-core::pages.users.index', [
                    // 'users' => User::all()
                ])->name('users');

                Route::resource('members', MemberWebController::class);
                Route::get('membership/requests', [MemberWebController::class, 'memberRequests'])->name('members.requests');
                Route::post('membership/{id}', [MemberWebController::class, 'approveMembership'])->name('members.requests.approve');
                Route::post('membership/{id}', [MemberWebController::class, 'rejectMembership'])->name('members.requests.reject');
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

        // Route::name('members')
        // ->group(function(){

        // });         
    });

include __DIR__.'/websocket.php';