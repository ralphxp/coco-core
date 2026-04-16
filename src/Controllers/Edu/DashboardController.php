<?php

namespace Codizium\Core\Controllers\Edu;

use Codizium\Core\Controllers\BaseController;

class DashboardController extends BaseController
{
    public function index(...$args)
    {
        return app(\Illimi\IllimiCore\Controllers\Edu\DashboardController::class)->index(...$args);
    }
}
