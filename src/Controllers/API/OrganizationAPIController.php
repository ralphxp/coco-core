<?php 
namespace Codizium\CocoCore\Controllers\API;

use Codizium\CocoCore\Controllers\BaseController;
use Codizium\CocoCore\Requests\CreateOrganizationRequest;
use Codizium\CocoCore\Services\OrganizationService;

class OrganizationAPIController extends BaseController
{
    protected OrganizationService $orgService;
    public function __construct(OrganizationService $orgService)
    {
        $this->orgService = $orgService;
    
        // $this->middleware("auth:sanctum")->except(['store']);
    }

    public function index()
    {
        $orgs = $this->orgService->all();
        return $this->sendResponse($orgs, "Organizations retrieved successfully");
    }

    public function show($id)
    {
        $org = $this->orgService->find($id);
        return $this->sendResponse($org, "Organization retrieved successfully");
    }

    public function store(CreateOrganizationRequest $request)
    {
        $org = $this->orgService->create($request->all());

        if($request->hasFile('logo')) {
            $org->attach($request->file('logo'), 'logo');
        }

        return $this->sendResponse($org, "Organization created successfully");
    }

    public function update($id, CreateOrganizationRequest $request)
    {
        $org = $this->orgService->update($id, $request->all());

        if($request->hasFile('logo')) {
            $org->detach('logo');
            $org->attach($request->file('logo'), 'logo');
        }

        return $this->sendResponse($org, "Organization updated successfully");
    }

    public function destroy($id)
    {
        $this->orgService->delete($id);
        return $this->sendSuccess("Organization deleted successfully");
    }
}