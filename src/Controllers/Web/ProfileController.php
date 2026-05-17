<?php
namespace Codizium\Core\Controllers\Web;

use Codizium\Core\Controllers\BaseController;
use Codizium\Core\Models\Organization;

class ProfileController extends BaseController
{
    public function index(Organization $org)
    {
        abort(410, 'This web endpoint is deprecated. Use the Profile APIs.');
    }

    public function show(Organization $org, $user)
    {
        abort(410, 'This web endpoint is deprecated. Use the Profile APIs.');
    }
}
