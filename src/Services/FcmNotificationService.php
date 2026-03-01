<?php

namespace Codizium\Core\Services;

use Google\Auth\Credentials\ServiceAccountCredentials;
use Illuminate\Support\Facades\Http;
use Illuminate\Http\Client\Response;

class FcmNotificationService
{
    private string $projectId;
    private string $keyFilePath;

    public function __construct()
    {
        $this->projectId   = config('firebase.firestore.project_id');
        $this->keyFilePath = config('firebase.firestore.credentials');
    }

    /**
     * Send a notification to a single device.
     */
    public function sendToDevice(
        string $token,
        string $title,
        string $body,
        array $data = []
    ): Response {
        return $this->send([
            'token'        => $token,
            'notification' => compact('title', 'body'),
            'data'         => array_map('strval', $data),
        ]);
    }

    /**
     * Send a notification to multiple devices.
     */
    public function sendToDevices(
        array $tokens,
        string $title,
        string $body,
        array $data = []
    ): array {
        return array_map(
            fn(string $token) => $this->sendToDevice($token, $title, $body, $data),
            $tokens
        );
    }

    /**
     * Send a notification to a topic.
     */
    public function sendToTopic(
        string $topic,
        string $title,
        string $body,
        array $data = []
    ): Response {
        return $this->send([
            'topic'        => $topic,
            'notification' => compact('title', 'body'),
            'data'         => array_map('strval', $data),
        ]);
    }

    /**
     * Send a data-only (silent) notification to a device.
     */
    public function sendSilentToDevice(string $token, array $data): Response
    {
        return $this->send([
            'token' => $token,
            'data'  => array_map('strval', $data),
        ]);
    }

    /**
     * Send a raw FCM message payload.
     */
    public function send(array $message): Response
    {
        $response = Http::withHeaders([
            'Authorization' => 'Bearer ' . $this->getAccessToken(),
            'Content-Type'  => 'application/json',
        ])->post(
            "https://fcm.googleapis.com/v1/projects/{$this->projectId}/messages:send",
            ['message' => $message]
        );

        $response->throw(); // throws on 4xx/5xx

        return $response;
    }

    /**
     * Get a fresh OAuth2 access token using the service account credentials.
     * Reuses the same approach as FirestoreRealtimePublisher.
     */
    private function getAccessToken(): string
    {
        $creds = new ServiceAccountCredentials(
            ['https://www.googleapis.com/auth/firebase.messaging'],
            json_decode(file_get_contents($this->keyFilePath), true)
        );

        return $creds->fetchAuthToken()['access_token'];
    }
}