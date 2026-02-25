<?php

namespace Codizium\Core\Controllers\Settings;

use Codizium\Core\Controllers\BaseController;
use Codizium\Core\Models\Organization;
use Illuminate\Http\Request;

class PlatformSettingsController extends BaseController
{
    public function index(Organization $Organization)
    {

        return view('illimi-core::settings.platform.index', [
            'Organization' => $Organization
        ]);
    }
}
