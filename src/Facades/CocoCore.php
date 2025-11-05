<?php

namespace Codizium\CocoCore\Facades;

use Illuminate\Support\Facades\Facade;

class CocoCore extends Facade {
    protected static function getFacadeAccessor() {
        return "coco-core";
    }
}
