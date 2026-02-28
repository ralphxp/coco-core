<?php

namespace Codizium\Core\Services;

use Google\Cloud\Firestore\FirestoreClient;

class FirestoreRealtimePublisher
{
    private FirestoreClient $client;
    private string $collection;
    private int $ttlSeconds;

    public function __construct()
    {
        $credentials = config('firebase.firestore.credentials');
        $projectId = config('firebase.firestore.project_id');
        $database = config('firebase.firestore.database', '(default)');

        $options = [
            'projectId' => $projectId,
            'database' => $database,
        ];

        if (!empty($credentials)) {
            $options['keyFilePath'] = $credentials;
        }

        $this->client = new FirestoreClient($options);
        $this->collection = config('firebase.realtime.collection', 'realtime_events');
        $this->ttlSeconds = (int) config('firebase.realtime.ttl_seconds', 3600);
    }

    public function publish(string $id, array $payload): void
    {
        $payload['expires_at'] = now()->addSeconds($this->ttlSeconds)->toISOString();

        $this->client
            ->collection($this->collection)
            ->document($id)
            ->set($payload);
    }
}
