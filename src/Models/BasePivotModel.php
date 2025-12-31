<?php

namespace Codizium\CocoCore\Models;

use Codizium\CocoCore\Traits\BelongsToOrganization;
use Codizium\CocoCore\Traits\HasCuid;
use Illuminate\Database\Eloquent\Relations\Pivot;
use Illuminate\Database\Eloquent\SoftDeletes;

abstract class BasePivotModel extends Pivot
{
    use SoftDeletes, HasCuid, BelongsToOrganization;
    protected $keyType = 'string';
    protected $primaryKey = 'id';
    public $incrementing = false;
}
