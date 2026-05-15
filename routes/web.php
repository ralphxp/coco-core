<?php

use Codizium\Core\Controllers\Web\AccessControlWebController;
use Codizium\Core\Controllers\Web\AuthWebController;
use Codizium\Core\Controllers\Web\CoreWebController;
use Codizium\Core\Controllers\Web\FeatureWebController;
use Codizium\Core\Controllers\Web\MemberWebController;
use Codizium\Core\Controllers\Web\OrganizationCreationController;
use Codizium\Core\Controllers\Web\ProfileController;
use Codizium\Core\Controllers\Settings\SystemUserController;
use Illuminate\Support\Facades\Route;

use Illimi\IllimiCore\Controllers\Edu\DashboardController;

$corePrefix = trim(config('coco.route_prefix', 'core'), '/');


Route::middleware(['auth', 'web'])
    ->group(function () {
        Route::view('/', 'home')->name('core.home');
        Route::get('/home', [DashboardController::class, 'index'])->name('home');

        Route::resource('me', ProfileController::class);
        Route::get('settings/users', [SystemUserController::class, 'index'])
            ->name('users.index');


    });

Route::name('core.auth.')
    ->prefix("{$corePrefix}/auth")
    ->middleware('guest')
    ->group(function () {
        Route::get('/login',fn()=>redirect('/login'))->name('login');
        Route::post('/login', [AuthWebController::class, 'login'])->name('login.submit');
        Route::get('/register', [AuthWebController::class, 'showRegister'])->name('register');
        Route::post('/register', [AuthWebController::class, 'register'])->name('register.submit');
        Route::get('/forgot-password', [AuthWebController::class, 'showForgotPassword'])->name('password.request');
        Route::post('/forgot-password', [AuthWebController::class, 'sendResetLink'])->name('password.email');
        Route::get('/reset-password/{token}', [AuthWebController::class, 'showResetPassword'])->name('password.reset');
        Route::post('/reset-password', [AuthWebController::class, 'resetPassword'])->name('password.update');
    });

Route::name('core.auth.')
    ->prefix("{$corePrefix}/auth")
    ->middleware('auth')
    ->group(function () {
        Route::get('/verify-email', [AuthWebController::class, 'showVerifyNotice'])->name('verification.notice');
        Route::post('/verify-email/resend', [AuthWebController::class, 'resendVerification'])->name('verification.send');
        Route::post('/sanctum/token', [AuthWebController::class, 'createSanctumToken'])->name('sanctum.token.create');
        Route::delete('/sanctum/token/current', [AuthWebController::class, 'revokeCurrentSanctumToken'])->name('sanctum.token.current.revoke');
        Route::post('/logout', [AuthWebController::class, 'logout'])->name('logout');
    });

// Organization Creation Routes (public)
Route::name('core.')
    ->prefix($corePrefix)
    ->group(function () {
        Route::view('/', 'codizium-core::pages.landing.saas')->name('landing');
        Route::get('/create', [OrganizationCreationController::class, 'index'])->name('create-organization');
        Route::post('/create', [OrganizationCreationController::class, 'store'])->name('store-organization');
    });

// \Core::seed_roles();
Route::middleware(['auth', 'throttle:codizium_core'])
    ->group(function () {
        Route::name('core.')
            ->prefix(trim(config('coco.route_prefix', 'core'), '/'))
            ->group(function () {
                Route::get('dashboard', [CoreWebController::class, 'index'])->name('index');
                Route::get('users', [CoreWebController::class, 'users'])->name('users');
                Route::get('access-control', [AccessControlWebController::class, 'index'])->name('access-control.index');
                Route::post('access-control/roles', [AccessControlWebController::class, 'storeRole'])->name('access-control.roles.store');
                Route::put('access-control/roles/permissions', [AccessControlWebController::class, 'syncRolePermissions'])->name('access-control.roles.permissions.sync');
                Route::delete('access-control/roles/{role}', [AccessControlWebController::class, 'destroyRole'])->name('access-control.roles.destroy');
                Route::post('access-control/permissions', [AccessControlWebController::class, 'storePermission'])->name('access-control.permissions.store');
                Route::delete('access-control/permissions/{permission}', [AccessControlWebController::class, 'destroyPermission'])->name('access-control.permissions.destroy');
                Route::put('access-control/users/roles', [AccessControlWebController::class, 'syncUserRoles'])->name('access-control.users.roles.sync');
                Route::put('access-control/users/permissions', [AccessControlWebController::class, 'syncUserPermissions'])->name('access-control.users.permissions.sync');

                Route::get('members', [MemberWebController::class, 'index'])->name('members');
                Route::get('members/{id}/profile', [MemberWebController::class, 'showMember'])->name('members.show');
                Route::post('members/{id}/profile/field', [MemberWebController::class, 'updateMemberProfileField'])->name('members.profile.field.update');
                Route::post('members/{id}/profile/avatar', [MemberWebController::class, 'uploadMemberAvatar'])->name('members.profile.avatar.upload');
                Route::put('members/{id}', [MemberWebController::class, 'update'])->name('members.update');
                Route::get('membership/requests', [MemberWebController::class, 'memberRequests'])->name('members.requests');
                Route::get('membership/requests/{id}/profile', [MemberWebController::class, 'showMemberRequest'])->name('members.requests.show');
                Route::post('membership/requests/{id}/profile/field', [MemberWebController::class, 'updateMemberRequestProfileField'])->name('members.requests.profile.field.update');
                Route::post('membership/requests/{id}/profile/avatar', [MemberWebController::class, 'uploadMemberRequestAvatar'])->name('members.requests.profile.avatar.upload');
                Route::post('membership/{id}/approve', [MemberWebController::class, 'approveMembership'])->name('members.requests.approve');
                Route::post('membership/{id}/reject', [MemberWebController::class, 'rejectMembership'])->name('members.requests.reject');

                Route::get('features', [FeatureWebController::class, 'index'])->name('features.index');
                Route::post('features/toggle', [FeatureWebController::class, 'toggle'])->name('features.toggle');
            });

        Route::name('org.')
            ->prefix('org')
            ->group(function () {
                Route::view('settings', 'codizium-core::pages.settings.index')->name('settings');
            });

        // Management Interface Routes
        Route::name('management.')
            ->prefix('management')
            ->group(function () {
            Route::view('/', 'codizium-core::pages.management.index')->name('index');
            Route::view('settings', 'codizium-core::pages.management.index')->name('settings');
            Route::view('artifacts', 'codizium-core::pages.management.index')->name('artifacts');
            Route::view('features', 'codizium-core::pages.management.index')->name('features');
            Route::view('admin', 'codizium-core::pages.management.index#admin')->name('admin');
            Route::view('analytics', 'codizium-core::pages.management.index')->name('analytics');
        });

        // Route::name('members')
        // ->group(function(){
    
        // });         
    });

include __DIR__ . '/websocket.php';
