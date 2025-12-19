<?php
namespace Codizium\CocoCore\Controllers\API;

use Codizium\CocoCore\Controllers\BaseController;
use Codizium\CocoCore\Models\Organization;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class FeatureAPIController extends BaseController
{
    public function index(Organization $org)
    {
        $features = $org->features();
        return $this->sendResponse($features,"Successfully fetch features");
    }

    public function store(Request $request, Organization $org)
    {
        $inputs = $request->input();
        $org->addFeature($inputs);

        Cache::forget('features:' . $org->name);

        return $this->sendSuccess('feature   saved');
    }

    public function update(Request $request, Organization $org) 
    {
        $inputs = $request->input();
        $org->setFeatureValue($inputs['name'], $inputs['value'], $inputs['description']??null);

        return $this->sendSuccess('feature updated successfully');
    }

    public function destroy(Request $request, Organization $org)
    {
        $feature = $org->getFeature($request->name);
        if( $feature ) {
            $org->deleteFeature($feature->id);
            return $this->sendSuccess("feature removed");
        }

        return $this->sendError("Failed to remove feature");
    }
}