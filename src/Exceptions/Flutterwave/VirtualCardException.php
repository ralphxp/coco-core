<?php

namespace Codizium\CocoCore\Exceptions\Flutterwave;

/**
 * Exception thrown when a virtual card operation fails.
 * 
 * This exception covers virtual card creation, management,
 * and funding operations.
 */
class VirtualCardException extends FlutterwaveException
{
    /**
     * Get the default error code.
     * 
     * @return string
     */
    protected function getDefaultErrorCode(): string
    {
        return 'FLW_VIRTUAL_CARD_ERROR';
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
     * Create an exception for card creation failure.
     * 
     * @param string $message
     * @param array $context
     * @return self
     */
    public static function creationFailed(string $message = 'Failed to create virtual card', array $context = []): self
    {
        return new static($message, 400, null, array_merge($context, [
            'flutterwave_error_code' => 'CARD_CREATION_FAILED',
            'error_type' => 'card_creation_failed'
        ]));
    }

    /**
     * Create an exception for card not found.
     * 
     * @param string $message
     * @param array $context
     * @return self
     */
    public static function cardNotFound(string $message = 'Virtual card not found', array $context = []): self
    {
        return new static($message, 404, null, array_merge($context, [
            'flutterwave_error_code' => 'CARD_NOT_FOUND',
            'error_type' => 'card_not_found'
        ]));
    }

    /**
     * Create an exception for insufficient funds for funding.
     * 
     * @param string $message
     * @param array $context
     * @return self
     */
    public static function insufficientFundsForFunding(string $message = 'Insufficient funds to fund card', array $context = []): self
    {
        return new static($message, 400, null, array_merge($context, [
            'flutterwave_error_code' => 'INSUFFICIENT_FUNDS',
            'error_type' => 'insufficient_funds'
        ]));
    }

    /**
     * Create an exception for card already terminated.
     * 
     * @param string $message
     * @param array $context
     * @return self
     */
    public static function cardAlreadyTerminated(string $message = 'Card has already been terminated', array $context = []): self
    {
        return new static($message, 400, null, array_merge($context, [
            'flutterwave_error_code' => 'CARD_ALREADY_TERMINATED',
            'error_type' => 'card_already_terminated'
        ]));
    }
}
