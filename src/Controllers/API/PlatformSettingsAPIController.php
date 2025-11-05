<?php

namespace Codizium\CocoCore\Controllers\API;

use Codizium\CocoCore\Controllers\BaseController;
use Codizium\CocoCore\Models\Organization;
use Illuminate\Http\Request;

class PlatformSettingsAPIController extends BaseController
{
    public function updateOrganizationInfo(Request $request, $id)
    {

        $Organization = \Codizium\CocoCore\Models\Organization::find($id);
        $Organization->fill($request->input());
        $Organization->save();

        return $this->sendSuccess('Organization information updated successfully.');
    }

    public function updateOrganizationAddress(Request $request, $id)
    {

        $Organization = \Codizium\CocoCore\Models\Organization::find($id);
        $Organization->address = $request->input('address');
        $Organization->city = $request->input('city');
        $Organization->state = $request->input('state');
        $Organization->zip = $request->input('zip');
        $Organization->country = $request->input('country');
        $Organization->save();

        return $this->sendSuccess('Organization address updated successfully.');
    }

    public function updatePreferences(Organization $Organization, Request $request)
    {
        foreach ($request->except(['_token', '_method', 'Organization']) as $key => $value) {
            if (!is_null($value))
                $Organization->setArtifactValue($key, $value);
        }

        $Organization->save();


        return $this->sendSuccess('Organization preferences updated successfully.');
    }

    public function updateSeo(Organization $Organization, Request $request, $id)
    {


        foreach ($request->except(['_token', '_method', 'Organization']) as $key => $value) {
            if (!is_null($value))
                $Organization->setArtifactValue($key, $value);
        }
        $Organization->save();

        if ($request->hasFile('og_image')) {
            $Organization->attach($request->file('og_image'), 'og_image');
        }

        return $this->sendSuccess('SEO settings updated successfully.');
    }
}
