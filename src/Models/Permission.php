<?php
namespace Codizium\CocoCore\Models;

use Codizium\CocoCore\Traits\BelongsToOrganization;
use Codizium\CocoCore\Traits\HasCuid;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Permission\Models\Permission as P;

class Permission extends P
{
    use HasCuid,
        SoftDeletes,
        BelongsToOrganization;
}