<?php

namespace Codizium\Core\Models;

use Codizium\Core\Traits\BelongsToOrganization;
use Codizium\Core\Traits\HasCuid;
use Illuminate\Database\Eloquent\Relations\Pivot;
use Illuminate\Database\Eloquent\SoftDeletes;

abstract class BasePivotModel extends Pivot
{
    use SoftDeletes, HasCuid, BelongsToOrganization;
    protected $keyType = 'string';
    protected $primaryKey = 'id';
    public $incrementing = false;
}
