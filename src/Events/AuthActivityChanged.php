<?php

namespace Codizium\Core\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class AuthActivityChanged implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public readonly string $action;
    public readonly array $payload;

    public function __construct(string $action, array $payload = [])
    {
        $this->action = $action;

        $actor = auth()->user();
        if ($actor) {
            $payload['user_id'] = $payload['user_id'] ?? $actor->id;
            $payload['user_name'] = $payload['user_name'] ?? ($actor->name ?? null);
            $payload['user_email'] = $payload['user_email'] ?? ($actor->email ?? null);
            $payload['organization_id'] = $payload['organization_id'] ?? ($actor->organization_id ?? null);
        }

        $this->payload = $payload;
    }

    public function broadcastOn(): array
    {
        $organizationId = (string) ($this->payload['organization_id'] ?? 'global');
        return [new Channel("core.organization.{$organizationId}")];
    }

    public function broadcastAs(): string
    {
        return 'core.auth.activity';
    }

    public function broadcastWith(): array
    {
        return [
            'action' => $this->action,
            'organization_id' => $this->payload['organization_id'] ?? null,
            'user_id' => $this->payload['user_id'] ?? null,
            'user_name' => $this->payload['user_name'] ?? null,
            'user_email' => $this->payload['user_email'] ?? null,
            'source' => $this->payload['source'] ?? 'web',
            'guard' => $this->payload['guard'] ?? 'web',
            'ip' => $this->payload['ip'] ?? null,
            'user_agent' => $this->payload['user_agent'] ?? null,
            'meta' => $this->payload['meta'] ?? null,
            'at' => now()->toISOString(),
        ];
    }
}

