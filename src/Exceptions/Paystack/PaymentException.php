<?php

namespace Codizium\CocoCore\Exceptions\Paystack;

/**
 * Exception thrown when a payment operation fails.
 * 
 * This exception covers payment processing errors including card payments,
 * bank transfers, and other payment-related operations.
 */
class PaymentException extends PaystackException
{
    /**
     * Get the default error code.
     * 
     * @return string
     */
    protected function getDefaultErrorCode(): string
    {
        return 'PSK_PAYMENT_ERROR';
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
     * Create a payment exception for insufficient funds.
     * 
     * @param string $message
     * @param array $context
     * @return self
     */
    public static function insufficientFunds(string $message = 'Insufficient funds for payment', array $context = []): self
    {
        return new static($message, 400, null, array_merge($context, [
            'paystack_error_code' => 'INSUFFICIENT_FUNDS',
            'error_type' => 'insufficient_funds'
        ]));
    }

    /**
     * Create a payment exception for declined transactions.
     * 
     * @param string $message
     * @param array $context
     * @return self
     */
    public static function declined(string $message = 'Payment was declined', array $context = []): self
    {
        return new static($message, 400, null, array_merge($context, [
            'paystack_error_code' => 'DECLINED',
            'error_type' => 'declined'
        ]));
    }

    /**
     * Create a payment exception for expired cards.
     * 
     * @param string $message
     * @param array $context
     * @return self
     */
    public static function expiredCard(string $message = 'Card has expired', array $context = []): self
    {
        return new static($message, 400, null, array_merge($context, [
            'paystack_error_code' => 'EXPIRED_CARD',
            'error_type' => 'expired_card'
        ]));
    }

    /**
     * Create a payment exception for invalid transaction.
     * 
     * @param string $message
     * @param array $context
     * @return self
     */
    public static function invalidTransaction(string $message = 'Invalid transaction', array $context = []): self
    {
        return new static($message, 400, null, array_merge($context, [
            'paystack_error_code' => 'INVALID_TRANSACTION',
            'error_type' => 'invalid_transaction'
        ]));
    }

    /**
     * Create a payment exception for authentication required (3DS).
     * 
     * @param string $message
     * @param array $context
     * @return self
     */
    public static function authenticationRequired(string $message = 'Additional authentication required', array $context = []): self
    {
        return new static($message, 400, null, array_merge($context, [
            'paystack_error_code' => 'AUTHENTICATION_REQUIRED',
            'error_type' => 'authentication_required'
        ]));
    }
}
