<?php

namespace Codizium\CocoCore\Models;

use Codizium\CocoCore\Traits\HasFeatures;

class Organization extends BaseModel
{

    use HasFeatures;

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
