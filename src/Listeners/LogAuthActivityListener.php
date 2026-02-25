<?php

namespace Codizium\Core\Listeners;

use Codizium\Core\Events\AuthActivityChanged;
use Illuminate\Support\Facades\Log;

class LogAuthActivityListener
{
    public function handle(AuthActivityChanged $event): void
    {
        Log::info('Auth activity event dispatched', [
            'action' => $event->action,
            'organization_id' => $event->payload['organization_id'] ?? null,
            'user_id' => $event->payload['user_id'] ?? null,
            'source' => $event->payload['source'] ?? 'web',
            'ip' => $event->payload['ip'] ?? null,
        ]);
    }
}

