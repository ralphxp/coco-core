<?php

namespace Codizium\Core\Providers;

use Codizium\Core\Core;
use Codizium\Core\Events\AuthActivityChanged;
use Codizium\Core\Interfaces\AuthServiceInterface;
use Codizium\Core\Listeners\LogAuthActivityListener;
use Codizium\Core\Middlewares\EnsureKycVerified;
use Codizium\Core\Models\Organization;
use Codizium\Core\Support\FeatureRegistry;
use Codizium\Core\Services\AuthService;
use Codizium\Core\Services\FirestoreRealtimePublisher;
use Codizium\Core\Services\ReferralService;
use Illuminate\Support\Facades\Blade;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Log;
use Laravel\Sanctum\Http\Middleware\EnsureFrontendRequestsAreStateful;
use Illuminate\Support\Facades\Event;
use Spatie\Permission\Models\Role;
use View;

class CoreServiceProvider extends ServiceProvider
{
    public function register()
    {
        $this->app->register(PaystackServiceProvider::class);
        $this->app->register(FlutterwaveServiceProvider::class);

        $this->app->bind("codizium-core", function () {
            return new Core;
        });
        $this->app->bind(AuthServiceInterface::class, AuthService::class);
        $this->app->bind(ReferralService::class, function () {
            return new ReferralService();
        });

        // Register Firestore publisher as singleton
        $this->app->singleton(FirestoreRealtimePublisher::class, function () {
            return new FirestoreRealtimePublisher();
        });

        require_once __DIR__ . "/../Helpers/functions.php";

    }

    public function boot()
    {
        $this->mergeConfigFrom(
            __DIR__ . '/../../config/coco.php',
            'coco'
        );
        $this->mergeConfigFrom(
            __DIR__ . '/../../config/firebase.php',
            'firebase'
        );
        $this->mergeConfigFrom(
            __DIR__ . '/../../config/referral.php',
            'codizium.referral'
        );
        View::share('organization', app(Organization::class));
        $this->configureSanctumForBlade();

        $this->loadViewsFrom(__DIR__ . '/../../resources/views', 'codizium-core');
        $this->loadMigrationsFrom(__DIR__ . '/../../database/migrations');

        Route::middleware('web')
            ->group(function () {
                $this->loadRoutesFrom(__DIR__ . '/../../routes/web.php');
            });

        // Register API routes
        Route::prefix('api/' . config('coco.api_prefix', 'v1'))
            ->middleware($this->apiRouteMiddleware())
            ->group(function () {
                $this->loadRoutesFrom(__DIR__ . '/../../routes/api.php');
            });

        $this->publishes([
            __DIR__ . '/../../config/coco.php' => config_path('coco.php'),
        ], 'coco-config');
        $this->publishes([
            __DIR__ . '/../../config/firebase.php' => config_path('firebase.php'),
        ], 'coco-firebase');
        $this->publishes([
            __DIR__ . '/../../config/referral.php' => config_path('referral.php'),
        ], 'coco-referral');
        $this->publishes([
            __DIR__ . '/../../config/reverb.php' => config_path('reverb.php'),
        ], 'coco-reverb');

        RateLimiter::for('codizium_core', function (Request $request) {
            return $request->user() ?
                Limit::perMinute(config('coco.rate_limit_time', 20))->by($request->ip)
                :
                Limit::perMinute(5)->by($request->id);
        });

        // Register middleware
        $router = $this->app['router'];
        $router->aliasMiddleware('kyc.verified', EnsureKycVerified::class);
        $router->aliasMiddleware('jwt.validate', \Codizium\Core\Middlewares\JwtTokenValidation::class);
        $router->aliasMiddleware('rbac', \Codizium\Core\Middlewares\RoleBasedAccessControl::class);
        $router->aliasMiddleware('feature.enabled', \Codizium\Core\Middlewares\EnsureFeatureEnabled::class);
        $router->aliasMiddleware('api.key', \Codizium\Core\Middlewares\ApiKeyAuthentication::class);
        $router->aliasMiddleware('request.validate', \Codizium\Core\Middlewares\EnhancedRequestValidation::class);
        $router->aliasMiddleware('xss.protect', \Codizium\Core\Middlewares\XssProtection::class);
        $router->aliasMiddleware('sql.prevent', \Codizium\Core\Middlewares\SqlInjectionPrevention::class);
        $router->aliasMiddleware('file.validate', \Codizium\Core\Middlewares\FileUploadValidation::class);
        $router->aliasMiddleware('data.encrypt', \Codizium\Core\Middlewares\DataEncryption::class);
        $router->aliasMiddleware('https.enforce', \Codizium\Core\Middlewares\HttpsEnforcement::class);
        $router->aliasMiddleware('secure.headers', \Codizium\Core\Middlewares\SecureHeaders::class);
        $router->aliasMiddleware('security.log', \Codizium\Core\Middlewares\SecurityEventLogging::class);
        $router->aliasMiddleware('request.log', \Codizium\Core\Middlewares\RequestResponseLogging::class);
        $router->aliasMiddleware('activity.detect', \Codizium\Core\Middlewares\SuspiciousActivityDetection::class);
        $router->aliasMiddleware('cors', \Codizium\Core\Middlewares\CorsMiddleware::class);
        $router->aliasMiddleware('error.handle', \Codizium\Core\Middlewares\SecureErrorHandling::class);
        $router->aliasMiddleware('rate.limit', \Codizium\Core\Middlewares\RateLimitingIntegration::class);
        $router->aliasMiddleware('exception.log', \Codizium\Core\Middlewares\ExceptionLogging::class);
        $router->aliasMiddleware('throttle', \Codizium\Core\Middlewares\ThrottlingMiddleware::class);

        $this->setFeatures();
        $this->registerBladeDirectives();
        $this->registerEventListeners();
        $this->registerMenu();
    }

    protected function registerMenu()
    {
        \Core::registerSideMenu([
            [
                'label' => 'Core',
                'icon' => 'ri-shield-keyhole-line',
                'route' => 'core.index',
                'permission' => 'view core',
                'children' => [
                    [
                        'label' => 'Dashboard',
                        'icon' => 'ri-dashboard-line',
                        'route' => 'core.index',
                        'permission' => 'view dashboard',
                    ],
                    [
                        'label' => 'Users',
                        'icon' => 'ri-user-line',
                        'route' => 'core.users',
                        'permission' => 'view users',
                    ],
                    [
                        'label' => 'Members',
                        'icon' => 'ri-user-3-line',
                        'route' => 'core.members',
                        'permission' => 'view members',
                    ],
                    [
                        'label' => 'Member Requests',
                        'icon' => 'ri-user-add-line',
                        'route' => 'core.members.requests',
                        'permission' => 'view member requests',
                    ],
                    [
                        'label' => 'Access Control',
                        'icon' => 'ri-lock-2-line',
                        'route' => 'core.access-control.index',
                        'permission' => 'view access control',
                    ],
                    [
                        'label' => 'Add-ons',
                        'icon' => 'ri-flashlight-line',
                        'route' => 'core.features.index',
                        'permission' => 'view features',
                    ],
                ],
            ],
        ]);
    }

    protected function configureSanctumForBlade(): void
    {
        $appHost = parse_url((string) config('app.url'), PHP_URL_HOST);
        $defaults = array_filter([
            $appHost,
            'localhost',
            '127.0.0.1',
            '::1',
        ]);

        $configuredStateful = config('sanctum.stateful', []);
        if (is_string($configuredStateful)) {
            $configuredStateful = array_map('trim', explode(',', $configuredStateful));
        }

        $stateful = array_values(array_unique(array_filter(array_merge($defaults, (array) $configuredStateful))));
        config(['sanctum.stateful' => $stateful]);

        $guards = config('sanctum.guard', ['web']);
        config(['sanctum.guard' => array_values(array_unique(array_merge(['web'], (array) $guards)))]);
    }

    protected function apiRouteMiddleware(): array
    {
        $middleware = ['api'];
        if (class_exists(EnsureFrontendRequestsAreStateful::class)) {
            $middleware[] = EnsureFrontendRequestsAreStateful::class;
        }

        return $middleware;
    }

    protected function registerBladeDirectives(): void
    {
        Blade::if('hasFeature', function (string $feature, $model = null): bool {
            $target = $model ?? (function_exists('organization') ? organization() : null) ?? auth()->user();
            return is_object($target) && method_exists($target, 'hasFeature')
                ? (bool) $target->hasFeature($feature)
                : false;
        });

        Blade::if('hasArtifact', function (string $artifact, $model = null): bool {
            $target = $model ?? (function_exists('organization') ? organization() : null) ?? auth()->user();
            return is_object($target) && method_exists($target, 'hasArtifact')
                ? (bool) $target->hasArtifact($artifact)
                : false;
        });

        Blade::if('hasAttachment', function (string $label, $model = null): bool {
            $target = $model ?? (function_exists('organization') ? organization() : null) ?? auth()->user();
            return is_object($target) && method_exists($target, 'hasAttachment')
                ? (bool) $target->hasAttachment($label)
                : false;
        });

        Blade::if('cocoRole', function (string $role, $user = null): bool {
            $target = $user ?? auth()->user();
            return is_object($target) && method_exists($target, 'hasRole')
                ? (bool) $target->hasRole($role)
                : false;
        });

        Blade::if('cocoPermission', function (string $permission, $user = null): bool {
            $target = $user ?? auth()->user();
            return is_object($target) && method_exists($target, 'hasPermissionTo')
                ? (bool) $target->hasPermissionTo($permission)
                : false;
        });

        Blade::if('hasOrganization', function ($user = null): bool {
            $target = $user ?? auth()->user();
            return is_object($target) && method_exists($target, 'hasOrganization')
                ? (bool) $target->hasOrganization()
                : false;
        });
    }

    protected function registerEventListeners(): void
    {
        Event::listen(AuthActivityChanged::class, LogAuthActivityListener::class);
        Event::listen('*', \Codizium\Core\Listeners\PublishRealtimeEventListener::class);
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
        $definitions = FeatureRegistry::definitions();
        $features = array_keys($definitions);
        $subfeatures = [];

        foreach ($definitions as $featureKey => $definition) {
            $items = array_keys((array) ($definition['subfeatures'] ?? []));
            foreach ($items as $item) {
                $subfeatures[] = FeatureRegistry::normalizeKey($featureKey . '.' . $item);
            }
        }

        config([
            'coco.available_features' => $features,
            'coco.available_subfeatures' => array_values(array_filter($subfeatures)),
            'coco.available_feature_keys' => FeatureRegistry::keys(),
        ]);
    }
}
