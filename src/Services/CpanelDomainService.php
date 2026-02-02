<?php

namespace Codizium\CocoCore\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class CpanelDomainService
{
    protected string $host;
    protected string $username;
    protected string $apiToken;

    public function __construct()
    {
        $this->host = config('services.cpanel.host', '');
        $this->username = config('services.cpanel.username', '');
        $this->apiToken = config('services.cpanel.api_token', '');
    }

    /**
     * Create a subdomain via cPanel API
     */
    public function createSubdomain(string $subdomain, string $rootDomain): array
    {
        try {
            Log::info('Creating subdomain via cPanel API', [
                'subdomain' => $subdomain,
                'root_domain' => $rootDomain,
            ]);

            $response = $this->makeRequest('POST', '/json-api/cpanel', [
                'cpanel_jsonapi_user' => $this->username,
                'cpanel_jsonapi_module' => 'SubDomain',
                'cpanel_jsonapi_func' => 'addsubdomain',
                'domain' => $subdomain . '.' . $rootDomain,
            ]);

            $data = $response->json();

            if ($response->successful() && isset($data['result']['status']) && $data['result']['status'] === 1) {
                Log::info('Subdomain created successfully', [
                    'subdomain' => $subdomain . '.' . $rootDomain,
                ]);

                return [
                    'success' => true,
                    'error' => null,
                ];
            }

            $error = $data['result']['statusmsg'] ?? 'Unknown error creating subdomain';
            Log::error('Failed to create subdomain', [
                'subdomain' => $subdomain . '.' . $rootDomain,
                'error' => $error,
            ]);

            return [
                'success' => false,
                'error' => $error,
            ];
        } catch (\Exception $e) {
            Log::error('Exception creating subdomain', [
                'subdomain' => $subdomain . '.' . $rootDomain,
                'error' => $e->getMessage(),
            ]);

            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Add a domain alias/pointer via cPanel API
     */
    public function addDomainAlias(string $domain): array
    {
        try {
            Log::info('Adding domain alias via cPanel API', [
                'domain' => $domain,
            ]);

            $response = $this->makeRequest('POST', '/json-api/cpanel', [
                'cpanel_jsonapi_user' => $this->username,
                'cpanel_jsonapi_module' => 'DomainAlias',
                'cpanel_jsonapi_func' => 'addalias',
                'domain' => $domain,
            ]);

            $data = $response->json();

            if ($response->successful() && isset($data['result']['status']) && $data['result']['status'] === 1) {
                Log::info('Domain alias added successfully', [
                    'domain' => $domain,
                ]);

                return [
                    'success' => true,
                    'error' => null,
                ];
            }

            $error = $data['result']['statusmsg'] ?? 'Unknown error adding domain alias';
            Log::error('Failed to add domain alias', [
                'domain' => $domain,
                'error' => $error,
            ]);

            return [
                'success' => false,
                'error' => $error,
            ];
        } catch (\Exception $e) {
            Log::error('Exception adding domain alias', [
                'domain' => $domain,
                'error' => $e->getMessage(),
            ]);

            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Provision SSL certificate via Let's Encrypt/AutoSSL
     */
    public function provisionSsl(string $domain): array
    {
        try {
            Log::info('Provisioning SSL via cPanel API', [
                'domain' => $domain,
            ]);

            $response = $this->makeRequest('POST', '/json-api/cpanel', [
                'cpanel_jsonapi_user' => $this->username,
                'cpanel_jsonapi_module' => 'SSL',
                'cpanel_jsonapi_func' => 'install_ssl',
                'domain' => $domain,
                'cert' => '', // AutoSSL will generate automatically
            ]);

            $data = $response->json();

            if ($response->successful() && isset($data['result']['status']) && $data['result']['status'] === 1) {
                Log::info('SSL provisioned successfully', [
                    'domain' => $domain,
                ]);

                return [
                    'success' => true,
                    'error' => null,
                ];
            }

            // Try AutoSSL as fallback
            return $this->runAutoSsl($domain);
        } catch (\Exception $e) {
            Log::error('Exception provisioning SSL', [
                'domain' => $domain,
                'error' => $e->getMessage(),
            ]);

            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Run AutoSSL for a domain
     */
    protected function runAutoSsl(string $domain): array
    {
        try {
            Log::info('Running AutoSSL for domain', [
                'domain' => $domain,
            ]);

            $response = $this->makeRequest('POST', '/json-api/cpanel', [
                'cpanel_jsonapi_user' => $this->username,
                'cpanel_jsonapi_module' => 'SSL',
                'cpanel_jsonapi_func' => 'autossl',
                'domain' => $domain,
            ]);

            $data = $response->json();

            if ($response->successful() && isset($data['result']['status']) && $data['result']['status'] === 1) {
                Log::info('AutoSSL completed successfully', [
                    'domain' => $domain,
                ]);

                return [
                    'success' => true,
                    'error' => null,
                ];
            }

            $error = $data['result']['statusmsg'] ?? 'Unknown error running AutoSSL';
            Log::warning('AutoSSL did not complete', [
                'domain' => $domain,
                'error' => $error,
            ]);

            return [
                'success' => false,
                'error' => $error,
            ];
        } catch (\Exception $e) {
            Log::error('Exception running AutoSSL', [
                'domain' => $domain,
                'error' => $e->getMessage(),
            ]);

            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Make a request to the cPanel API
     */
    protected function makeRequest(string $method, string $endpoint, array $params = []): \Illuminate\Http\Client\Response
    {
        $url = 'https://' . $this->host . ':2083' . $endpoint;

        return Http::withBasicAuth($this->username, $this->apiToken)
            ->asForm()
            ->$method($url, $params);
    }
}
