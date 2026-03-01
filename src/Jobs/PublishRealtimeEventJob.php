<?php

namespace Codizium\Core\Jobs;

use Codizium\Core\Models\Organization;
use Codizium\Core\Models\RealtimeEventOutbox;
use Codizium\Core\Services\FirestoreRealtimePublisher;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class PublishRealtimeEventJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 5;
    public int $backoff = 30;

    public function __construct(public int $outboxId)
    {
    }

    public function handle(FirestoreRealtimePublisher $publisher): void
    {
        if (!config('firebase.realtime.publish_enabled', true)) {
            return;
        }

        if (empty(config('firebase.firestore.project_id'))) {
            Log::warning('Realtime publish skipped: FIREBASE_PROJECT_ID not set', [
                'outbox_id' => $this->outboxId,
            ]);
            return;
        }

        $record = RealtimeEventOutbox::find($this->outboxId);
        if (!$record || $record->published_at) {
            return;
        }

        $record->increment('attempts');

        $payload = $record->payload ?? [];
        $payload['event'] = $record->event;
        $payload['organization_id'] = $record->organization_id ?? app(Organization::class)?->id;
        $payload['target_user_id'] = $record->target_user_id;
        $payload['at'] = $payload['at'] ?? $record->created_at?->toISOString();

        $publisher->publish((string) $record->id, $payload);

        $record->forceFill([
            'published_at' => now(),
            'last_error' => null,
        ])->save();
    }

    public function failed(\Throwable $exception): void
    {
        $record = RealtimeEventOutbox::find($this->outboxId);
        if (!$record) {
            return;
        }

        $record->forceFill([
            'last_error' => $exception->getMessage(),
        ])->save();

        Log::warning('Realtime event publish failed', [
            'outbox_id' => $this->outboxId,
            'error' => $exception->getMessage(),
        ]);
    }
}
