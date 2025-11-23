<?php
namespace Codizium\Finance\Services;

use GuzzleHttp\Client;
use Illuminate\Support\Facades\Log;

class CpanelDatabaseService
{
    private Client $client;
    private string $cpanelUrl;
    private string $cpanelUser;
    private string $cpanelToken;
    private string $dbUser;

    public function __construct()
    {
        $this->cpanelUrl = env('CPANEL_URL');
        $this->cpanelUser = env('CPANEL_USER');
        $this->cpanelToken = env('CPANEL_API_TOKEN');
        $this->dbUser = env('DB_USERNAME'); // e.g., jcmscomn_coco
        
        $this->client = new Client([
            'base_uri' => $this->cpanelUrl,
            'verify' => env('CPANEL_VERIFY_SSL', true),
            'timeout' => 30,
        ]);
    }

    /**
     * Create a new database in cPanel
     */
    public function createDatabase(string $databaseName): array
    {
        try {
            Log::info("Creating cPanel database: {$databaseName}");

            // Remove prefix if it exists (cPanel adds it automatically)
            $cleanName = str_replace($this->cpanelUser . '_', '', $databaseName);
            
            $response = $this->client->get('/execute/Mysql/create_database', [
                'headers' => [
                    'Authorization' => 'cpanel ' . $this->cpanelUser . ':' . $this->cpanelToken,
                ],
                'query' => [
                    'name' => $cleanName
                ]
            ]);

            $result = json_decode($response->getBody()->getContents(), true);

            if ($result['status'] == 1) {
                Log::info("Database created successfully: {$databaseName}");
                
                // Grant privileges to user
                $this->grantPrivileges($databaseName);
                
                return [
                    'success' => true,
                    'database' => $databaseName,
                    'message' => 'Database created successfully'
                ];
            } else {
                throw new \Exception($result['errors'][0] ?? 'Unknown error');
            }

        } catch (\Exception $e) {
            Log::error("Failed to create cPanel database: " . $e->getMessage(), [
                'database' => $databaseName,
                'error' => $e->getMessage(),
            ]);

            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }

    /**
     * Grant all privileges to database user
     */
    public function grantPrivileges(string $databaseName): bool
    {
        try {
            $cleanDbName = str_replace($this->cpanelUser . '_', '', $databaseName);
            $cleanUser = str_replace($this->cpanelUser . '_', '', $this->dbUser);

            $response = $this->client->get('/execute/Mysql/set_privileges_on_database', [
                'headers' => [
                    'Authorization' => 'cpanel ' . $this->cpanelUser . ':' . $this->cpanelToken,
                ],
                'query' => [
                    'user' => $cleanUser,
                    'database' => $cleanDbName,
                    'privileges' => 'ALL PRIVILEGES'
                ]
            ]);

            $result = json_decode($response->getBody()->getContents(), true);

            if ($result['status'] == 1) {
                Log::info("Privileges granted to {$this->dbUser} on {$databaseName}");
                return true;
            }

            return false;

        } catch (\Exception $e) {
            Log::error("Failed to grant privileges: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Check if database exists
     */
    public function databaseExists(string $databaseName): bool
    {
        try {
            $cleanName = str_replace($this->cpanelUser . '_', '', $databaseName);

            $response = $this->client->get('/execute/Mysql/list_databases', [
                'headers' => [
                    'Authorization' => 'cpanel ' . $this->cpanelUser . ':' . $this->cpanelToken,
                ],
            ]);

            $result = json_decode($response->getBody()->getContents(), true);

            if ($result['status'] == 1) {
                foreach ($result['data'] as $db) {
                    if ($db['database'] === $cleanName || $db['database'] === $databaseName) {
                        return true;
                    }
                }
            }

            return false;

        } catch (\Exception $e) {
            Log::error("Failed to check database existence: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Delete a database
     */
    public function deleteDatabase(string $databaseName): bool
    {
        try {
            $cleanName = str_replace($this->cpanelUser . '_', '', $databaseName);

            $response = $this->client->get('/execute/Mysql/delete_database', [
                'headers' => [
                    'Authorization' => 'cpanel ' . $this->cpanelUser . ':' . $this->cpanelToken,
                ],
                'query' => [
                    'name' => $cleanName
                ]
            ]);

            $result = json_decode($response->getBody()->getContents(), true);

            return $result['status'] == 1;

        } catch (\Exception $e) {
            Log::error("Failed to delete database: " . $e->getMessage());
            return false;
        }
    }
}