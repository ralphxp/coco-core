<?php

namespace Codizium\CocoCore\Exceptions\Flutterwave;

/**
 * Exception thrown when a bill payment operation fails.
 * 
 * This exception covers bill payment errors including airtime,
 * data, electricity, and other bill categories.
 */
class BillPaymentException extends FlutterwaveException
{
    /**
     * Get the default error code.
     * 
     * @return string
     */
    protected function getDefaultErrorCode(): string
    {
        return 'FLW_BILL_PAYMENT_ERROR';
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
     * Create an exception for invalid bill details.
     * 
     * @param string $message
     * @param array $context
     * @return self
     */
    public static function invalidBillDetails(string $message = 'Invalid bill payment details', array $context = []): self
    {
        return new static($message, 400, null, array_merge($context, [
            'flutterwave_error_code' => 'INVALID_BILL_DETAILS',
            'error_type' => 'invalid_bill_details'
        ]));
    }

    /**
     * Create an exception for bill not found.
     * 
     * @param string $message
     * @param array $context
     * @return self
     */
    public static function billNotFound(string $message = 'Bill service not found', array $context = []): self
    {
        return new static($message, 404, null, array_merge($context, [
            'flutterwave_error_code' => 'BILL_NOT_FOUND',
            'error_type' => 'bill_not_found'
        ]));
    }

    /**
     * Create an exception for payment failed.
     * 
     * @param string $message
     * @param array $context
     * @return self
     */
    public static function paymentFailed(string $message = 'Bill payment failed', array $context = []): self
    {
        return new static($message, 400, null, array_merge($context, [
            'flutterwave_error_code' => 'PAYMENT_FAILED',
            'error_type' => 'payment_failed'
        ]));
    }

    /**
     * Create an exception for invalid voucher.
     * 
     * @param string $message
     * @param array $context
     * @return self
     */
    public static function invalidVoucher(string $message = 'Invalid voucher code', array $context = []): self
    {
        return new static($message, 400, null, array_merge($context, [
            'flutterwave_error_code' => 'INVALID_VOUCHER',
            'error_type' => 'invalid_voucher'
        ]));
    }
}
