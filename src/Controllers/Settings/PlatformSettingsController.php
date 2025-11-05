<?php

namespace Codizium\CocoCore\Controllers\Settings;

use Codizium\CocoCore\Controllers\BaseController;
use Codizium\CocoCore\Models\Organization;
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
