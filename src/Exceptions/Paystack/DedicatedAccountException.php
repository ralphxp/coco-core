<?php

namespace Codizium\CocoCore\Exceptions\Paystack;

/**
 * Exception thrown when a dedicated account operation fails.
 * 
 * This exception covers dedicated account errors including
 * creation, assignment, and management operations.
 */
class DedicatedAccountException extends PaystackException
{
    /**
     * Get the default error code.
     * 
     * @return string
     */
    protected function getDefaultErrorCode(): string
    {
        return 'PSK_DEDICATED_ACCOUNT_ERROR';
    }

    /**
     * Get the default HTTP status code.
     * 
     * @return int
     */
    protected function getDefaultStatusCode(): int
    {
        return 400;
    }

    /**
     * Create an exception for account creation failure.
     * 
     * @param string $message
     * @param array $context
     * @return self
     */
    public static function creationFailed(string $message = 'Failed to create dedicated account', array $context = []): self
    {
        return new static($message, 400, null, array_merge($context, [
            'paystack_error_code' => 'ACCOUNT_CREATION_FAILED',
            'error_type' => 'account_creation_failed'
        ]));
    }

    /**
     * Create an exception for account not found.
     * 
     * @param string $message
     * @param array $context
     * @return self
     */
    public static function notFound(string $message = 'Dedicated account not found', array $context = []): self
    {
        return new static($message, 404, null, array_merge($context, [
            'paystack_error_code' => 'ACCOUNT_NOT_FOUND',
            'error_type' => 'account_not_found'
        ]));
    }

    /**
     * Create an exception for assignment failure.
     * 
     * @param string $message
     * @param array $context
     * @return self
     */
    public static function assignmentFailed(string $message = 'Failed to assign dedicated account', array $context = []): self
    {
        return new static($message, 400, null, array_merge($context, [
            'paystack_error_code' => 'ASSIGNMENT_FAILED',
            'error_type' => 'assignment_failed'
        ]));
    }

    /**
     * Create an exception for deactivation failure.
     * 
     * @param string $message
     * @param array $context
     * @return self
     */
    public static function deactivationFailed(string $message = 'Failed to deactivate dedicated account', array $context = []): self
    {
        return new static($message, 400, null, array_merge($context, [
            'paystack_error_code' => 'DEACTIVATION_FAILED',
            'error_type' => 'deactivation_failed'
        ]));
    }
}
