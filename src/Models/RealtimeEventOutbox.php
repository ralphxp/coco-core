<?php

namespace Codizium\Core\Models;

use Illuminate\Database\Eloquent\Model;

class RealtimeEventOutbox extends Model
{
    protected $table = 'realtime_event_outbox';

    protected $fillable = [
        'event',
        'organization_id',
        'target_user_id',
        'payload',
        'published_at',
        'attempts',
        'last_error',
    ];

    protected $casts = [
        'payload' => 'array',
        'published_at' => 'datetime',
        'attempts' => 'integer',
    ];
}
