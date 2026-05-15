<?php
namespace Codizium\Core\Models;

use Codizium\Core\Traits\BelongsToOrganization;
use Codizium\Core\Traits\HasCuid;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Permission\Models\Role as R;

class Role extends R 
{
    use BelongsToOrganization;

    protected bool $skipOrganizationScopeOnFetch = true;
    protected bool $skipOrganizationScopeCreate = false;
}
