<?php

namespace Codizium\CocoCore\Controllers\Web;

use Codizium\CocoCore\Controllers\BaseController;
use Codizium\CocoCore\Enums\ResponseStatus;
use Codizium\CocoCore\Helpers\CoreJsonResponse;
use Codizium\CocoCore\Services\OrganizationService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Inertia\Inertia;

class OrganizationCreationController extends BaseController
{
    protected OrganizationService $orgService;
    protected CoreJsonResponse $response;

    public function __construct(OrganizationService $orgService)
    {
        parent::__construct();
        $this->orgService = $orgService;
        $this->response = new CoreJsonResponse(null, request());
    }

    /**
     * Show the organization creation page
     */
    public function index()
    {
        return Inertia::render('organization/create', [
            'title' => 'Create Organization',
            'app_url' => config('app.url', 'localhost')
        ]);
    }

    /**
     * Store new organization with admin user
     */
    public function store(\Codizium\CocoCore\Requests\CreateOrganizationRequest $request): JsonResponse
    {
        try {
            $org = $this->orgService->createWithAdmin($request->all());

            if ($request->hasFile('logo')) {
                $org->attach($request->file('logo'), 'logo');
            }

            return $this->response->created(
                [
                    'organization' => $org,
                    'admin' => $org->admin ?? null,
                ],
                "Organization created successfully. You can now login with your admin credentials."
            );
        } catch (\Exception $e) {
            return $this->response->error(
                'Failed to create organization: ' . $e->getMessage(),
                500,
                'ORGANIZATION_CREATION_ERROR',
                [],
                $e
            );
        }
    }
}
