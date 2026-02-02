<?php

namespace Codizium\CocoCore\Exceptions\Flutterwave;

/**
 * Exception thrown when a subscription operation fails.
 * 
 * This exception covers subscription management errors including
 * creating, updating, and canceling subscriptions.
 */
class SubscriptionException extends FlutterwaveException
{
    /**
     * Get the default error code.
     * 
     * @return string
     */
    protected function getDefaultErrorCode(): string
    {
        return 'FLW_SUBSCRIPTION_ERROR';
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
     * Create an exception for subscription not found.
     * 
     * @param string $message
     * @param array $context
     * @return self
     */
    public static function notFound(string $message = 'Subscription not found', array $context = []): self
    {
        return new static($message, 404, null, array_merge($context, [
            'flutterwave_error_code' => 'SUBSCRIPTION_NOT_FOUND',
            'error_type' => 'subscription_not_found'
        ]));
    }

    /**
     * Create an exception for subscription already canceled.
     * 
     * @param string $message
     * @param array $context
     * @return self
     */
    public static function alreadyCanceled(string $message = 'Subscription has already been canceled', array $context = []): self
    {
        return new static($message, 400, null, array_merge($context, [
            'flutterwave_error_code' => 'SUBSCRIPTION_ALREADY_CANCELED',
            'error_type' => 'subscription_already_canceled'
        ]));
    }

    /**
     * Create an exception for subscription creation failed.
     * 
     * @param string $message
     * @param array $context
     * @return self
     */
    public static function creationFailed(string $message = 'Failed to create subscription', array $context = []): self
    {
        return new static($message, 400, null, array_merge($context, [
            'flutterwave_error_code' => 'SUBSCRIPTION_CREATION_FAILED',
            'error_type' => 'subscription_creation_failed'
        ]));
    }

    /**
     * Create an exception for invalid plan.
     * 
     * @param string $message
     * @param array $context
     * @return self
     */
    public static function invalidPlan(string $message = 'Invalid subscription plan', array $context = []): self
    {
        return new static($message, 400, null, array_merge($context, [
            'flutterwave_error_code' => 'INVALID_PLAN',
            'error_type' => 'invalid_plan'
        ]));
    }
}
