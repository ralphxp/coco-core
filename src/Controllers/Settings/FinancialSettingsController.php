<?php

namespace Codizium\Core\Controllers\Settings;

use Codizium\Core\Controllers\BaseController;
use Codizium\Core\Models\Organization;

class FinancialSettingsController extends BaseController
{
    public function index(Organization $Organization)
    {
        return view('illimi-core::settings.finance.index', ['Organization' => $Organization]);
    }
}
