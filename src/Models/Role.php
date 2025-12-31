<?php
namespace Codizium\CocoCore\Models;

use Codizium\CocoCore\Traits\BelongsToOrganization;
use Codizium\CocoCore\Traits\HasCuid;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Permission\Models\Role as R;

class Role extends R 
{
    use HasCuid,
        SoftDeletes,
        BelongsToOrganization;
}