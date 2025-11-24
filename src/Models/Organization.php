<?php

namespace Codizium\CocoCore\Models;

use Codizium\CocoCore\Traits\HasArtifact;
use Codizium\CocoCore\Traits\HasAttachment;
use Codizium\CocoCore\Traits\HasCuid;
use Codizium\CocoCore\Traits\HasFeatures;
use Codizium\CocoCore\Traits\HasStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Permission\Traits\HasPermissions;
use Spatie\Permission\Traits\HasRoles;

class Organization extends Model
{

    use HasFeatures;
    use HasFactory,
        HasCuid,
        HasPermissions,
        HasRoles,
        SoftDeletes,
        HasAttachment,
        HasArtifact,
        HasStatus;

    protected $keyType = 'string';
    protected $primaryKey = 'id';
    public $incrementing = false;
    protected $table = 'i_organizations';
    protected $connection = 'mysql';
    protected $fillable = [
        'name',
        'address',
        'city',
        'state',
        'zip',
        'country',
        'phone',
        'email',
        'website',
        'rc_number',
        'firs_tin',
        'meta_data',
        'type',
        'database_connection'
    ];

    protected $casts = [
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'deleted_at' => 'datetime',
        'id' => 'string',
        'name' => 'string',
        'address' => 'string',
        'city' => 'string',
        'state' => 'string',
        'zip' => 'string',
        'country' => 'string',
        'phone' => 'string',
        'email' => 'string',
        'website' => 'string',
        'rc_number' => "string",
        'firs_tin' => "string",
        'meta_data' => "array",
        'database_connection' => 'bool'
    ];
}
