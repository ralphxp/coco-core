<?php

namespace Codizium\Core\Controllers\Settings;

use Codizium\Core\Controllers\BaseController;
use Illuminate\Http\Request;
use Inertia\Inertia;

class SystemUserController extends BaseController
{
    public function index(Request $request)
    {
        return Inertia::render('Settings/Users/Index', [
            'filters' => $request->only(['search']),
        ]);
    }

}
