<?php

use Codizium\CocoCore\Helpers\CoreJsonResponse;
use Illuminate\Support\Facades\Route;

Route::middleware(['throttle:codizium_core', 'guest'])
    ->group(function () {
        // auth routes
        Route::get("/", [\Codizium\CocoCore\Controllers\API\AppApiController::class, "index"])->name("app");
        Route::get("/health", [\Codizium\CocoCore\Controllers\API\AppApiController::class, 'health'])->name('app-health');
        Route::prefix('auth')
            ->name('api')
            ->group(function () {
                Route::post('/register', [\Codizium\CocoCore\Controllers\API\AuthAPIController::class, 'register'])->name('register');
                Route::post('/login', [\Codizium\CocoCore\Controllers\API\AuthAPIController::class, 'login'])->name('login');
                Route::get('/csrf-token', [\Codizium\CocoCore\Controllers\API\AuthAPIController::class, 'csrfToken'])->name('csrf-token');
            });
        // Route::prefix('core')
        // ->name('core-api.')
        // ->group(function () {
        Route::resource('organizations', \Codizium\CocoCore\Controllers\API\OrganizationAPIController::class)->except(['create', 'edit', 'update', 'destroy', 'index']);
        // });
    });

Route::prefix('core')
    ->middleware([
        'kyc.verified',
        'guest',
        'rbac',
        'request.validate',
        'xss.protect',
        'sql.prevent',
        'activity.detect',
        'security.log',
        'request.log',
        'exception.log',
        // 'throttle:codizium_core',
    ])
    ->group(function () {
        // app settings route
        Route::prefix('settings')->name('settings.')->group(function () {
            Route::get('/', [\Codizium\CocoCore\Controllers\API\AppSettingsAPIController::class, 'index'])->name('index');
            Route::get('{setting}', [\Codizium\CocoCore\Controllers\API\AppSettingsAPIController::class, 'show'])->name('show');
            Route::put('/', [\Codizium\CocoCore\Controllers\API\AppSettingsAPIController::class, 'update'])->name('update');
            Route::patch('{setting}/reset', [\Codizium\CocoCore\Controllers\API\AppSettingsAPIController::class, 'reset'])->name('reset');
        });
    });

Route::middleware(['auth:sanctum'])
    ->group(function () {
        Route::post('auth/logout', [\Codizium\CocoCore\Controllers\API\AuthAPIController::class, 'logout'])->name('api.logout');
        Route::post('auth/refresh', [\Codizium\CocoCore\Controllers\API\AuthAPIController::class, 'refresh'])->name('api.refresh');
        Route::name('core-api.')
            ->prefix('core')
            ->middleware([
                'kyc.verified',
                'rbac',
                'request.validate',
                'xss.protect',
                'sql.prevent',
                'activity.detect',
                'security.log',
                'request.log',
                'exception.log',
                // 'throttle:codizium_core',
            ])
            ->group(function () {
                // api routes
                Route::resource('users', \Codizium\CocoCore\Controllers\API\UserAPIController::class)->except(['edit', 'create']);
                Route::post('lookup/username', [\Codizium\CocoCore\Controllers\API\UserAPIController::class, 'lookupUsername'])->name('username-lookup');

                // member routes
                Route::resource('members', \Codizium\CocoCore\Controllers\API\MemberAPIController::class)->except(['edit', 'create']);

                // KYC routes
                Route::prefix('members/{org}/kyc')->name('members.kyc.')->group(function () {
                    Route::post('/submit', [\Codizium\CocoCore\Controllers\API\MemberAPIController::class, 'submitKyc'])->name('submit');
                    Route::post('/update', [\Codizium\CocoCore\Controllers\API\MemberAPIController::class, 'updateKyc'])->name('update');
                    Route::get('/status', [\Codizium\CocoCore\Controllers\API\MemberAPIController::class, 'getKycStatus'])->name('status');
                    Route::post('/verify/{memberId}', [\Codizium\CocoCore\Controllers\API\MemberAPIController::class, 'verifyKyc'])->name('verify');
                });

                // organization route
                Route::resource('organizations', \Codizium\CocoCore\Controllers\API\OrganizationAPIController::class)->except('edit', 'create');
                Route::resource('artifacts', \Codizium\CocoCore\Controllers\API\ArtifactAPIController::class)->except(['edit', 'create']);
                Route::resource('features', \Codizium\CocoCore\Controllers\API\FeatureAPIController::class)->except(['edit', 'create']);
                Route::resource('attachments', \Codizium\CocoCore\Controllers\API\AttachmentAPIController::class)->except(['edit', 'create']);



                // Management Interface Routes
                Route::prefix('management')->name('management.')->group(function () {
                    Route::get('dashboard', [\Codizium\CocoCore\Controllers\ManagementController::class, 'dashboard'])->name('dashboard');
                    Route::get('navigation', [\Codizium\CocoCore\Controllers\ManagementController::class, 'getNavigation'])->name('navigation');
                    Route::get('system-health', [\Codizium\CocoCore\Controllers\ManagementController::class, 'systemHealth'])->name('system-health');
                    Route::get('activities', [\Codizium\CocoCore\Controllers\ManagementController::class, 'getRecentActivities'])->name('activities');
                    Route::post('export-configuration', [\Codizium\CocoCore\Controllers\ManagementController::class, 'exportConfiguration'])->name('export-configuration');
                    Route::post('import-configuration', [\Codizium\CocoCore\Controllers\ManagementController::class, 'importConfiguration'])->name('import-configuration');

                    // Settings Management
                    Route::prefix('settings')->name('settings.')->group(function () {
                        Route::get('app-settings', function (CoreJsonResponse $res) {
                            return $res->success(\CocoCore::org_settings(), 'App settings');
                        });
                        // Route::get('profile', [App\Http\Controllers\Management\SettingsController::class, 'getProfile'])->name('profile');
                        // Route::put('profile', [App\Http\Controllers\Management\SettingsController::class, 'updateProfile'])->name('profile.update');
                        // Route::get('users', [App\Http\Controllers\Management\SettingsController::class, 'getUsers'])->name('users');
                        // Route::post('users', [App\Http\Controllers\Management\SettingsController::class, 'createUser'])->name('users.create');
                        // Route::put('users/{user}', [App\Http\Controllers\Management\SettingsController::class, 'updateUser'])->name('users.update');
                        // Route::get('api-keys', [App\Http\Controllers\Management\SettingsController::class, 'getApiKeys'])->name('api-keys');
                        // Route::post('api-keys', [App\Http\Controllers\Management\SettingsController::class, 'createApiKey'])->name('api-keys.create');
                        // Route::delete('api-keys/{apiKey}', [App\Http\Controllers\Management\SettingsController::class, 'revokeApiKey'])->name('api-keys.revoke');
                        // Route::get('security', [App\Http\Controllers\Management\SettingsController::class, 'getSecurity'])->name('security');
                        // Route::put('security', [App\Http\Controllers\Management\SettingsController::class, 'updateSecurity'])->name('security.update');
                    });

                    // Artifacts Management
                    Route::prefix('artifacts')->name('artifacts.')->group(function () {
                        // Route::get('/', [App\Http\Controllers\Management\ArtifactsController::class, 'index'])->name('index');
                        // Route::post('upload', [App\Http\Controllers\Management\ArtifactsController::class, 'upload'])->name('upload');
                        // Route::get('{artifact}', [App\Http\Controllers\Management\ArtifactsController::class, 'show'])->name('show');
                        // Route::put('{artifact}', [App\Http\Controllers\Management\ArtifactsController::class, 'update'])->name('update');
                        // Route::delete('{artifact}', [App\Http\Controllers\Management\ArtifactsController::class, 'destroy'])->name('destroy');
                        // Route::post('bulk', [App\Http\Controllers\Management\ArtifactsController::class, 'bulkOperation'])->name('bulk');
                    });

                    // Features Management
                    Route::prefix('features')->name('features.')->group(function () {
                        // Route::get('/', [App\Http\Controllers\Management\FeaturesController::class, 'index'])->name('index');
                        // Route::post('/', [App\Http\Controllers\Management\FeaturesController::class, 'store'])->name('store');
                        // Route::get('{feature}', [App\Http\Controllers\Management\FeaturesController::class, 'show'])->name('show');
                        // Route::put('{feature}', [App\Http\Controllers\Management\FeaturesController::class, 'update'])->name('update');
                        // Route::delete('{feature}', [App\Http\Controllers\Management\FeaturesController::class, 'destroy'])->name('destroy');
                        // Route::post('{feature}/toggle', [App\Http\Controllers\Management\FeaturesController::class, 'toggle'])->name('toggle');
                    });

                    // Admin Management
                    Route::prefix('admin')->name('admin.')->group(function () {
                        // Route::get('audit', [App\Http\Controllers\Management\AdminController::class, 'getAuditLogs'])->name('audit');
                        // Route::get('health', [App\Http\Controllers\Management\AdminController::class, 'getSystemHealth'])->name('health');
                        // Route::get('backup', [App\Http\Controllers\Management\AdminController::class, 'getBackups'])->name('backup');
                        // Route::post('backup', [App\Http\Controllers\Management\AdminController::class, 'createBackup'])->name('backup.create');
                        // Route::get('monitoring', [App\Http\Controllers\Management\AdminController::class, 'getMonitoring'])->name('monitoring');
                    });

                    // Analytics Management
                    Route::prefix('analytics')->name('analytics.')->group(function () {
                        // Route::get('usage', [App\Http\Controllers\Management\AnalyticsController::class, 'getUsage'])->name('usage');
                        // Route::get('performance', [App\Http\Controllers\Management\AnalyticsController::class, 'getPerformance'])->name('performance');
                        // Route::get('reports', [App\Http\Controllers\Management\AnalyticsController::class, 'getReports'])->name('reports');
                        // Route::post('export', [App\Http\Controllers\Management\AnalyticsController::class, 'exportData'])->name('export');
                    });
                });
            });
    });
