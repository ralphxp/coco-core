<?php

namespace Codizium\Core\Services;

use Google\Auth\Credentials\ServiceAccountCredentials;
use GuzzleHttp\Client;

class FirestoreRealtimePublisher
{
    private string $projectId;
    private string $database;
    private string $collection;
    private int $ttlSeconds;
    private string $keyFilePath;

    public function __construct()
    {
        $this->keyFilePath  = config('firebase.firestore.credentials');
        $this->projectId    = config('firebase.firestore.project_id');
        $this->database     = config('firebase.firestore.database', '(default)');
        $this->collection   = config('firebase.realtime.collection', 'realtime_events');
        $this->ttlSeconds   = (int) config('firebase.realtime.ttl_seconds', 3600);
    }

    public function publish(string $id, array $payload): void
    {
        $payload['expires_at'] = now()->addSeconds($this->ttlSeconds)->toISOString();

        $token = $this->getAccessToken();

        $fields = [];
        foreach ($payload as $key => $value) {
            $fields[$key] = $this->toFirestoreValue($value);
        }

        $url = sprintf(
            'https://firestore.googleapis.com/v1/projects/%s/databases/%s/documents/%s/%s',
            $this->projectId,
            urlencode($this->database),
            $this->collection,
            $id
        );

        (new Client())->patch($url, [
            'headers' => ['Authorization' => "Bearer $token"],
            'json'    => ['fields' => $fields],
        ]);
    }

    private function getAccessToken(): string
    {
        $creds = new ServiceAccountCredentials(
            ['https://www.googleapis.com/auth/datastore'],
            json_decode(file_get_contents($this->keyFilePath), true)
        );

        return $creds->fetchAuthToken()['access_token'];
    }

    private function toFirestoreValue(mixed $value): array
    {
        return match (true) {
            is_bool($value)   => ['booleanValue'  => $value],
            is_int($value)    => ['integerValue'  => (string) $value],
            is_float($value)  => ['doubleValue'   => $value],
            is_null($value)   => ['nullValue'     => null],
            is_array($value)  => ['mapValue'      => ['fields' => array_map(
                fn($v) => $this->toFirestoreValue($v), $value
            )]],
            default           => ['stringValue'   => (string) $value],
        };
    }
}