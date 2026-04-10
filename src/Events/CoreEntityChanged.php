<?php

namespace Codizium\Core\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class CoreEntityChanged implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public readonly string $entity;
    public readonly string $action;
    public readonly array $payload;

    public function __construct(string $entity, string $action, array $payload = [])
    {
        $this->entity = $entity;
        $this->action = $action;

        $actor = auth()->user();
        if ($actor) {
            $payload['actor_user_id'] = $payload['actor_user_id'] ?? $actor->id;
            $payload['actor_name'] = $payload['actor_name'] ?? ($actor->name ?? null);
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
        return 'core.entity.changed';
    }

    public function broadcastWith(): array
    {
        return [
            'entity' => $this->entity,
            'action' => $this->action,
            'id' => $this->payload['id'] ?? null,
            'organization_id' => $this->payload['organization_id'] ?? null,
            'name' => $this->payload['name'] ?? null,
            'description' => $this->payload['description'] ?? null,
            'type' => $this->payload['type'] ?? null,
            'validity' => $this->payload['validity'] ?? null,
            'price' => $this->payload['price'] ?? null,
            'discount_rate' => $this->payload['discount_rate'] ?? null,
            'discount_amount' => $this->payload['discount_amount'] ?? null,
            'features' => $this->payload['features'] ?? [],
            'meta_data' => $this->payload['meta_data'] ?? null,
            'email' => $this->payload['email'] ?? null,
            'username' => $this->payload['username'] ?? null,
            'phone' => $this->payload['phone'] ?? null,
            'status' => $this->payload['status'] ?? null,
            'roles' => $this->payload['roles'] ?? [],
            'permissions' => $this->payload['permissions'] ?? [],
            'created_at' => $this->payload['created_at'] ?? null,
            'updated_at' => $this->payload['updated_at'] ?? null,
            'previous_status' => $this->payload['previous_status'] ?? null,
            'previous_roles' => $this->payload['previous_roles'] ?? null,
            'previous_permissions' => $this->payload['previous_permissions'] ?? null,
            'previous_name' => $this->payload['previous_name'] ?? null,
            'previous_email' => $this->payload['previous_email'] ?? null,
            'previous_phone' => $this->payload['previous_phone'] ?? null,
            'meta' => $this->payload['meta'] ?? null,
            'actor_user_id' => $this->payload['actor_user_id'] ?? null,
            'actor_name' => $this->payload['actor_name'] ?? null,
            'at' => now()->toISOString(),
        ];
    }
}
