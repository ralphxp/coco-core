<?php

namespace Codizium\Core\Services;

use JsonException;
use RuntimeException;

class CSecure
{
    public function __construct(
        protected ?string $serverSecret = null
    ) {
        $this->serverSecret = $serverSecret ?: (string) config('coco.secure_response.secret_key', env('CS_SERVER_SECRET_KEY', ''));
    }

    public function secureResponse(array $data, string $userId): string
    {
        $json = $this->encodeJson($data);
        $compressed = gzcompress($json, (int) config('coco.secure_response.compression_level', 9));

        if ($compressed === false) {
            throw new RuntimeException('Unable to compress secure payload.');
        }

        $iv = random_bytes(16);
        $encrypted = openssl_encrypt(
            $compressed,
            'AES-256-CBC',
            $this->deriveUserKey($userId),
            OPENSSL_RAW_DATA,
            $iv
        );

        if ($encrypted === false) {
            throw new RuntimeException('Unable to encrypt secure payload.');
        }

        return base64_encode($iv . $encrypted);
    }

    public function decodeResponse(string $payload, string $userId): array
    {
        $rawData = base64_decode($payload, true);

        if ($rawData === false || strlen($rawData) < 17) {
            throw new RuntimeException('Invalid secure payload.');
        }

        $iv = substr($rawData, 0, 16);
        $encrypted = substr($rawData, 16);

        $decrypted = openssl_decrypt(
            $encrypted,
            'AES-256-CBC',
            $this->deriveUserKey($userId),
            OPENSSL_RAW_DATA,
            $iv
        );

        if ($decrypted === false) {
            throw new RuntimeException('Unable to decrypt secure payload.');
        }

        $uncompressed = gzuncompress($decrypted);

        if ($uncompressed === false) {
            throw new RuntimeException('Unable to uncompress secure payload.');
        }

        return json_decode($uncompressed, true, 512, JSON_THROW_ON_ERROR);
    }

    public function jsonEnvelope(array $data, string $userId, string $message = 'Secure response generated successfully', int $statusCode = 200): array
    {
        return [
            'success' => true,
            'message' => $message,
            'secure' => true,
            'status_code' => $statusCode,
            'payload' => $this->secureResponse($data, $userId),
        ];
    }

    protected function deriveUserKey(string $userId): string
    {
        $secret = trim((string) $this->serverSecret);

        if ($secret === '') {
            throw new RuntimeException('CS_SERVER_SECRET_KEY is not configured.');
        }

        return hash('sha256', $userId . $secret, true);
    }

    protected function encodeJson(array $payload): string
    {
        try {
            return json_encode($payload, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        } catch (JsonException $exception) {
            throw new RuntimeException('Unable to encode secure payload as JSON.', previous: $exception);
        }
    }
}
