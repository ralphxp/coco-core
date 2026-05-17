<?php

namespace Codizium\Core\Controllers\Web;

use Illuminate\Routing\Controller;
use Illuminate\View\View;

class CoreWebController extends Controller
{
    public function index(): View
    {
        // Legacy blade dashboard (heavy DB props). The edu-portal dashboard is API-driven.
        return redirect()->route('home');
    }

    public function users(): View
    {
        // Users are managed via the API-driven Settings -> Users screen.
        return redirect()->route('users.index');
    }

}
