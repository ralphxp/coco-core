<?php

namespace Codizium\CocoCore\Services;

use Codizium\CocoCore\Models\Organization;
use Codizium\CocoCore\Resources\OrganizationResource;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class OrganizationService
{
    protected UserService $userService;
    public function __construct(UserService $userService)
    {
        $this->userService = $userService;
    }
    public function create(array $data)
    {
        // DB::beginTransaction();
        $user = null;
        try {
            $data['id'] = Str::uuid();
            $db = Str::slug(Str::uuid()->toString(), '_');
            if ($data['database_connection'] ?? false && $data['meta_data']) {
                // $this->migrateDatabase($data['database_connection']);
                $db = config('coco.database_prefix', 'cocoty') . ($data['meta_data']['database_name'] ?? Str::lower(Str::slug($data['name'], '_')));

                // $data['database_connection'] = 'true';
            }

            $org = Organization::createOrRestore($data);
            $org->setFeatureValue('finance', 'true');
            $org->addArtifact(['name' => 'site_title', 'value' => $org->name]);
            $org->addArtifact(['name' => 'site_description', 'value' => $data['description'] ?? "This is the site of " . $org->name]);

            // create and migrate instance database
            $this->setupDatabase($db);

            // create admin user
            $data['organization_id'] = $org->id;
            $data['email'] = $data['admin_email'];
            $data['password'] = $data['admin_password'];
            $data['first_name'] = $data['admin_first_name'];
            $data['last_name'] = $data['admin_last_name'] ?? '';
            $user = $this->userService->create($data, true);
            $user?->assignRole('admin');

            \CocoCore::seed_roles();
            // DB::commit();
            $this->switchDatabase(env('DB_DATABASE'), 'mysql');
        } catch (\Exception $e) {
            // DB::rollBack();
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
            \Log::info('=== SWITCH DATABASE START ===', [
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

            \Log::info('=== SWITCH DATABASE SUCCESS ===', [
                'expected' => $database,
                'actual' => $verifiedDb,
                'default_connection' => DB::getDefaultConnection(),
            ]);

            if ($verifiedDb !== $database) {
                throw new \Exception("Verification failed: connected to [{$verifiedDb}] instead of [{$database}]");
            }

            return true;
        } catch (\Throwable $e) {
            \Log::error('=== SWITCH DATABASE FAILED ===', [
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
            // Check if DB already exists in MySQL system tables
            $exists = DB::table('information_schema.schemata')
                ->where('schema_name', $name)
                ->exists();

            if (!$exists) {
                DB::statement("CREATE DATABASE `$name`");
                \Log::info("Tenant database created: {$name}");
            }

            $this->runMigrations($name);

            // (Optional but recommended) Reset back to main DB after migration
            // $this->switchDatabase(env('DB_DATABASE'), 'mysql');

            return true;
        } catch (\Throwable $e) {

            \Log::error("Tenant setup error for {$name}: " . $e->getMessage());
            throw $e;
        }
    }

    public function verifyTenantDatabase(string $database): bool
    {
        try {
            // Use central connection to check if database exists
            $result = DB::connection('mysql')->select(
                "SELECT SCHEMA_NAME FROM INFORMATION_SCHEMA.SCHEMATA WHERE SCHEMA_NAME = ?",
                [$database]
            );

            $exists = count($result) > 0;

            \Log::info('Database existence check', [
                'database' => $database,
                'exists' => $exists,
            ]);

            return $exists;
        } catch (\Exception $e) {
            \Log::error('Database check failed', [
                'database' => $database,
                'error' => $e->getMessage(),
            ]);
            return false;
        }
    }

    public function runMigrations(string $database)
    {
        // List of migration paths
            $paths = [
                // 'database/migrations',
                __DIR__ . '/../../database/migrations',
                \CocoCore::migrationPath(),
                \LoanModule::migrationPath(),
                \Finance::migrationPath(),
            ];

            // Switch into the tenant database
            $this->switchDatabase($database, 'multi_tenancy');

            // dd($paths);

            // Execute multi-path migrations
            \Artisan::call('migrate');

            \Log::info("Migrations successfully executed for database: {$database}");
    }
}
