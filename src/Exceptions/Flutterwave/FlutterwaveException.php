<?php

namespace Codizium\CocoCore\Exceptions\Flutterwave;

use Codizium\CocoCore\Exceptions\BaseException;

/**
 * Base exception for all Flutterwave-related errors.
 * 
 * This exception provides a standardized way to handle Flutterwave API errors,
 * ensuring consistent error handling and logging across the application.
 */
abstract class FlutterwaveException extends BaseException
{
    /**
     * Get the default error code for Flutterwave exceptions.
     * 
     * @return string
     */
    abstract protected function getDefaultErrorCode(): string;

    /**
     * Get the default HTTP status code for Flutterwave exceptions.
     * 
     * @return int
     */
    abstract protected function getDefaultStatusCode(): int;

    /**
     * Get the Flutterwave error message.
     * 
     * @return string
     */
    public function getFlutterwaveMessage(): string
    {
        return $this->getMessage();
    }

    /**
     * Get the Flutterwave error code.
     * 
     * @return string|null
     */
    public function getFlutterwaveErrorCode(): ?string
    {
        return $this->context['flutterwave_error_code'] ?? null;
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
