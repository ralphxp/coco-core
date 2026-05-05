<?php

namespace Codizium\Core\Services;

use Illuminate\Support\Facades\Log;

class FcmNotificationService
{
    /**
     * Send a notification to a single device.
     */
    public function sendToDevice(
        string $token,
        string $title,
        string $body,
        array $data = []
    ): void {
        $this->logSkip('device', [
            'token'        => $this->maskToken($token),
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
    ): void {
        foreach ($tokens as $token) {
            $this->sendToDevice((string) $token, $title, $body, $data);
        }
    }

    /**
     * Send a notification to a topic.
     */
    public function sendToTopic(
        string $topic,
        string $title,
        string $body,
        array $data = []
    ): void {
        $this->logSkip('topic', [
            'topic'        => $topic,
            'notification' => compact('title', 'body'),
            'data'         => array_map('strval', $data),
        ]);
    }

    /**
     * Send a data-only (silent) notification to a device.
     */
    public function sendSilentToDevice(string $token, array $data): void
    {
        $this->logSkip('silent_device', [
            'token' => $this->maskToken($token),
            'data'  => array_map('strval', $data),
        ]);
    }

    /**
     * Firebase/FCM has been removed from the system.
     * Keep this service as a no-op so existing notification jobs can continue
     * to run without failing.
     */
    public function send(array $message): void
    {
        $this->logSkip('raw', $message);
    }

    private function logSkip(string $kind, array $payload): void
    {
        Log::info('Push notification skipped (Firebase removed)', [
            'kind' => $kind,
            'payload' => $payload,
        ]);
    }

    private function maskToken(string $token): string
    {
        $token = trim($token);
        if ($token === '') {
            return '';
        }
        $visible = 6;
        if (strlen($token) <= $visible) {
            return str_repeat('*', strlen($token));
        }

        return str_repeat('*', max(0, strlen($token) - $visible)) . substr($token, -$visible);
    }
}
