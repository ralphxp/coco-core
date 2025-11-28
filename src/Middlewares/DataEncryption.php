<?php

namespace Codizium\CocoCore\Middlewares;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Log;

class DataEncryption
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure(\Illuminate\Http\Request): (\Illuminate\Http\Response|\Illuminate\Http\RedirectResponse)  $next
     * @return \Illuminate\Http\Response|\Illuminate\Http\RedirectResponse
     */
    public function handle(Request $request, Closure $next)
    {
        // Define sensitive fields that should be encrypted
        $sensitiveFields = config('coco.sensitive_fields', [
            'password',
            'ssn',
            'credit_card',
            'bank_account',
            'api_key',
            'secret_key',
            'private_key'
        ]);

        $input = $request->all();
        $encryptedInput = $this->encryptSensitiveData($input, $sensitiveFields);

        // Replace request input with encrypted data
        $request->merge($encryptedInput);

        $response = $next($request);

        // If response contains sensitive data, encrypt it
        if ($response->getStatusCode() === 200 && method_exists($response, 'getData')) {
            $responseData = $response->getData(true);
            if (is_array($responseData)) {
                $encryptedResponse = $this->encryptSensitiveData($responseData, $sensitiveFields);
                $response->setData($encryptedResponse);
            }
        }

        return $response;
    }

    /**
     * Encrypt sensitive data fields
     */
    private function encryptSensitiveData(array $data, array $sensitiveFields): array
    {
        $encrypted = [];

        foreach ($data as $key => $value) {
            if (is_string($value) && $this->isSensitiveField($key, $sensitiveFields)) {
                try {
                    $encrypted[$key] = Crypt::encryptString($value);
                    Log::info('Data Encryption: Field encrypted', ['field' => $key]);
                } catch (\Exception $e) {
                    Log::error('Data Encryption: Failed to encrypt field', [
                        'field' => $key,
                        'error' => $e->getMessage()
                    ]);
                    $encrypted[$key] = $value; // Keep original if encryption fails
                }
            } elseif (is_array($value)) {
                $encrypted[$key] = $this->encryptSensitiveData($value, $sensitiveFields);
            } else {
                $encrypted[$key] = $value;
            }
        }

        return $encrypted;
    }

    /**
     * Check if field is sensitive
     */
    private function isSensitiveField(string $field, array $sensitiveFields): bool
    {
        foreach ($sensitiveFields as $pattern) {
            if (str_contains(strtolower($field), strtolower($pattern))) {
                return true;
            }
        }
        return false;
    }
}