<?php

use Illuminate\Support\Facades\Route;

Route::middleware(['throttle:codizium_core','guest'])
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



Route::middleware(['throttle:codizium_core','auth:sanctum'])
    ->group(function () {
        Route::post('auth/logout', [\Codizium\CocoCore\Controllers\API\AuthAPIController::class, 'logout'])->name('api.logout');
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
                'exception.log'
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
                        Route::get('profile', [App\Http\Controllers\Management\SettingsController::class, 'getProfile'])->name('profile');
                        Route::put('profile', [App\Http\Controllers\Management\SettingsController::class, 'updateProfile'])->name('profile.update');
                        Route::get('users', [App\Http\Controllers\Management\SettingsController::class, 'getUsers'])->name('users');
                        Route::post('users', [App\Http\Controllers\Management\SettingsController::class, 'createUser'])->name('users.create');
                        Route::put('users/{user}', [App\Http\Controllers\Management\SettingsController::class, 'updateUser'])->name('users.update');
                        Route::get('api-keys', [App\Http\Controllers\Management\SettingsController::class, 'getApiKeys'])->name('api-keys');
                        Route::post('api-keys', [App\Http\Controllers\Management\SettingsController::class, 'createApiKey'])->name('api-keys.create');
                        Route::delete('api-keys/{apiKey}', [App\Http\Controllers\Management\SettingsController::class, 'revokeApiKey'])->name('api-keys.revoke');
                        Route::get('security', [App\Http\Controllers\Management\SettingsController::class, 'getSecurity'])->name('security');
                        Route::put('security', [App\Http\Controllers\Management\SettingsController::class, 'updateSecurity'])->name('security.update');
                    });

                    // Artifacts Management
                    Route::prefix('artifacts')->name('artifacts.')->group(function () {
                        Route::get('/', [App\Http\Controllers\Management\ArtifactsController::class, 'index'])->name('index');
                        Route::post('upload', [App\Http\Controllers\Management\ArtifactsController::class, 'upload'])->name('upload');
                        Route::get('{artifact}', [App\Http\Controllers\Management\ArtifactsController::class, 'show'])->name('show');
                        Route::put('{artifact}', [App\Http\Controllers\Management\ArtifactsController::class, 'update'])->name('update');
                        Route::delete('{artifact}', [App\Http\Controllers\Management\ArtifactsController::class, 'destroy'])->name('destroy');
                        Route::post('bulk', [App\Http\Controllers\Management\ArtifactsController::class, 'bulkOperation'])->name('bulk');
                    });

                    // Features Management
                    Route::prefix('features')->name('features.')->group(function () {
                        Route::get('/', [App\Http\Controllers\Management\FeaturesController::class, 'index'])->name('index');
                        Route::post('/', [App\Http\Controllers\Management\FeaturesController::class, 'store'])->name('store');
                        Route::get('{feature}', [App\Http\Controllers\Management\FeaturesController::class, 'show'])->name('show');
                        Route::put('{feature}', [App\Http\Controllers\Management\FeaturesController::class, 'update'])->name('update');
                        Route::delete('{feature}', [App\Http\Controllers\Management\FeaturesController::class, 'destroy'])->name('destroy');
                        Route::post('{feature}/toggle', [App\Http\Controllers\Management\FeaturesController::class, 'toggle'])->name('toggle');
                    });

                    // Admin Management
                    Route::prefix('admin')->name('admin.')->group(function () {
                        Route::get('audit', [App\Http\Controllers\Management\AdminController::class, 'getAuditLogs'])->name('audit');
                        Route::get('health', [App\Http\Controllers\Management\AdminController::class, 'getSystemHealth'])->name('health');
                        Route::get('backup', [App\Http\Controllers\Management\AdminController::class, 'getBackups'])->name('backup');
                        Route::post('backup', [App\Http\Controllers\Management\AdminController::class, 'createBackup'])->name('backup.create');
                        Route::get('monitoring', [App\Http\Controllers\Management\AdminController::class, 'getMonitoring'])->name('monitoring');
                    });

                    // Analytics Management
                    Route::prefix('analytics')->name('analytics.')->group(function () {
                        Route::get('usage', [App\Http\Controllers\Management\AnalyticsController::class, 'getUsage'])->name('usage');
                        Route::get('performance', [App\Http\Controllers\Management\AnalyticsController::class, 'getPerformance'])->name('performance');
                        Route::get('reports', [App\Http\Controllers\Management\AnalyticsController::class, 'getReports'])->name('reports');
                        Route::post('export', [App\Http\Controllers\Management\AnalyticsController::class, 'exportData'])->name('export');
                    });
                });

                // Finance module routes
                Route::prefix('finance')->name('finance.')->group(function () {
                    // Accounts
                    Route::resource('accounts', \Codizium\Finance\Controllers\Api\AccountController::class);
                    Route::post('accounts/extra/credit', [\Codizium\Finance\Controllers\Api\AccountController::class, 'credit'])->name('accounts.credit');
                    Route::post('accounts/extra/debit', [\Codizium\Finance\Controllers\Api\AccountController::class, 'debit'])->name('accounts.debit');
                    Route::get('accounts/e/lookup', [\Codizium\Finance\Controllers\Api\AccountController::class, 'account_lookup'])->name('accounts.lookup');
                    Route::get('accounts/{account}/balance', [\Codizium\Finance\Controllers\Api\AccountController::class, 'balance'])->name('accounts.balance');
                    Route::get('accounts/{account}/balance-history', [\Codizium\Finance\Controllers\Api\AccountController::class, 'balanceHistory'])->name('accounts.balance-history');
                    Route::get('accounts/{account}/status', [\Codizium\Finance\Controllers\Api\AccountController::class, 'status'])->name('accounts.status');
                    Route::post('accounts/{account}/close', [\Codizium\Finance\Controllers\Api\AccountController::class, 'close'])->name('accounts.close');

                    // Transactions
                    Route::resource('transactions', \Codizium\Finance\Controllers\Api\TransactionController::class);
                    Route::get('transactions/{transaction}/details', [\Codizium\Finance\Controllers\Api\TransactionController::class, 'details'])->name('transactions.details');
                    Route::post('transactions/{transaction}/reverse', [\Codizium\Finance\Controllers\Api\TransactionController::class, 'reverse'])->name('transactions.reverse');
                    Route::get('transactions/search', [\Codizium\Finance\Controllers\Api\TransactionController::class, 'search'])->name('transactions.search');

                    // Balance Inquiries
                    Route::get('balance/current', [\Codizium\Finance\Controllers\Api\AccountController::class, 'currentBalance'])->name('balance.current');
                    Route::get('balance/history', [\Codizium\Finance\Controllers\Api\AccountController::class, 'balanceHistory'])->name('balance.history');
                    Route::get('balance/alerts', [\Codizium\Finance\Controllers\Api\AccountController::class, 'balanceAlerts'])->name('balance.alerts');
                    Route::post('balance/alerts', [\Codizium\Finance\Controllers\Api\AccountController::class, 'setBalanceAlert'])->name('balance.alerts.set');

                    // Payments
                    Route::resource('payments', \Codizium\Finance\Controllers\Api\PaymentController::class);
                    Route::get('payments/history/{accountId}', [\Codizium\Finance\Controllers\Api\PaymentController::class, 'history'])->name('payments.history');
                    Route::get('payments/verify-status/{reference}', [\Codizium\Finance\Controllers\Api\PaymentController::class, 'verifyStatus'])->name('payments.verify-status');

                    // Deposits
                    Route::resource('deposits', \Codizium\Finance\Controllers\Api\DepositController::class);
                    Route::post('deposits/initialize', [\Codizium\Finance\Controllers\Api\DepositController::class, 'initialize'])->name('deposits.initialize');
                    Route::post('deposits/verify', [\Codizium\Finance\Controllers\Api\DepositController::class, 'verify'])->name('deposits.verify');

                    // Withdrawals
                    Route::resource('withdrawals', \Codizium\Finance\Controllers\Api\WithdrawalController::class);
                    Route::post('withdrawals/initialize', [\Codizium\Finance\Controllers\Api\WithdrawalController::class, 'initialize'])->name('withdrawals.initialize');
                    Route::post('withdrawals/verify', [\Codizium\Finance\Controllers\Api\WithdrawalController::class, 'verify'])->name('withdrawals.verify');

                    // Transfers
                    Route::resource('transfers', \Codizium\Finance\Controllers\Api\TransferController::class);
                    Route::post('transfers/initialize', [\Codizium\Finance\Controllers\Api\TransferController::class, 'initialize'])->name('transfers.initialize');

                    // Refunds
                    Route::resource('refunds', \Codizium\Finance\Controllers\Api\RefundController::class);

                    // Payment Methods
                    Route::resource('payment-methods', \Codizium\Finance\Controllers\Api\PaymentMethodController::class);

                    // Payment Providers
                    Route::resource('payment-providers', \Codizium\Finance\Controllers\Api\PaymentProviderController::class);
                    Route::post('payment-providers/status/{id}', [\Codizium\Finance\Controllers\Api\PaymentProviderController::class, 'toggle_status'])->name('payment-providers.toggle-status');

                    // Ledger
                    Route::resource('ledger', \Codizium\Finance\Controllers\Api\LedgerController::class);

                    // Tax
                    Route::resource('taxes', controller: \Codizium\Finance\Controllers\Api\TaxController::class);
                    Route::post('taxes/status/{id}', [\Codizium\Finance\Controllers\Api\TaxController::class, 'toggleStatus'])->name('taxes.toggle-status');
                });
            });
    });
