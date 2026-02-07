<?php

namespace Codizium\CocoCore\Providers;

use Codizium\CocoCore\CocoCore;
use Codizium\CocoCore\Middlewares\EnsureKycVerified;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Log;
use Spatie\Permission\Models\Role;

class CocoCoreServiceProvider extends ServiceProvider
{
    public function register()
    {
        $this->app->bind("coco-core", function () {
            return new CocoCore;
        });

        require_once __DIR__ . "/../Helpers/functions.php";
    }

    public function boot()
    {

        $this->loadViewsFrom(__DIR__ . '/../../resources/views', 'coco-core');
        $this->loadMigrationsFrom(__DIR__ . '/../../database/migrations');

        Route::middleware('web')
            ->group(function () {
                $this->loadRoutesFrom(__DIR__ . '/../../routes/web.php');
            });

        // Register API routes
        Route::prefix('api/'.config('coco.api_prefix', 'v1'))
            ->middleware('api')
            ->group(function () {
                $this->loadRoutesFrom(__DIR__ . '/../../routes/api.php');
            });

        $this->mergeConfigFrom(
            __DIR__ . '/../../config/coco.php',
            'coco'
        );

        $this->publishes([
            __DIR__ . '/../../config/coco.php' => config_path('coco.php'),
        ], 'coco-config');
        $this->publishes([
            __DIR__ . '/../../config/reverb.php' => config_path('reverb.php'),
        ], 'coco-reverb');

        RateLimiter::for('codizium_core', function(Request $request){
            return $request->user()?
                Limit::perMinute(config('coco.rate_limit_time', 20))->by($request->ip)
                :
                Limit::perMinute(5)->by($request->id);
        });

        // Register middleware
        $router = $this->app['router'];
        $router->aliasMiddleware('kyc.verified', EnsureKycVerified::class);
        $router->aliasMiddleware('jwt.validate', \Codizium\CocoCore\Middlewares\JwtTokenValidation::class);
        $router->aliasMiddleware('rbac', \Codizium\CocoCore\Middlewares\RoleBasedAccessControl::class);
        $router->aliasMiddleware('api.key', \Codizium\CocoCore\Middlewares\ApiKeyAuthentication::class);
        $router->aliasMiddleware('request.validate', \Codizium\CocoCore\Middlewares\EnhancedRequestValidation::class);
        $router->aliasMiddleware('xss.protect', \Codizium\CocoCore\Middlewares\XssProtection::class);
        $router->aliasMiddleware('sql.prevent', \Codizium\CocoCore\Middlewares\SqlInjectionPrevention::class);
        $router->aliasMiddleware('file.validate', \Codizium\CocoCore\Middlewares\FileUploadValidation::class);
        $router->aliasMiddleware('data.encrypt', \Codizium\CocoCore\Middlewares\DataEncryption::class);
        $router->aliasMiddleware('https.enforce', \Codizium\CocoCore\Middlewares\HttpsEnforcement::class);
        $router->aliasMiddleware('secure.headers', \Codizium\CocoCore\Middlewares\SecureHeaders::class);
        $router->aliasMiddleware('security.log', \Codizium\CocoCore\Middlewares\SecurityEventLogging::class);
        $router->aliasMiddleware('request.log', \Codizium\CocoCore\Middlewares\RequestResponseLogging::class);
        $router->aliasMiddleware('activity.detect', \Codizium\CocoCore\Middlewares\SuspiciousActivityDetection::class);
        $router->aliasMiddleware('cors', \Codizium\CocoCore\Middlewares\CorsMiddleware::class);
        $router->aliasMiddleware('error.handle', \Codizium\CocoCore\Middlewares\SecureErrorHandling::class);
        $router->aliasMiddleware('rate.limit', \Codizium\CocoCore\Middlewares\RateLimitingIntegration::class);
        $router->aliasMiddleware('exception.log', \Codizium\CocoCore\Middlewares\ExceptionLogging::class);
        $router->aliasMiddleware('throttle', \Codizium\CocoCore\Middlewares\ThrottlingMiddleware::class);

        $this->setFeatures();
    }

    public function seed_roles()
    {
        $roles = [
            'super-admin',
            'organization-admin',
            'admin',
            'cashier',
            'member',
            'auditor',
            'stakeholder',
            'supervisor',
            'examinar',
            'invigilator',
            'class-head',
            'hrm',
            'accountant'
        ];

        // Check if we have a database connection set up
        try {
            if (!Schema::hasTable('roles')) {
                Log::warning('Roles table does not exist, skipping role seeding');
                return;
            }

            foreach ($roles as $role) {
                Role::createOrFirst([
                    'name' => $role,
                    'guard_name' => 'web' // Add guard name
                ]);
            }

            Log::info('Roles seeded successfully');
        } catch (\Exception $e) {
            Log::warning('Could not seed roles: ' . $e->getMessage());
            // Don't throw - this is non-critical during boot
        }
    }

    public function setFeatures()
    {
        $features = [
            'finance',
            'pos',
            'inventory',
            'accounting',
            'loan'
        ];

        config(['coco.available_features' => $features]);
    }
}
