<?php

namespace Codizium\CocoCore\Services;

use App\Mail\OrganizationCreated;
use Codizium\CocoCore\Models\Organization;
use Codizium\CocoCore\Resources\OrganizationResource;
use Codizium\Finance\Services\CpanelDatabaseService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class OrganizationService
{
    protected UserService $userService;
    protected ?CpanelDatabaseService $cpanelDb;
    protected ?CpanelDomainService $cpanelDomain;

    public function __construct(UserService $userService)
    {
        $this->userService = $userService;

        // Initialize cPanel services only in production
        $this->cpanelDb = config('app.env') == 'production' && class_exists(CpanelDatabaseService::class)
            ? app(CpanelDatabaseService::class)
            : null;

        $this->cpanelDomain = config('app.env') == 'production'
            ? app(CpanelDomainService::class)
            : null;
    }

    public function create(array $data)
    {
        $user = null;
        DB::beginTransaction();
        try {
            $data['id'] = Str::uuid();

            // Determine the website value based on domain type
            $baseDomain = parse_url(config('app.url'), PHP_URL_HOST);
            $data['website'] = $data['basicInfo']['has_existing_domain'] 
                ? $data['basicInfo']['website']  
                : ($data['basicInfo']['app_url'] ? $data['basicInfo']['app_url'] . '.' . $baseDomain : null);

            // Prepare organization data from nested structure
            $orgData = [
                'id' => $data['id'],
                'name' => $data['basicInfo']['name'],
                'type' => $data['basicInfo']['type'] ?? null,
                'industry' => $data['basicInfo']['industry'] ?? null,
                'phone' => $data['contactDetails']['phone'],
                'email' => $data['contactDetails']['email'],
                'address' => $data['contactDetails']['address'] ?? null,
                'city' => $data['contactDetails']['city'] ?? null,
                'state' => $data['contactDetails']['state'] ?? null,
                'zip' => $data['contactDetails']['zip'] ?? null,
                'country' => $data['contactDetails']['country'] ?? null,
                'website' => $data['website'],
                'description' => $data['basicInfo']['description'] ?? null,
            ];

            $org = Organization::createOrRestore($orgData);
            app()->instance(Organization::class, $org);

            $org->setFeatureValue('finance', 'true');
            $org->addArtifact(['name' => 'site_title', 'value' => $org->name]);
            $org->addArtifact(['name' => 'site_description', 'value' => $data['basicInfo']['description'] ?? "This is the site of " . $org->name]);

            \CocoCore::seed_roles();

            // Create admin user from nested data
            $data['organization_id'] = $org->id;
            $userData = [
                'organization_id' => $org->id,
                'email' => $data['adminInfo']['email'],
                'password' => $data['adminInfo']['password'],
                'first_name' => $data['adminInfo']['first_name'],
                'last_name' => $data['adminInfo']['last_name'] ?? '',
                'username' => $data['adminInfo']['username'] ?? null,
                'phone' => $data['adminInfo']['phone'] ?? null,
            ];
            $user = $this->userService->create($userData, true);
            
            // Assign admin role to user with proper error handling
            if ($user) {
                try {
                    $user->assignRole('admin');
                    Log::info('Admin role assigned successfully', [
                        'user_id' => $user->id,
                        'organization_id' => $org->id,
                    ]);
                } catch (\Exception $e) {
                    Log::error('Failed to assign admin role', [
                        'user_id' => $user->id,
                        'organization_id' => $org->id,
                        'error' => $e->getMessage(),
                    ]);
                }
            } else {
                Log::warning('User creation returned null, cannot assign role', [
                    'organization_id' => $org->id,
                ]);
            }

            Log::info("Organization created successfully", [
                'id' => $org->id,
            ]);
            DB::commit();
            $org->admin = $user;
            
            // Send email notifications
            $this->sendOrganizationCreatedEmails($org, $user);
            
            return $org;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error("Organization creation failed", [
                'name' => $data['basicInfo']['name'] ?? 'unknown',
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }
    }

    /**
     * Create organization with admin user (for multi-step form)
     */
    public function createWithAdmin(array $data)
    {
        $user = null;
        DB::beginTransaction();
        try {
            $data['id'] = Str::uuid();

            // Determine the website value based on domain type
            $baseDomain = parse_url(config('app.url'), PHP_URL_HOST);
            $website = $data['basicInfo']['has_existing_domain'] 
                ? $data['basicInfo']['website']  
                : ($data['basicInfo']['app_url'] ? $data['basicInfo']['app_url'] . '.' . $baseDomain : null);

            // Domain provisioning via cPanel
            $domainStatus = 'pending';
            if ($website && $this->cpanelDomain) {
                Log::info('Starting domain provisioning', [
                    'website' => $website,
                    'has_existing_domain' => $data['basicInfo']['has_existing_domain'] ?? false,
                ]);

                try {
                    if ($data['basicInfo']['has_existing_domain'] ?? false) {
                        // Add domain alias/pointer
                        $aliasResult = $this->cpanelDomain->addDomainAlias($website);
                        if (!$aliasResult['success']) {
                            Log::warning('Failed to add domain alias, continuing anyway', [
                                'domain' => $website,
                                'error' => $aliasResult['error'],
                            ]);
                        }
                    } else {
                        // Create subdomain
                        // $subdomainResult = $this->cpanelDomain->createSubdomain($data['basicInfo']['app_url'], $baseDomain);
                        // if (!$subdomainResult['success']) {
                        //     Log::warning('Failed to create subdomain, continuing anyway', [
                        //         'subdomain' => $data['basicInfo']['app_url'] . '.' . $baseDomain,
                        //         'error' => $subdomainResult['error'],
                        //     ]);
                        // }
                    }

                    // Provision SSL
                    $sslResult = $this->cpanelDomain->provisionSsl($website);
                    if ($sslResult['success']) {
                        $domainStatus = 'provisioned';
                        Log::info('SSL provisioned successfully', ['domain' => $website]);
                    } else {
                        $domainStatus = 'ssl_pending';
                        Log::warning('SSL provisioning failed, will retry later', [
                            'domain' => $website,
                            'error' => $sslResult['error'],
                        ]);
                    }
                } catch (\Exception $e) {
                    $domainStatus = 'failed';
                    Log::error('Domain provisioning exception', [
                        'website' => $website,
                        'error' => $e->getMessage(),
                    ]);
                }
            } elseif (!$website) {
                $domainStatus = 'none';
            }

            // Prepare organization data from nested structure
            $orgData = [
                'id' => $data['id'],
                'name' => $data['basicInfo']['name'],
                'type' => $data['basicInfo']['type'] ?? null,
                'industry' => $data['basicInfo']['industry'] ?? null,
                'phone' => $data['contactDetails']['phone'],
                'email' => $data['contactDetails']['email'],
                'address' => $data['contactDetails']['address'] ?? null,
                'city' => $data['contactDetails']['city'] ?? null,
                'state' => $data['contactDetails']['state'] ?? null,
                'zip' => $data['contactDetails']['zip'] ?? null,
                'country' => $data['contactDetails']['country'] ?? null,
                'website' => $website,
                'description' => $data['basicInfo']['description'] ?? null,
                'domain_status' => $domainStatus,
                'meta_info' => [
                    'industry' => $data['basicInfo']['industry'] ?? null,
                    'has_existing_domain' => $data['basicInfo']['has_existing_domain'] ?? false,
                    'app_url' => $data['basicInfo']['app_url'] ?? null,
                ],
            ];

            $org = Organization::createOrRestore($orgData);
            app()->instance(Organization::class, $org);

            $org->setFeatureValue('finance', 'true');
            $org->addArtifact(['name' => 'site_title', 'value' => $org->name]);
            $org->addArtifact(['name' => 'site_description', 'value' => $data['basicInfo']['description'] ?? "This is the site of " . $org->name]);

            \CocoCore::seed_roles($org);

            // Create admin user from nested data
            $userData = [
                'organization_id' => $org->id,
                'email' => $data['adminInfo']['email'],
                'password' => $data['adminInfo']['password'],
                'first_name' => $data['adminInfo']['first_name'],
                'last_name' => $data['adminInfo']['last_name'] ?? '',
                'username' => $data['adminInfo']['username'] ?? null,
                'phone' => $data['adminInfo']['phone'] ?? null,
                'meta_info' => [],
            ];

            $user = $this->userService->create($userData, true);
            
            // Assign admin role to user with proper error handling
            if ($user) {
                try {
                    $user->assignRole('admin');
                    Log::info('Admin role assigned successfully', [
                        'user_id' => $user->id,
                        'organization_id' => $org->id,
                    ]);
                } catch (\Exception $e) {
                    Log::error('Failed to assign admin role', [
                        'user_id' => $user->id,
                        'organization_id' => $org->id,
                        'error' => $e->getMessage(),
                    ]);
                }
            } else {
                Log::warning('User creation returned null, cannot assign role', [
                    'organization_id' => $org->id,
                ]);
            }

            Log::info("Organization created successfully with admin", [
                'id' => $org->id,
                'admin_id' => $user?->id,
            ]);
            DB::commit();
            $org->admin = $user;
            
            // Send email notifications
            $this->sendOrganizationCreatedEmails($org, $user);
            
            return $org;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error("Organization creation failed", [
                'name' => $data['basicInfo']['name'] ?? 'unknown',
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }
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
            $isProduction = config('app.env') == 'production' ? true : false;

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

    /**
     * Send organization creation email notifications
     */
    protected function sendOrganizationCreatedEmails(Organization $org, ?object $user): void
    {
        try {
            $organizationData = [
                'id' => $org->id,
                'name' => $org->name,
                'email' => $org->email,
                'phone' => $org->phone,
                'website' => $org->website,
                'type' => $org->type,
                'industry' => $org->industry,
            ];

            $adminData = [
                'email' => $user?->email,
                'first_name' => $user?->first_name,
                'last_name' => $user?->last_name,
            ];

            $appUrl = config('app.url');

            // Send to organization contact email
            if ($org->email) {
                Log::info('Sending organization creation email', [
                    'organization_id' => $org->id,
                    'to' => $org->email,
                ]);

                Mail::to($org->email)->queue(
                    new OrganizationCreated($organizationData, $adminData, $appUrl),
                    'emails'
                );
            }

            // Send to admin user email (if different from org email)
            if ($user?->email && $user->email !== $org->email) {
                Log::info('Sending admin user organization creation email', [
                    'organization_id' => $org->id,
                    'to' => $user->email,
                ]);

                Mail::to($user->email)->queue(
                    new OrganizationCreated($organizationData, $adminData, $appUrl),
                    'emails'
                );
            }

            Log::info('Organization creation emails queued successfully', [
                'organization_id' => $org->id,
            ]);
        } catch (\Exception $e) {
            // Log error but don't fail organization creation
            Log::error('Failed to send organization creation emails', [
                'organization_id' => $org->id,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
