<?php

use Codizium\Core\Controllers\API\AuthAPIController;
use Codizium\Core\Controllers\API\ReferralAPIController;
use Codizium\Core\Controllers\API\PermissionAPIController;
use Codizium\Core\Controllers\API\RoleAPIController;
// use Codizium\Core\Http\Controllers\Api\AuthController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
*/

// Public routes
Route::prefix('')->group(function () {
    // Auth routes
    Route::post('/auth/register', [AuthAPIController::class, 'register']);
    Route::post('/auth/login', [AuthAPIController::class, 'login']);
    Route::post('/auth/send-otp', [AuthAPIController::class, 'sendOtp']);
    Route::post('/auth/verify-otp', [AuthAPIController::class, 'verifyOtp']);
    Route::get('/auth/csrf-token', [AuthAPIController::class, 'csrfToken']);
    
    // Password reset routes
    Route::post('/auth/password-reset/send-pin', [AuthAPIController::class, 'sendPasswordResetPin']);
    Route::post('/auth/password-reset/verify-pin', [AuthAPIController::class, 'verifyPasswordResetPin']);
    Route::post('/auth/password-reset/reset', [AuthAPIController::class, 'resetPassword']);
    
    // Registration flow routes
    Route::post('/auth/initiate-registration', [AuthAPIController::class, 'initiateRegistration']);
    Route::post('/auth/verify-registration-otp', [AuthAPIController::class, 'verifyRegistrationOtp']);
    Route::post('/auth/complete-registration', [AuthAPIController::class, 'completeRegistration']);
    
    // Health check
    Route::get('/health', function () {
        return response()->json([
            'status' => 'ok',
            'service' => 'codizium core',
            'version' => '1.0.0'
        ]);
    });

    // Referral routes (public)
    Route::post('/referral/validate', [ReferralAPIController::class, 'validate']);
    Route::post('/referral/apply', [ReferralAPIController::class, 'apply']);

    // Check app URL availability (for organization creation)
    Route::post('/organizations/check-app-url', [\Codizium\Core\Controllers\API\OrganizationAPIController::class, 'checkAppUrlAvailability']);
});




Route::middleware(['auth:sanctum'])
    ->group(function () {
        Route::post('/device-token', [AuthAPIController::class, 'updateDeviceToken']);
        Route::post('auth/logout', [\Codizium\Core\Controllers\API\AuthAPIController::class, 'logout'])->name('api.logout');
        Route::post('auth/refresh', [\Codizium\Core\Controllers\API\AuthAPIController::class, 'refresh'])->name('api.refresh');
        Route::get('auth/me', [\Codizium\Core\Controllers\API\AuthAPIController::class, 'me'])->name('api.me');
        Route::post('broadcasting/auth', [\Codizium\Core\Controllers\API\AuthAPIController::class, 'broadcastAuth'])->name('api.broadcasting.auth');
        Route::post('push-tokens', [\Codizium\Core\Controllers\API\PushTokenAPIController::class, 'store'])->name('api.push-tokens.store');
        
        // Referral routes (protected)
        Route::get('/referral/code', [ReferralAPIController::class, 'getReferralCode']);
        Route::get('/referral/stats', [ReferralAPIController::class, 'getStats']);
        Route::get('/referrals', [ReferralAPIController::class, 'index']);
        Route::post('/referral/complete', [ReferralAPIController::class, 'complete']);
        
        // MFA routes
        Route::prefix('auth/mfa')->name('auth.mfa.')->group(function () {
            Route::get('/status', [AuthAPIController::class, 'getMFAStatus'])->name('status');
            Route::post('/setup', [AuthAPIController::class, 'setupMFA'])->name('setup');
            Route::post('/verify', [AuthAPIController::class, 'verifyMFASetup'])->name('verify');
            Route::post('/disable', [AuthAPIController::class, 'disableMFA'])->name('disable');
        });
        
        // Session management routes
        Route::prefix('auth/sessions')->name('auth.sessions.')->group(function () {
            Route::get('/', [AuthAPIController::class, 'getSessions'])->name('list');
            Route::delete('/{sessionId}', [AuthAPIController::class, 'terminateSession'])->name('terminate');
            Route::delete('/', [AuthAPIController::class, 'terminateOtherSessions'])->name('terminate-others');
        });
        
        // Security routes
        Route::prefix('auth/security')->name('auth.security.')->group(function () {
            Route::get('/activity', [AuthAPIController::class, 'getSecurityActivity'])->name('activity');
            Route::get('/lockout-status', [AuthAPIController::class, 'getLockoutStatus'])->name('lockout-status');
        });
        Route::name('core-api.')
            ->prefix('core')
            ->middleware([
                // 'kyc.verified',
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
                Route::apiResource('users', \Codizium\Core\Controllers\API\UserAPIController::class);
                Route::apiResource('settings/users', \Codizium\Core\Controllers\API\Settings\SystemUserApiController::class)
                    ->withoutMiddleware('auth:sanctum')
                    ->middleware(['auth', 'rbac:admin|organization-admin', 'throttle:60,1']);
                Route::post('settings/roles', [\Codizium\Core\Controllers\API\Settings\SystemUserApiController::class, 'storeRole'])
                    ->withoutMiddleware('auth:sanctum')
                    ->middleware(['auth', 'rbac:admin|organization-admin', 'throttle:30,1']);
                Route::post('settings/permissions', [\Codizium\Core\Controllers\API\Settings\SystemUserApiController::class, 'storePermission'])
                    ->withoutMiddleware('auth:sanctum')
                    ->middleware(['auth', 'rbac:admin|organization-admin', 'throttle:30,1']);
                Route::post('lookup/username', [\Codizium\Core\Controllers\API\UserAPIController::class, 'lookupUsername'])->name('username-lookup');


                // member routes
                Route::get('members', [\Codizium\Core\Controllers\API\MemberAPIController::class, 'organizationMembers'])->name('members.organization');
        Route::put('members/my-profile', [\Codizium\Core\Controllers\API\MemberAPIController::class, 'updateMyProfile'])->name('members.my-profile.update');
                Route::get('members/{org}', [\Codizium\Core\Controllers\API\MemberAPIController::class, 'index'])->name('members.index');
                // Route::resource('members', \Codizium\Core\Controllers\API\MemberAPIController::class)->except(['edit', 'create']);

                // Roles
                Route::apiResource('roles', RoleAPIController::class)->except(['show']);
                Route::get('roles/{role}/permissions', [RoleAPIController::class, 'getPermissions']);
                Route::apiResource('permissions', PermissionAPIController::class)->except(['show']);

                // KYC routes
                Route::prefix('members/{org}/kyc')->name('members.kyc.')->group(function () {
                    Route::post('/submit', [\Codizium\Core\Controllers\API\MemberAPIController::class, 'submitKyc'])->name('submit');
                    Route::post('/update', [\Codizium\Core\Controllers\API\MemberAPIController::class, 'updateKyc'])->name('update');
                    Route::get('/status', [\Codizium\Core\Controllers\API\MemberAPIController::class, 'getKycStatus'])->name('status');
                    Route::post('/verify/{memberId}', [\Codizium\Core\Controllers\API\MemberAPIController::class, 'verifyKyc'])->name('verify');
                    Route::post('/admin-submit/{memberId}', [\Codizium\Core\Controllers\API\MemberAPIController::class, 'adminSubmitKyc'])->name('admin-submit');
                });

                // organization route
                Route::apiResource('org', \Codizium\Core\Controllers\API\OrganizationAPIController::class);
                Route::apiResource('artifacts', \Codizium\Core\Controllers\API\ArtifactAPIController::class);
                Route::apiResource('features', \Codizium\Core\Controllers\API\FeatureAPIController::class);
                Route::apiResource('attachments', \Codizium\Core\Controllers\API\AttachmentAPIController::class);

                // Plans and Subscriptions
                Route::apiResource('plans', \Codizium\Core\Controllers\API\PlanAPIController::class);
                Route::apiResource('subscriptions', \Codizium\Core\Controllers\API\SubscriptionAPIController::class);
                Route::post('subscriptions/{id}/cancel', [\Codizium\Core\Controllers\API\SubscriptionAPIController::class, 'cancel']);
                Route::post('subscriptions/{id}/suspend', [\Codizium\Core\Controllers\API\SubscriptionAPIController::class, 'suspend']);
                Route::post('subscriptions/{id}/reactivate', [\Codizium\Core\Controllers\API\SubscriptionAPIController::class, 'reactivate']);
                Route::get('subscriptions/{id}/history', [\Codizium\Core\Controllers\API\SubscriptionAPIController::class, 'history']);

                // Subscription Payments
                Route::apiResource('payments', \Codizium\Core\Controllers\API\SubscriptionPaymentAPIController::class)->only(['index', 'show']);
                Route::post('payments/{id}/process', [\Codizium\Core\Controllers\API\SubscriptionPaymentAPIController::class, 'process']);
                Route::post('payments/callback', [\Codizium\Core\Controllers\API\SubscriptionPaymentAPIController::class, 'callback']);
                Route::get('payments/overdue/list', [\Codizium\Core\Controllers\API\SubscriptionPaymentAPIController::class, 'overdue']);
                Route::get('payments/statistics', [\Codizium\Core\Controllers\API\SubscriptionPaymentAPIController::class, 'statistics']);



                // Management Interface Routes
                Route::prefix('management')->name('management.')->group(function () {
                    Route::get('dashboard', [\Codizium\Core\Controllers\ManagementController::class, 'dashboard'])->name('dashboard');
                    Route::get('navigation', [\Codizium\Core\Controllers\ManagementController::class, 'getNavigation'])->name('navigation');
                    Route::get('system-health', [\Codizium\Core\Controllers\ManagementController::class, 'systemHealth'])->name('system-health');
                    Route::get('activities', [\Codizium\Core\Controllers\ManagementController::class, 'getRecentActivities'])->name('activities');
                    Route::post('export-configuration', [\Codizium\Core\Controllers\ManagementController::class, 'exportConfiguration'])->name('export-configuration');
                    Route::post('import-configuration', [\Codizium\Core\Controllers\ManagementController::class, 'importConfiguration'])->name('import-configuration');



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

// API Key Protected Core Routes (Wildcard matches like {setting} should be at the bottom)
Route::prefix('/core')
    ->middleware([
        'api.key',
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
        Route::apiResource('organizations', \Codizium\Core\Controllers\API\OrganizationAPIController::class)->only(['store', 'show']);

        // app settings route
        Route::prefix('settings')->name('settings.')->group(function () {
            Route::get('/', [\Codizium\Core\Controllers\API\AppSettingsAPIController::class, 'index'])->name('index');
            Route::get('{setting}', [\Codizium\Core\Controllers\API\AppSettingsAPIController::class, 'show'])->name('show');
            Route::put('/', [\Codizium\Core\Controllers\API\AppSettingsAPIController::class, 'update'])->name('update');
            Route::patch('{setting}/reset', [\Codizium\Core\Controllers\API\AppSettingsAPIController::class, 'reset'])->name('reset');
        });
    });

Route::apiResource('features', \Codizium\Core\Controllers\API\FeatureAPIController::class);
