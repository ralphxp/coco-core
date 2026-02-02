<?php

namespace Codizium\CocoCore\Exceptions\Flutterwave;

/**
 * Exception thrown when a transfer operation fails.
 * 
 * This exception covers transfer-related errors including bank transfers,
 * beneficiary management, and payout operations.
 */
class TransferException extends FlutterwaveException
{
    /**
     * Get the default error code.
     * 
     * @return string
     */
    protected function getDefaultErrorCode(): string
    {
        return 'FLW_TRANSFER_ERROR';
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
     * Create a transfer exception for insufficient balance.
     * 
     * @param string $message
     * @param array $context
     * @return self
     */
    public static function insufficientBalance(string $message = 'Insufficient balance for transfer', array $context = []): self
    {
        return new static($message, 400, null, array_merge($context, [
            'flutterwave_error_code' => 'INSUFFICIENT_BALANCE',
            'error_type' => 'insufficient_balance'
        ]));
    }

    /**
     * Create a transfer exception for invalid account details.
     * 
     * @param string $message
     * @param array $context
     * @return self
     */
    public static function invalidAccount(string $message = 'Invalid account details', array $context = []): self
    {
        return new static($message, 400, null, array_merge($context, [
            'flutterwave_error_code' => 'INVALID_ACCOUNT',
            'error_type' => 'invalid_account'
        ]));
    }

    /**
     * Create a transfer exception for beneficiary not found.
     * 
     * @param string $message
     * @param array $context
     * @return self
     */
    public static function beneficiaryNotFound(string $message = 'Beneficiary not found', array $context = []): self
    {
        return new static($message, 404, null, array_merge($context, [
            'flutterwave_error_code' => 'BENEFICIARY_NOT_FOUND',
            'error_type' => 'beneficiary_not_found'
        ]));
    }

    /**
     * Create a transfer exception for transfer limit exceeded.
     * 
     * @param string $message
     * @param array $context
     * @return self
     */
    public static function transferLimitExceeded(string $message = 'Transfer limit exceeded', array $context = []): self
    {
        return new static($message, 400, null, array_merge($context, [
            'flutterwave_error_code' => 'TRANSFER_LIMIT_EXCEEDED',
            'error_type' => 'transfer_limit_exceeded'
        ]));
    }
}
