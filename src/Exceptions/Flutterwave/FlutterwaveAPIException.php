<?php

namespace Codizium\CocoCore\Exceptions\Flutterwave;

/**
 * Exception thrown when the Flutterwave API returns an error.
 * 
 * This is the base exception for all API-level errors including
 * authentication failures, rate limiting, and general API errors.
 */
class FlutterwaveAPIException extends FlutterwaveException
{
    /**
     * Get the default error code.
     * 
     * @return string
     */
    protected function getDefaultErrorCode(): string
    {
        return 'FLW_API_ERROR';
    }

    /**
     * Get the default HTTP status code.
     * 
     * @return int
     */
    protected function getDefaultStatusCode(): int
    {
        return 500;
    }

    /**
     * Create an exception for authentication failure.
     * 
     * @param string $message
     * @param array $context
     * @return self
     */
    public static function authenticationFailed(string $message = 'Flutterwave API authentication failed', array $context = []): self
    {
        return new static($message, 401, null, array_merge($context, [
            'flutterwave_error_code' => 'AUTHENTICATION_FAILED',
            'error_type' => 'authentication_failed'
        ]));
    }

    /**
     * Create an exception for rate limiting.
     * 
     * @param string $message
     * @param array $context
     * @return self
     */
    public static function rateLimited(string $message = 'Too many requests to Flutterwave API', array $context = []): self
    {
        return new static($message, 429, null, array_merge($context, [
            'flutterwave_error_code' => 'RATE_LIMITED',
            'error_type' => 'rate_limited'
        ]));
    }

    /**
     * Create an exception for invalid request.
     * 
     * @param string $message
     * @param array $context
     * @return self
     */
    public static function invalidRequest(string $message = 'Invalid request to Flutterwave API', array $context = []): self
    {
        return new static($message, 400, null, array_merge($context, [
            'flutterwave_error_code' => 'INVALID_REQUEST',
            'error_type' => 'invalid_request'
        ]));
    }

    /**
     * Create an exception for server error.
     * 
     * @param string $message
     * @param array $context
     * @return self
     */
    public static function serverError(string $message = 'Flutterwave API server error', array $context = []): self
    {
        return new static($message, 500, null, array_merge($context, [
            'flutterwave_error_code' => 'SERVER_ERROR',
            'error_type' => 'server_error'
        ]));
    }

    /**
     * Create an exception for network error.
     * 
     * @param string $message
     * @param array $context
     * @return self
     */
    public static function networkError(string $message = 'Network error communicating with Flutterwave API', array $context = []): self
    {
        return new static($message, 500, null, array_merge($context, [
            'flutterwave_error_code' => 'NETWORK_ERROR',
            'error_type' => 'network_error'
        ]));
    }
}
