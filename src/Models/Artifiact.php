<?php

namespace Codizium\CocoCore\Models;


class Artifiact extends BaseModel
{
    protected $table = 'i_artifacts';
    protected $fillable = [
        'model_id',
        'model_type',
        'name',
        'value',
        'description',
        'type',
        'metadata'
    ];

    protected $casts = [
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'deleted_at' => 'datetime',
        'id' => 'string',
        'model_id' => 'string',
        'model_type' => 'string',
        'name' => 'string',
        'value' => 'string',
        'description' => 'string',
        'type' => 'string',
        'metadata' => 'array'
    ];
}
