<?php

namespace Codizium\CocoCore\Models;

use Codizium\CocoCore\Scopes\OrganizationScope;
use Codizium\CocoCore\Traits\BelongsToOrganization;
use Codizium\CocoCore\Traits\HasArtifact;
use Codizium\CocoCore\Traits\HasAttachment;
use Codizium\CocoCore\Traits\HasCuid;
use Codizium\CocoCore\Traits\HasStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Permission\Traits\HasPermissions;
use Spatie\Permission\Traits\HasRoles;

abstract class BaseModel extends Model
{
    use HasFactory,
        HasCuid,
        HasPermissions,
        HasRoles,
        SoftDeletes,
        HasAttachment,
        HasArtifact,
        BelongsToOrganization,
        HasStatus;

    protected $keyType = 'string';
    protected $primaryKey = 'id';
    public $incrementing = false;

    protected $fillable = ['organization_id'];

    
}
