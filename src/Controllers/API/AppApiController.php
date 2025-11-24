<?php 
namespace Codizium\CocoCore\Controllers\API;

use Codizium\CocoCore\Controllers\BaseController;
use Codizium\CocoCore\Models\Organization;

class AppApiController extends BaseController
{

    public function index(Organization $organization)
    {
        return $this->sendResponse([
            'app_name' => config('coco.name'),
            'api_version'=> config('coco.api_version'),
            'endpoint'=> $organization?->website?? config('coco.url'),
            'locale'=> config('coco.locale'),
            'timezome'=> config('coco.timezone'),
            'status' => 'up'
        ],"api active");
    }
    public function health(Organization $organization)
    {
        return $this->sendResponse($organization,"strong");
    }
}