<?php
namespace Codizium\CocoCore\Controllers\API;

use Codizium\CocoCore\Controllers\BaseController;
use Codizium\CocoCore\Models\Organization;
use Illuminate\Http\Request;

class ArtifactAPIController extends BaseController
{
    public function index(Organization $org)
    {
        $artifacts = $org->artifacts();
        return $this->sendResponse($artifacts,"Successfully fetch artifacts");
    }

    public function store(Request $request, Organization $org)
    {
        $inputs = $request->input();
        $org->addArtifact($inputs);

        return $this->sendSuccess('Artifact saved');
    }

    public function update(Request $request, Organization $org) 
    {
        $inputs = $request->input();
        $org->setArtifactValue($inputs['name'], $inputs['value']);

        return $this->sendSuccess('Artificate updated successfully');
    }

    public function destroy(Request $request, Organization $org)
    {
        $artifact = $org->getArtifact($request->name);
        if( $artifact ) {
            $org->deleteArtifact($artifact->id);
            return $this->sendSuccess("Artifact removed");
        }

        return $this->sendError("Failed to remove artifact");
    }
}