<?php

namespace Codizium\CocoCore\Exceptions\Flutterwave;

/**
 * Exception thrown when a refund operation fails.
 * 
 * This exception covers refund processing errors including
 * refund eligibility, status tracking, and refund failures.
 */
class RefundException extends FlutterwaveException
{
    /**
     * Get the default error code.
     * 
     * @return string
     */
    protected function getDefaultErrorCode(): string
    {
        return 'FLW_REFUND_ERROR';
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
     * Create an exception for refund not eligible.
     * 
     * @param string $message
     * @param array $context
     * @return self
     */
    public static function notEligible(string $message = 'Transaction is not eligible for refund', array $context = []): self
    {
        return new static($message, 400, null, array_merge($context, [
            'flutterwave_error_code' => 'REFUND_NOT_ELIGIBLE',
            'error_type' => 'refund_not_eligible'
        ]));
    }

    /**
     * Create an exception for refund not found.
     * 
     * @param string $message
     * @param array $context
     * @return self
     */
    public static function notFound(string $message = 'Refund not found', array $context = []): self
    {
        return new static($message, 404, null, array_merge($context, [
            'flutterwave_error_code' => 'REFUND_NOT_FOUND',
            'error_type' => 'refund_not_found'
        ]));
    }

    /**
     * Create an exception for refund already processed.
     * 
     * @param string $message
     * @param array $context
     * @return self
     */
    public static function alreadyProcessed(string $message = 'Refund has already been processed', array $context = []): self
    {
        return new static($message, 400, null, array_merge($context, [
            'flutterwave_error_code' => 'REFUND_ALREADY_PROCESSED',
            'error_type' => 'refund_already_processed'
        ]));
    }

    /**
     * Create an exception for refund amount exceeds original transaction.
     * 
     * @param string $message
     * @param array $context
     * @return self
     */
    public static function amountExceeded(string $message = 'Refund amount exceeds original transaction amount', array $context = []): self
    {
        return new static($message, 400, null, array_merge($context, [
            'flutterwave_error_code' => 'REFUND_AMOUNT_EXCEEDED',
            'error_type' => 'refund_amount_exceeded'
        ]));
    }
}
