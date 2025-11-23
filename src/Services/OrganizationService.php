<?php

namespace Codizium\CocoCore\Services;

use Codizium\CocoCore\Models\Organization;
use Codizium\CocoCore\Resources\OrganizationResource;
use Codizium\Finance\Services\CpanelDatabaseService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class OrganizationService
{
    protected UserService $userService;
    protected ?CpanelDatabaseService $cpanelDb;

    public function __construct(UserService $userService)
    {
        $this->userService = $userService;
        
        // Initialize cPanel service only in production
        $this->cpanelDb = config('app.env') == 'production' && class_exists(CpanelDatabaseService::class)
            ? app(CpanelDatabaseService::class)
            : null;
    }

    public function create(array $data)
    {
        $user = null;
        try {
            $data['id'] = Str::uuid();
            $db = Str::slug(Str::uuid()->toString(), '_');
            
            if ($data['database_connection'] ?? false && $data['meta_data']) {
                $db = config('coco.database_prefix', 'cocoty') . 
                      ($data['meta_data']['database_name'] ?? Str::lower(Str::slug($data['name'], '_')));
            }

            Log::info("Creating organization", [
                'name' => $data['name'],
                'database' => $db,
                'environment' => app()->environment(),
            ]);

            $org = Organization::createOrRestore($data);
            $org->setFeatureValue('finance', 'true');
            $org->addArtifact(['name' => 'site_title', 'value' => $org->name]);
            $org->addArtifact(['name' => 'site_description', 'value' => $data['description'] ?? "This is the site of " . $org->name]);

            // Create and migrate instance database
            $this->setupDatabase($db);

            // Create admin user
            $data['organization_id'] = $org->id;
            $data['email'] = $data['admin_email'];
            $data['password'] = $data['admin_password'];
            $data['first_name'] = $data['admin_first_name'];
            $data['last_name'] = $data['admin_last_name'] ?? '';
            $user = $this->userService->create($data, true);
            $user?->assignRole('admin');

            \CocoCore::seed_roles();
            
            // Switch back to central database
            $this->switchDatabase(env('DB_DATABASE'), 'mysql');
            
            Log::info("Organization created successfully", [
                'id' => $org->id,
                'database' => $db,
            ]);
            
        } catch (\Exception $e) {
            Log::error("Organization creation failed", [
                'name' => $data['name'] ?? 'unknown',
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }
        
        $org->admin = $user;
        return $org;
    }

    public function update($id, array $data)
    {
        $org = Organization::findOrFail($id);
        $org->updateOrRestore($data);
        return $org;
    }

    public function delete($id)
    {
        $org = Organization::findOrFail($id);
        $org->delete();
        return true;
    }

    public function find($id)
    {
        $org = Organization::findOrFail($id);
        return $org;
    }

    public function all()
    {
        $orgs = Organization::all();
        return OrganizationResource::collection($orgs);
    }

    public function search($column, $value, $op = '=')
    {
        $orgs = Organization::where($column, $op, $value)->get();
        return $orgs;
    }

    public function setDatabase($name)
    {
        if (DB::getDatabaseName() !== $name) {
            DB::setDatabaseName($name);
            DB::purge();
            DB::reconnect();
            return true;
        } else {
            return false;
        }
    }

    public function switchDatabase(string $database, string $connection = 'multi_tenancy'): bool
    {
        try {
            Log::info('=== SWITCH DATABASE START ===', [
                'target_database' => $database,
                'target_connection' => $connection,
            ]);

            // Step 1: Get current config for the connection
            $currentConfig = config("database.connections.{$connection}");

            if (!$currentConfig) {
                throw new \Exception("Connection [{$connection}] not found in config.");
            }

            // Step 2: Update the database name in the config
            $currentConfig['database'] = $database;
            config(["database.connections.{$connection}" => $currentConfig]);

            // Step 3: Purge any existing connection instance
            DB::purge($connection);

            // Step 4: Reconnect with new database
            DB::reconnect($connection);

            // Step 5: Set as default connection
            DB::setDefaultConnection($connection);

            // Step 6: VERIFY the connection works
            $verifiedDb = DB::connection($connection)->select('SELECT DATABASE() as db')[0]->db;

            Log::info('=== SWITCH DATABASE SUCCESS ===', [
                'expected' => $database,
                'actual' => $verifiedDb,
                'default_connection' => DB::getDefaultConnection(),
            ]);

            if ($verifiedDb !== $database) {
                throw new \Exception("Verification failed: connected to [{$verifiedDb}] instead of [{$database}]");
            }

            return true;
            
        } catch (\Throwable $e) {
            Log::error('=== SWITCH DATABASE FAILED ===', [
                'database' => $database,
                'connection' => $connection,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            throw $e;
        }
    }

    public function setupDatabase(string $name): bool
    {
        try {
            $isProduction = config('app.env') == 'production' ? true :false;
            
            Log::info("Setting up database", [
                'database' => $name,
                'environment' => app()->environment(),
                'using_cpanel' => $isProduction && $this->cpanelDb !== null,
            ]);

            // Check if database exists
            $exists = $this->verifyTenantDatabase($name);

            if (!$exists) {
                if ($isProduction && $this->cpanelDb) {
                    // Production: Use cPanel API to create database
                    Log::info("Creating database via cPanel API", ['database' => $name]);
                    
                    $result = $this->cpanelDb->createDatabase($name);
                    
                    if (!$result['success']) {
                        throw new \Exception(
                            "Failed to create database via cPanel: " . ($result['error'] ?? 'Unknown error')
                        );
                    }
                    
                    Log::info("Database created successfully via cPanel", ['database' => $name]);
                    
                    // Wait for cPanel to process
                    sleep(2);
                    
                } else {
                    // Development: Create database directly
                    Log::info("Creating database directly", ['database' => $name]);
                    
                    DB::statement("CREATE DATABASE `$name`");
                    
                    Log::info("Database created successfully", ['database' => $name]);
                }
            } else {
                Log::info("Database already exists", ['database' => $name]);
            }

            // Run migrations
            $this->runMigrations($name);

            Log::info("Database setup complete", ['database' => $name]);

            return true;
            
        } catch (\Throwable $e) {
            Log::error("Database setup failed", [
                'database' => $name,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            throw $e;
        }
    }

    public function verifyTenantDatabase(string $database): bool
    {
        try {
            $isProduction = app()->environment('production');
            
            if ($isProduction && $this->cpanelDb) {
                // In production, use cPanel API to check existence
                $exists = $this->cpanelDb->databaseExists($database);
                
                Log::info('Database existence check (cPanel)', [
                    'database' => $database,
                    'exists' => $exists,
                ]);
                
                return $exists;
            } else {
                // In development, query information_schema
                $result = DB::connection('mysql')->select(
                    "SELECT SCHEMA_NAME FROM INFORMATION_SCHEMA.SCHEMATA WHERE SCHEMA_NAME = ?",
                    [$database]
                );

                $exists = count($result) > 0;

                Log::info('Database existence check (direct)', [
                    'database' => $database,
                    'exists' => $exists,
                ]);

                return $exists;
            }
            
        } catch (\Exception $e) {
            Log::error('Database check failed', [
                'database' => $database,
                'error' => $e->getMessage(),
            ]);
            return false;
        }
    }

    public function runMigrations(string $database): void
    {
        try {
            Log::info("Running migrations", ['database' => $database]);
            
            // List of migration paths
            $paths = [
                __DIR__ . '/../../database/migrations',
                \CocoCore::migrationPath(),
                \LoanModule::migrationPath(),
                \Finance::migrationPath(),
            ];

            // Switch into the tenant database
            $this->switchDatabase($database, 'multi_tenancy');

            // Execute multi-path migrations
            \Artisan::call('migrate', ['--force' => true]);

            Log::info("Migrations executed successfully", ['database' => $database]);
            
        } catch (\Throwable $e) {
            Log::error("Migration failed", [
                'database' => $database,
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }
    }
}