<?php

namespace Codizium\Core\Listeners;

use Codizium\Core\Jobs\PublishRealtimeEventJob;
use Codizium\Core\Models\RealtimeEventOutbox;
use Illuminate\Broadcasting\Channel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;

class PublishRealtimeEventListener
{
    public function handle(string $eventName, array $data): void
    {
        if (!config('firebase.realtime.publish_enabled', true)) {
            return;
        }

        if (empty(config('firebase.firestore.project_id'))) {
            return;
        }

        if (empty($data)) {
            return;
        }

        $event = $data[0];
        if (!$event instanceof ShouldBroadcast && !$event instanceof ShouldBroadcastNow) {
            return;
        }

        $payload = method_exists($event, 'broadcastWith')
            ? (array) $event->broadcastWith()
            : [];

        $eventKey = method_exists($event, 'broadcastAs')
            ? (string) $event->broadcastAs()
            : class_basename($event);

        $organizationId = $payload['organization_id'] ?? $this->extractOrganizationId($event);
        $targetUserId = $this->extractTargetUserId($event, $payload);

        $record = RealtimeEventOutbox::create([
            'event' => $eventKey,
            'organization_id' => $organizationId,
            'target_user_id' => $targetUserId,
            'payload' => $payload,
            'attempts' => 0,
        ]);

        PublishRealtimeEventJob::dispatch($record->id);
    }

    private function extractTargetUserId(object $event, array $payload): ?string
    {
        $candidate = $payload['target_user_id']
            ?? $payload['user_id']
            ?? ($payload['account']['user_id'] ?? null)
            ?? ($payload['deposit']['user_id'] ?? null)
            ?? ($payload['withdrawal']['user_id'] ?? null);

        if (!empty($candidate)) {
            return (string) $candidate;
        }

        if (!method_exists($event, 'broadcastOn')) {
            return null;
        }

        $channels = (array) $event->broadcastOn();
        foreach ($channels as $channel) {
            $name = $channel instanceof Channel ? $channel->name : (string) $channel;
            if (str_starts_with($name, 'users.')) {
                return (string) substr($name, strlen('users.'));
            }
            if (str_contains($name, 'users.')) {
                $parts = explode('users.', $name);
                $candidate = end($parts);
                if (!empty($candidate)) {
                    return (string) $candidate;
                }
            }
        }

        return null;
    }

    private function extractOrganizationId(object $event): ?string
    {
        if (!method_exists($event, 'broadcastOn')) {
            return null;
        }

        $channels = (array) $event->broadcastOn();
        foreach ($channels as $channel) {
            $name = $channel instanceof Channel ? $channel->name : (string) $channel;
            if (str_contains($name, '.organization.')) {
                $parts = explode('.organization.', $name);
                $candidate = end($parts);
                if (!empty($candidate)) {
                    return (string) $candidate;
                }
            }
        }

        return null;
    }
}
