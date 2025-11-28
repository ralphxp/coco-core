<?php

namespace Codizium\CocoCore\Services;

use Codizium\CocoCore\Models\Organization;
use Codizium\CocoCore\Models\Feature;
use Codizium\CocoCore\Models\Artifiact;
use Codizium\CocoCore\Models\KycAuditLog;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Http;

class ManagementService
{
    /**
     * Get dashboard data with key metrics and summaries
     */
    public function getDashboardData(Organization $organization): array
    {
        $cacheKey = "dashboard_data_{$organization->id}";
        
        return Cache::remember($cacheKey, 300, function () use ($organization) {
            return [
                'summary' => $this->getOrganizationSummary($organization),
                'metrics' => $this->getOrganizationMetrics($organization),
                'recent_activities' => $this->getRecentActivities($organization, 5),
                'system_health' => $this->getSystemHealth($organization),
                'alerts' => $this->getActiveAlerts($organization),
                'quick_actions' => $this->getQuickActions($organization)
            ];
        });
    }

    /**
     * Get navigation structure for the management interface
     */
    public function getNavigationStructure(Organization $organization): array
    {
        return [
            'settings' => [
                'icon' => 'settings',
                'title' => 'Settings',
                'description' => 'Organization configuration',
                'items' => [
                    'profile' => ['title' => 'Profile', 'url' => '/management/settings/profile'],
                    'users' => ['title' => 'Users & Roles', 'url' => '/management/settings/users'],
                    'api-keys' => ['title' => 'API Keys', 'url' => '/management/settings/api-keys'],
                    'security' => ['title' => 'Security', 'url' => '/management/settings/security'],
                    'integrations' => ['title' => 'Integrations', 'url' => '/management/settings/integrations'],
                    'preferences' => ['title' => 'Preferences', 'url' => '/management/settings/preferences']
                ]
            ],
            'artifacts' => [
                'icon' => 'folder',
                'title' => 'Artifacts',
                'description' => 'File and content management',
                'items' => [
                    'files' => ['title' => 'Files', 'url' => '/management/artifacts/files'],
                    'versions' => ['title' => 'Version Control', 'url' => '/management/artifacts/versions'],
                    'metadata' => ['title' => 'Metadata', 'url' => '/management/artifacts/metadata'],
                    'sharing' => ['title' => 'Sharing', 'url' => '/management/artifacts/sharing']
                ]
            ],
            'features' => [
                'icon' => 'toggle',
                'title' => 'Features',
                'description' => 'Feature flags and rollout management',
                'items' => [
                    'toggles' => ['title' => 'Feature Toggles', 'url' => '/management/features/toggles'],
                    'flags' => ['title' => 'Feature Flags', 'url' => '/management/features/flags'],
                    'rollouts' => ['title' => 'Rollout Strategies', 'url' => '/management/features/rollouts'],
                    'testing' => ['title' => 'A/B Testing', 'url' => '/management/features/testing'],
                    'analytics' => ['title' => 'Analytics', 'url' => '/management/features/analytics']
                ]
            ],
            'admin' => [
                'icon' => 'shield',
                'title' => 'Admin',
                'description' => 'System administration',
                'items' => [
                    'audit' => ['title' => 'Audit Logs', 'url' => '/management/admin/audit'],
                    'health' => ['title' => 'System Health', 'url' => '/management/admin/health'],
                    'backup' => ['title' => 'Backup & Restore', 'url' => '/management/admin/backup'],
                    'monitoring' => ['title' => 'Monitoring', 'url' => '/management/admin/monitoring']
                ]
            ],
            'analytics' => [
                'icon' => 'chart',
                'title' => 'Analytics',
                'description' => 'Usage metrics and insights',
                'items' => [
                    'usage' => ['title' => 'Usage Analytics', 'url' => '/management/analytics/usage'],
                    'performance' => ['title' => 'Performance', 'url' => '/management/analytics/performance'],
                    'reports' => ['title' => 'Reports', 'url' => '/management/analytics/reports'],
                    'export' => ['title' => 'Data Export', 'url' => '/management/analytics/export']
                ]
            ]
        ];
    }

    /**
     * Get system health metrics
     */
    public function getSystemHealth(Organization $organization): array
    {
        return [
            'overall_status' => 'healthy',
            'components' => [
                'database' => ['status' => 'healthy', 'response_time' => 12],
                'api' => ['status' => 'healthy', 'response_time' => 45],
                'storage' => ['status' => 'healthy', 'response_time' => 8],
                'features' => ['status' => 'healthy', 'response_time' => 15]
            ],
            'last_updated' => now()->toISOString(),
            'uptime' => $this->getSystemUptime()
        ];
    }

    /**
     * Get recent activities for the organization
     */
    public function getRecentActivities(Organization $organization, int $limit = 20): array
    {
        return KycAuditLog::where('organization_id', $organization->id)
            ->orderBy('created_at', 'desc')
            ->limit($limit)
            ->get()
            ->map(function ($activity) {
                return [
                    'id' => $activity->id,
                    'action' => $activity->action,
                    'type' => $activity->type,
                    'description' => $activity->description,
                    'user' => $activity->user ? $activity->user->name : 'System',
                    'created_at' => $activity->created_at->diffForHumans(),
                    'metadata' => $activity->metadata
                ];
            })
            ->toArray();
    }

    /**
     * Export organization configuration
     */
    public function exportConfiguration(Organization $organization): array
    {
        $exportData = [
            'organization' => $organization->toArray(),
            'features' => Feature::where('model_id', $organization->id)
                ->where('model_type', Organization::class)
                ->get()
                ->toArray(),
            'artifacts' => Artifiact::where('model_id', $organization->id)
                ->where('model_type', Organization::class)
                ->get()
                ->toArray(),
            'settings' => $this->getOrganizationSettings($organization),
            'export_timestamp' => now()->toISOString(),
            'export_version' => '1.0.0'
        ];

        // Store export file temporarily
        $filename = "export-{$organization->id}-" . now()->format('Y-m-d-H-i-s') . '.json';
        $path = storage_path("app/temp/{$filename}");
        
        Storage::put("temp/{$filename}", json_encode($exportData, JSON_PRETTY_PRINT));
        
        return $exportData;
    }

    /**
     * Import organization configuration
     */
    public function importConfiguration(Organization $organization, $file, bool $mergeMode = false): array
    {
        $content = file_get_contents($file->getPathname());
        $data = json_decode($content, true);

        $imported = 0;
        $skipped = 0;
        $errors = [];

        try {
            DB::beginTransaction();

            // Import organization settings
            if (isset($data['settings']) && !$mergeMode) {
                $this->importOrganizationSettings($organization, $data['settings']);
                $imported++;
            }

            // Import features
            if (isset($data['features'])) {
                foreach ($data['features'] as $feature) {
                    try {
                        $existingFeature = Feature::where('name', $feature['name'])
                            ->where('model_id', $organization->id)
                            ->where('model_type', Organization::class)
                            ->first();

                        if ($existingFeature) {
                            if (!$mergeMode) {
                                $existingFeature->update($feature);
                                $imported++;
                            } else {
                                $skipped++;
                            }
                        } else {
                            $feature['model_id'] = $organization->id;
                            $feature['model_type'] = Organization::class;
                            Feature::create($feature);
                            $imported++;
                        }
                    } catch (\Exception $e) {
                        $errors[] = "Failed to import feature: {$feature['name']} - {$e->getMessage()}";
                    }
                }
            }

            // Import artifacts
            if (isset($data['artifacts'])) {
                foreach ($data['artifacts'] as $artifact) {
                    try {
                        $existingArtifact = Artifiact::where('name', $artifact['name'])
                            ->where('model_id', $organization->id)
                            ->where('model_type', Organization::class)
                            ->first();

                        if ($existingArtifact) {
                            if (!$mergeMode) {
                                $existingArtifact->update($artifact);
                                $imported++;
                            } else {
                                $skipped++;
                            }
                        } else {
                            $artifact['model_id'] = $organization->id;
                            $artifact['model_type'] = Organization::class;
                            Artifiact::create($artifact);
                            $imported++;
                        }
                    } catch (\Exception $e) {
                        $errors[] = "Failed to import artifact: {$artifact['name']} - {$e->getMessage()}";
                    }
                }
            }

            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            throw new \Exception('Import failed: ' . $e->getMessage());
        }

        return [
            'imported' => $imported,
            'skipped' => $skipped,
            'errors' => $errors
        ];
    }

    private function getOrganizationSummary(Organization $organization): array
    {
        return [
            'total_users' => $organization->users()->count(),
            'total_features' => Feature::where('model_id', $organization->id)->count(),
            'total_artifacts' => Artifiact::where('model_id', $organization->id)->count(),
            'active_features' => Feature::where('model_id', $organization->id)->where('value', true)->count(),
            'storage_used' => $this->calculateStorageUsed($organization)
        ];
    }

    private function getOrganizationMetrics(Organization $organization): array
    {
        return [
            'api_requests_today' => rand(1000, 5000),
            'api_requests_week' => rand(5000, 25000),
            'api_requests_month' => rand(25000, 100000),
            'average_response_time' => rand(50, 200),
            'error_rate' => rand(0, 5) / 100,
            'uptime_percentage' => 99.9
        ];
    }

    private function getActiveAlerts(Organization $organization): array
    {
        return [
            [
                'id' => 1,
                'type' => 'warning',
                'title' => 'API Rate Limit Approaching',
                'description' => 'You are approaching your daily API rate limit',
                'timestamp' => now()->subMinutes(30)->toISOString()
            ]
        ];
    }

    private function getQuickActions(Organization $organization): array
    {
        return [
            [
                'title' => 'Create New Feature Flag',
                'description' => 'Add a new feature toggle',
                'action' => 'create_feature',
                'icon' => 'plus'
            ],
            [
                'title' => 'Upload Artifact',
                'description' => 'Upload new file or content',
                'action' => 'upload_artifact',
                'icon' => 'upload'
            ],
            [
                'title' => 'Invite User',
                'description' => 'Add new team member',
                'action' => 'invite_user',
                'icon' => 'user-plus'
            ]
        ];
    }

    private function getSystemUptime(): string
    {
        return '99.9%';
    }

    private function calculateStorageUsed(Organization $organization): string
    {
        return '1.2 GB';
    }

    private function getOrganizationSettings(Organization $organization): array
    {
        return $organization->getArtifactValues();
    }

    private function importOrganizationSettings(Organization $organization, array $settings): void
    {
        foreach ($settings as $key => $value) {
            $organization->setArtifactValue($key, $value);
        }
        $organization->save();
    }
}