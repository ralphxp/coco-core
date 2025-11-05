<?php

namespace Codizium\CocoCore\Controllers\Settings;

use Codizium\CocoCore\Controllers\BaseController;
use Codizium\CocoCore\Models\Organization;

class FinancialSettingsController extends BaseController
{
    public function index(Organization $Organization)
    {
        return view('illimi-core::settings.finance.index', ['Organization' => $Organization]);
    }
}
