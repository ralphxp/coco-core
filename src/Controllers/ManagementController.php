<?php

namespace Codizium\CocoCore\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Codizium\CocoCore\Models\Organization;
use Codizium\CocoCore\Services\ManagementService;

class ManagementController extends BaseController
{
    protected $managementService;

    public function __construct(ManagementService $managementService)
    {
        $this->managementService = $managementService;
        $this->middleware(['auth:sanctum', 'rbac']);
    }

    /**
     * Display the main management dashboard
     */
    public function dashboard(Request $request): JsonResponse
    {
        try {
            $organization = $request->user()->organization;
            $dashboardData = $this->managementService->getDashboardData($organization);

            return $this->sendSuccess([
                'dashboard' => $dashboardData,
                'organization' => $organization,
                'user' => $request->user()
            ]);
        } catch (\Exception $e) {
            return $this->sendError('Failed to load dashboard data', $e->getMessage());
        }
    }

    /**
     * Get navigation structure for the management interface
     */
    public function getNavigation(Request $request): JsonResponse
    {
        try {
            $organization = $request->user()->organization;
            $navigation = $this->managementService->getNavigationStructure($organization);

            return $this->sendSuccess(['navigation' => $navigation]);
        } catch (\Exception $e) {
            return $this->sendError('Failed to load navigation', $e->getMessage());
        }
    }

    /**
     * Get system health and performance metrics
     */
    public function systemHealth(Request $request): JsonResponse
    {
        try {
            $organization = $request->user()->organization;
            $health = $this->managementService->getSystemHealth($organization);

            return $this->sendSuccess(['health' => $health]);
        } catch (\Exception $e) {
            return $this->sendError('Failed to load system health', $e->getMessage());
        }
    }

    /**
     * Get recent activities for the dashboard
     */
    public function getRecentActivities(Request $request): JsonResponse
    {
        try {
            $organization = $request->user()->organization;
            $activities = $this->managementService->getRecentActivities($organization, 20);

            return $this->sendSuccess(['activities' => $activities]);
        } catch (\Exception $e) {
            return $this->sendError('Failed to load recent activities', $e->getMessage());
        }
    }

    /**
     * Export organization configuration
     */
    public function exportConfiguration(Request $request): JsonResponse
    {
        try {
            $organization = $request->user()->organization;
            $exportData = $this->managementService->exportConfiguration($organization);

            return response()->json([
                'success' => true,
                'data' => $exportData,
                'filename' => "organization-config-{$organization->id}-" . now()->format('Y-m-d-H-i-s') . '.json'
            ]);
        } catch (\Exception $e) {
            return $this->sendError('Failed to export configuration', $e->getMessage());
        }
    }

    /**
     * Import organization configuration
     */
    public function importConfiguration(Request $request): JsonResponse
    {
        try {
            $request->validate([
                'config_file' => 'required|file|mimes:json',
                'merge_mode' => 'boolean|in:true,false'
            ]);

            $organization = $request->user()->organization;
            $file = $request->file('config_file');
            $mergeMode = $request->boolean('merge_mode', false);

            $result = $this->managementService->importConfiguration($organization, $file, $mergeMode);

            return $this->sendSuccess([
                'imported' => $result['imported'],
                'skipped' => $result['skipped'],
                'errors' => $result['errors']
            ], 'Configuration imported successfully');
        } catch (\Exception $e) {
            return $this->sendError('Failed to import configuration', $e->getMessage());
        }
    }
}