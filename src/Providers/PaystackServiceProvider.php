<?php

namespace Codizium\CocoCore\Providers;

use Codizium\CocoCore\Interfaces\PaystackManagerInterface;
use Codizium\CocoCore\Services\PaystackManager;
use Illuminate\Support\ServiceProvider;

/**
 * Paystack Service Provider
 * 
 * This service provider registers the PaystackManager service
 * with the Laravel service container for dependency injection.
 * 
 * @package Codizium\CocoCore\Providers
 * @version 1.0.0
 */
class PaystackServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     * 
     * @return void
     */
    public function register(): void
    {
        // Register the configuration
        $this->mergeConfigFrom(
            __DIR__ . '/../../config/paystack.php',
            'paystack'
        );

        // Register the interface binding
        $this->app->bind(
            PaystackManagerInterface::class,
            function ($app) {
                $config = $app['config']['paystack'];
                
                return PaystackManager::fromConfig([
                    'secret_key' => $config['secret_key'] ?? '',
                    'timeout' => $config['timeout'] ?? 30,
                    'retry_count' => $config['retry_count'] ?? 3,
                    'logging' => $config['logging'] ?? true,
                ]);
            }
        );

        // Also register the concrete class directly for convenience
        $this->app->alias(PaystackManagerInterface::class, 'paystack');
    }

    /**
     * Bootstrap any application services.
     * 
     * @return void
     */
    public function boot(): void
    {
        // Publish configuration file
        $this->publishes([
            __DIR__ . '/../../config/paystack.php' => config_path('paystack.php'),
        ], 'paystack-config');

        // Load routes if any
        // $this->loadRoutesFrom(__DIR__.'/../../routes/paystack.php');

        // Load migrations if any
        // $this->loadMigrationsFrom(__DIR__.'/../../database/migrations');
    }
}
