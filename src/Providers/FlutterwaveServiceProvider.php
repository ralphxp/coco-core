<?php

namespace Codizium\CocoCore\Providers;

use Codizium\CocoCore\Interfaces\FlutterwaveManagerInterface;
use Codizium\CocoCore\Services\FlutterwaveManager;
use Illuminate\Support\ServiceProvider;

/**
 * Flutterwave Service Provider
 * 
 * This service provider registers the FlutterwaveManager service
 * with the Laravel service container for dependency injection.
 * 
 * @package Codizium\CocoCore\Providers
 * @version 1.0.0
 */
class FlutterwaveServiceProvider extends ServiceProvider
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
            __DIR__ . '/../../config/flutterwave.php',
            'flutterwave'
        );

        // Register the interface binding
        $this->app->bind(
            FlutterwaveManagerInterface::class,
            function ($app) {
                $config = $app['config']['flutterwave'];
                
                return FlutterwaveManager::fromConfig([
                    'secret_key' => env('FLUTTERWAVE_SECRET_KEY', ''),
                    'environment' => 'sandbox',
                    'timeout' => 30,
                    'retry_count' =>  3,
                    'logging' =>  true,
                ]);
            }
        );

        // Also register the concrete class directly for convenience
        $this->app->alias(FlutterwaveManagerInterface::class, 'flutterwave');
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
            __DIR__ . '/../../config/flutterwave.php' => config_path('flutterwave.php'),
        ], 'flutterwave-config');

        // Load routes if any
        // $this->loadRoutesFrom(__DIR__.'/../../routes/flutterwave.php');

        // Load migrations if any
        // $this->loadMigrationsFrom(__DIR__.'/../../database/migrations');
    }
}
