<?php

namespace Codizium\CocoCore\Exceptions\Paystack;

use Codizium\CocoCore\Exceptions\BaseException;

/**
 * Base exception for all Paystack-related errors.
 * 
 * This exception provides a standardized way to handle Paystack API errors,
 * ensuring consistent error handling and logging across the application.
 */
abstract class PaystackException extends BaseException
{
    /**
     * Get the default error code.
     * 
     * @return string
     */
    abstract protected function getDefaultErrorCode(): string;

    /**
     * Get the default HTTP status code.
     * 
     * @return int
     */
    abstract protected function getDefaultStatusCode(): int;

    /**
     * Get the Paystack error message.
     * 
     * @return string
     */
    public function getPaystackMessage(): string
    {
        return $this->getMessage();
    }

    /**
     * Get the Paystack error code.
     * 
     * @return string|null
     */
    public function getPaystackErrorCode(): ?string
    {
        return $this->context['paystack_error_code'] ?? null;
    }

    /**
     * Get the transaction reference if available.
     * 
     * @return string|null
     */
    public function getTransactionReference(): ?string
    {
        return $this->context['transaction_reference'] ?? null;
    }
}
