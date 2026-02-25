<?php
namespace Codizium\Core\Models;

use Codizium\Core\Traits\HasStatus;

class Feature extends BaseModel
{
    use HasStatus;
    protected $table = 'i_features';
    protected $fillable = [
        'name',
        'value',
        'description',
        'type',
        'metadata',
        'model_type',
        'model_id'
    ];

    protected $casts = [
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'deleted_at' => 'datetime',
        'id' => 'string',
        'name' => 'string',
        'value' => 'boolean',
        'description' => 'string',
        'type' => 'string',
        'metadata' => 'array',
        'model_type' => 'string',
        'model_id' => 'string'
    ];
}