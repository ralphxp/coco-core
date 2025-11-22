<?php

use Illuminate\Support\Facades\Route;

Route::middleware('guest')
    ->group(function () {
        // auth routes
        Route::get("/", [\Codizium\CocoCore\Controllers\API\AppApiController::class, "index"])->name("app");
        Route::get("/health", [\Codizium\CocoCore\Controllers\API\AppApiController::class, 'health'])->name('app-health');
        Route::prefix('auth')
            ->name('api')
            ->group(function () {
                Route::post('/register', [\Codizium\CocoCore\Controllers\API\AuthAPIController::class, 'register'])->name('register');
                Route::post('/login', [\Codizium\CocoCore\Controllers\API\AuthAPIController::class, 'login'])->name('login');
            });
        // Route::prefix('core')
        // ->name('core-api.')
        // ->group(function () {
        Route::resource('organizations', \Codizium\CocoCore\Controllers\API\OrganizationAPIController::class)->except(['create', 'edit', 'update', 'destroy', 'index']);
        // });
    });



Route::middleware('auth:sanctum')
    ->group(function () {
        Route::post('auth/logout', [\Codizium\CocoCore\Controllers\API\AuthAPIController::class, 'logout'])->name('api.logout');
        Route::name('core-api.')
            ->prefix('core')
            ->group(function () {
                // api routes
                Route::resource('users', \Codizium\CocoCore\Controllers\API\UserAPIController::class)->except(['edit', 'create']);
                Route::post('lookup/username', [\Codizium\CocoCore\Controllers\API\UserAPIController::class, 'lookupUsername'])->name('username-lookup');

                // member routes
                Route::resource('members', \Codizium\CocoCore\Controllers\API\MemberAPIController::class)->except(['edit', 'create']);

                // organization route
                Route::resource('organizations', \Codizium\CocoCore\Controllers\API\OrganizationAPIController::class)->except('edit', 'create');
                Route::resource('artifacts', \Codizium\CocoCore\Controllers\API\ArtifactAPIController::class)->except(['edit', 'create']);
                Route::resource('features', \Codizium\CocoCore\Controllers\API\FeatureAPIController::class)->except(['edit', 'create']);
                Route::resource('attachments', \Codizium\CocoCore\Controllers\API\AttachmentAPIController::class)->except(['edit', 'create']);
            });
    });
