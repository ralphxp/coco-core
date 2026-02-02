<?php 
namespace Codizium\CocoCore\Controllers\API;

use Codizium\CocoCore\Controllers\BaseController;
use Codizium\CocoCore\Helpers\CoreJsonResponse;
use Codizium\CocoCore\Enums\ResponseStatus;
use Codizium\CocoCore\Requests\CreateOrganizationRequest;
use Codizium\CocoCore\Services\OrganizationService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class OrganizationAPIController extends BaseController
{
    protected OrganizationService $orgService;
    protected CoreJsonResponse $response;

    public function __construct(OrganizationService $orgService)
    {
        parent::__construct();
        $this->orgService = $orgService;
        $this->response = new CoreJsonResponse(null, request());
        
        // $this->middleware("auth:sanctum")->except(['store']);
    }

    public function index(): JsonResponse
    {
        try {
            $orgs = $this->orgService->all();

            // Load active subscriptions for each organization
            $orgs->load(['subscriptions' => function ($query) {
                $query->active()->with('plan');
            }]);

            // Add active subscription info to each organization
            $orgs->each(function ($org) {
                $activeSubscription = $org->activeSubscription();
                $org->active_subscription = $activeSubscription;
            });

            return $this->response->success($orgs, "Organizations retrieved successfully");
        } catch (\Exception $e) {
            return $this->response->error(
                'Failed to retrieve organizations: ' . $e->getMessage(),
                500,
                'ORGANIZATION_LIST_ERROR',
                [],
                $e
            );
        }
    }

    public function show($id): JsonResponse
    {
        try {
            $org = $this->orgService->find($id);

            // Load active subscription with plan
            $org->load(['subscriptions' => function ($query) {
                $query->active()->with('plan');
            }]);

            $activeSubscription = $org->activeSubscription();
            $org->active_subscription = $activeSubscription;

            return $this->response->success($org, "Organization retrieved successfully");
        } catch (\Exception $e) {
            return $this->response->notFound('Organization not found');
        }
    }

    public function store(CreateOrganizationRequest $request): JsonResponse
    {
        try {
            $org = $this->orgService->create($request->all());

            if($request->hasFile('logo')) {
                $org->attach($request->file('logo'), 'logo');
            }

            return $this->response->created(
                $org,
                "Organization created successfully"
            );
        } catch (\Exception $e) {
            throw $e;
            return $this->response->error(
                'Failed to create organization: ' . $e->getMessage(),
                500,
                'ORGANIZATION_CREATION_ERROR',
                [],
                $e
            );
        }
    }

    public function update($id, CreateOrganizationRequest $request): JsonResponse
    {
        try {
            $org = $this->orgService->update($id, $request->all());

            if($request->hasFile('logo')) {
                $org->detach('logo');
                $org->attach($request->file('logo'), 'logo');
            }

            return $this->response->success(
                $org,
                "Organization updated successfully"
            );
        } catch (\Exception $e) {
            return $this->response->error(
                'Failed to update organization: ' . $e->getMessage(),
                500,
                'ORGANIZATION_UPDATE_ERROR',
                [],
                $e
            );
        }
    }

    public function destroy($id): JsonResponse
    {
        try {
            $this->orgService->delete($id);
            return $this->response->success(
                null,
                "Organization deleted successfully"
            );
        } catch (\Exception $e) {
            return $this->response->error(
                'Failed to delete organization: ' . $e->getMessage(),
                500,
                'ORGANIZATION_DELETION_ERROR',
                [],
                $e
            );
        }
    }

    /**
     * Get organization statistics
     */
    public function statistics($id): JsonResponse
    {
        try {
            $org = $this->orgService->find($id);
            
            // Calculate some basic statistics
            $stats = [
                'total_users' => $org->users()->count(),
                'total_members' => $org->members()->count(),
                'total_artifacts' => $org->artifacts()->count(),
                'total_features' => $org->features()->count(),
                'created_at' => $org->created_at,
                'updated_at' => $org->updated_at,
            ];

            return $this->response->success(
                $stats,
                "Organization statistics retrieved successfully"
            );
        } catch (\Exception $e) {
            return $this->response->notFound('Organization not found');
        }
    }

    /**
     * Check if app_url is available
     */
    public function checkAppUrlAvailability(Request $request): JsonResponse
    {
        try {
            $request->validate([
                'app_url' => 'required|string|max:50|regex:/^[a-z][a-z0-9-]*$/',
            ]);

            $appUrl = $request->app_url;

            // Check if app_url already exists in meta_info
            $exists = \Codizium\CocoCore\Models\Organization::where('meta_info->app_url', $appUrl)
                ->orWhere('website', 'like', '%' . $appUrl . '%')
                ->exists();

            return $this->response->success([
                'available' => !$exists,
                'app_url' => $appUrl,
                'full_domain' => $appUrl . '.' . parse_url(config('app.url'), PHP_URL_HOST),
            ], $exists ? 'This app URL is already taken' : 'This app URL is available');
        } catch (\Exception $e) {
            return $this->response->error(
                'Failed to check app URL availability: ' . $e->getMessage(),
                500,
                'APP_URL_CHECK_ERROR',
                [],
                $e
            );
        }
    }
}