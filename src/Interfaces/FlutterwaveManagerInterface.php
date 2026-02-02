<?php

namespace Codizium\CocoCore\Interfaces;

use Codizium\CocoCore\Exceptions\Flutterwave\FlutterwaveAPIException;
use Codizium\CocoCore\Exceptions\Flutterwave\PaymentException;
use Codizium\CocoCore\Exceptions\Flutterwave\TransferException;
use Codizium\CocoCore\Exceptions\Flutterwave\VirtualCardException;
use Codizium\CocoCore\Exceptions\Flutterwave\BillPaymentException;
use Codizium\CocoCore\Exceptions\Flutterwave\RefundException;
use Codizium\CocoCore\Exceptions\Flutterwave\SubscriptionException;
use Illuminate\Http\Request;

/**
 * Interface for Flutterwave Payment Service Manager
 * 
 * This interface defines all the methods that must be implemented
 * by the FlutterwaveManager service class for handling Flutterwave
 * payment operations.
 */
interface FlutterwaveManagerInterface
{
    // ==================== Configuration ====================

    /**
     * Get the current environment (sandbox or live).
     * 
     * @return string
     */
    public function getEnvironment(): string;

    /**
     * Get the API base URL.
     * 
     * @return string
     */
    public function getBaseUrl(): string;

    /**
     * Get the secret key.
     * 
     * @return string
     */
    public function getSecretKey(): string;

    // ==================== Transaction References ====================

    /**
     * Generate a unique transaction reference.
     * 
     * @param string|null $prefix Optional prefix for the reference
     * @return string
     */
    public function generateTransactionReference(?string $prefix = null): string;

    // ==================== Payment Operations ====================

    /**
     * Initialize a payment.
     * 
     * @param array $data Payment data including amount, currency, customer info, etc.
     * @return array
     * @throws PaymentException
     */
    public function initializePayment(array $data): array;

    /**
     * Verify a payment by transaction reference.
     * 
     * @param string $transactionReference
     * @return array
     * @throws PaymentException
     */
    public function verifyPayment(string $transactionReference): array;

    /**
     * Verify a payment by transaction ID.
     * 
     * @param string $transactionId
     * @return array
     * @throws PaymentException
     */
    public function verifyPaymentById(string $transactionId): array;

    /**
     * Process a card payment.
     * 
     * @param array $data Card payment data
     * @return array
     * @throws PaymentException
     */
    public function processCardPayment(array $data): array;

    /**
     * Process a bank transfer payment.
     * 
     * @param array $data Bank transfer data
     * @return array
     * @throws PaymentException
     */
    public function processBankTransfer(array $data): array;

    /**
     * Process a USSD payment.
     * 
     * @param array $data USSD payment data
     * @return array
     * @throws PaymentException
     */
    public function processUssdPayment(array $data): array;

    /**
     * Process a QR code payment.
     * 
     * @param array $data QR payment data
     * @return array
     * @throws PaymentException
     */
    public function processQrPayment(array $data): array;

    // ==================== Refund Operations ====================

    /**
     * Process a refund.
     * 
     * @param string $transactionId The original transaction ID
     * @param float $amount Amount to refund (optional, defaults to full amount)
     * @param string|null $reason Reason for refund
     * @return array
     * @throws RefundException
     */
    public function processRefund(string $transactionId, ?float $amount = null, ?string $reason = null): array;

    /**
     * Get refund status.
     * 
     * @param string $refundId The refund ID
     * @return array
     * @throws RefundException
     */
    public function getRefundStatus(string $refundId): array;

    /**
     * Get all refunds for a transaction.
     * 
     * @param string $transactionId
     * @return array
     * @throws RefundException
     */
    public function getTransactionRefunds(string $transactionId): array;

    // ==================== Transfer Operations ====================

    /**
     * Initiate a transfer.
     * 
     * @param array $data Transfer data
     * @return array
     * @throws TransferException
     */
    public function initiateTransfer(array $data): array;

    /**
     * Get transfer status.
     * 
     * @param string $transferId
     * @return array
     * @throws TransferException
     */
    public function getTransferStatus(string $transferId): array;

    /**
     * Get all transfers with optional filters.
     * 
     * @param array $filters Optional filters
     * @return array
     * @throws TransferException
     */
    public function getTransfers(array $filters = []): array;

    /**
     * Retry a failed transfer.
     * 
     * @param string $transferId
     * @return array
     * @throws TransferException
     */
    public function retryTransfer(string $transferId): array;

    // ==================== Beneficiary Operations ====================

    /**
     * Create a beneficiary.
     * 
     * @param array $data Beneficiary data
     * @return array
     * @throws TransferException
     */
    public function createBeneficiary(array $data): array;

    /**
     * Get a beneficiary by ID.
     * 
     * @param string $beneficiaryId
     * @return array
     * @throws TransferException
     */
    public function getBeneficiary(string $beneficiaryId): array;

    /**
     * Get all beneficiaries.
     * 
     * @param array $filters Optional filters
     * @return array
     * @throws TransferException
     */
    public function getBeneficiaries(array $filters = []): array;

    /**
     * Delete a beneficiary.
     * 
     * @param string $beneficiaryId
     * @return bool
     * @throws TransferException
     */
    public function deleteBeneficiary(string $beneficiaryId): bool;

    // ==================== Virtual Card Operations ====================

    /**
     * Create a virtual card.
     * 
     * @param array $data Card data
     * @return array
     * @throws VirtualCardException
     */
    public function createVirtualCard(array $data): array;

    /**
     * Get virtual card details.
     * 
     * @param string $cardId
     * @return array
     * @throws VirtualCardException
     */
    public function getVirtualCard(string $cardId): array;

    /**
     * Get all virtual cards.
     * 
     * @param array $filters Optional filters
     * @return array
     * @throws VirtualCardException
     */
    public function getVirtualCards(array $filters = []): array;

    /**
     * Fund a virtual card.
     * 
     * @param string $cardId
     * @param float $amount
     * @param string $currency
     * @return array
     * @throws VirtualCardException
     */
    public function fundVirtualCard(string $cardId, float $amount, string $currency = 'NGN'): array;

    /**
     * Withdraw from a virtual card.
     * 
     * @param string $cardId
     * @param float $amount
     * @param string $currency
     * @return array
     * @throws VirtualCardException
     */
    public function withdrawFromVirtualCard(string $cardId, float $amount, string $currency = 'NGN'): array;

    /**
     * Freeze a virtual card.
     * 
     * @param string $cardId
     * @return array
     * @throws VirtualCardException
     */
    public function freezeVirtualCard(string $cardId): array;

    /**
     * Unfreeze a virtual card.
     * 
     * @param string $cardId
     * @return array
     * @throws VirtualCardException
     */
    public function unfreezeVirtualCard(string $cardId): array;

    /**
     * Terminate a virtual card.
     * 
     * @param string $cardId
     * @return array
     * @throws VirtualCardException
     */
    public function terminateVirtualCard(string $cardId): array;

    // ==================== Bill Payment Operations ====================

    /**
     * Get available bill categories.
     * 
     * @return array
     * @throws BillPaymentException
     */
    public function getBillCategories(): array;

    /**
     * Get billers for a category.
     * 
     * @param string $categoryId
     * @return array
     * @throws BillPaymentException
     */
    public function getBillers(string $categoryId): array;

    /**
     * Get bill payment items for a biller.
     * 
     * @param string $billerId
     * @return array
     * @throws BillPaymentException
     */
    public function getBillPaymentItems(string $billerId): array;

    /**
     * Pay a bill.
     * 
     * @param array $data Bill payment data
     * @return array
     * @throws BillPaymentException
     */
    public function payBill(array $data): array;

    /**
     * Get bill payment status.
     * 
     * @param string $transactionReference
     * @return array
     * @throws BillPaymentException
     */
    public function getBillPaymentStatus(string $transactionReference): array;

    // ==================== Subscription Operations ====================

    /**
     * Create a subscription.
     * 
     * @param array $data Subscription data
     * @return array
     * @throws SubscriptionException
     */
    public function createSubscription(array $data): array;

    /**
     * Get subscription details.
     * 
     * @param string $subscriptionId
     * @return array
     * @throws SubscriptionException
     */
    public function getSubscription(string $subscriptionId): array;

    /**
     * Get all subscriptions.
     * 
     * @param array $filters Optional filters
     * @return array
     * @throws SubscriptionException
     */
    public function getSubscriptions(array $filters = []): array;

    /**
     * Cancel a subscription.
     * 
     * @param string $subscriptionId
     * @return array
     * @throws SubscriptionException
     */
    public function cancelSubscription(string $subscriptionId): array;

    /**
     * Activate a subscription.
     * 
     * @param string $subscriptionId
     * @return array
     * @throws SubscriptionException
     */
    public function activateSubscription(string $subscriptionId): array;

    // ==================== Customer Management ====================

    /**
     * Create or update a customer.
     * 
     * @param array $data Customer data
     * @return array
     */
    public function createOrUpdateCustomer(array $data): array;

    /**
     * Get customer by ID.
     * 
     * @param string $customerId
     * @return array
     */
    public function getCustomer(string $customerId): array;

    /**
     * Get customer by email or phone.
     * 
     * @param string $email
     * @param string|null $phone
     * @return array
     */
    public function getCustomerByEmailOrPhone(string $email, ?string $phone = null): array;

    // ==================== Webhook Handling ====================

    /**
     * Validate a webhook signature.
     * 
     * @param Request $request
     * @return bool
     */
    public function validateWebhookSignature(Request $request): bool;

    /**
     * Parse webhook payload.
     * 
     * @param Request $request
     * @return array
     */
    public function parseWebhookPayload(Request $request): array;

    /**
     * Handle a webhook event.
     * 
     * @param Request $request
     * @return array
     */
    public function handleWebhook(Request $request): array;

    // ==================== Utility Methods ====================

    /**
     * Make an API request.
     * 
     * @param string $method HTTP method
     * @param string $endpoint API endpoint
     * @param array $data Request data
     * @return array
     * @throws FlutterwaveAPIException
     */
    public function request(string $method, string $endpoint, array $data = []): array;

    /**
     * Log an API request/response.
     * 
     * @param string $type Request or response
     * @param array $data
     * @return void
     */
    public function log(string $type, array $data): void;

    /**
     * Set custom logger.
     * 
     * @param callable $logger
     * @return void
     */
    public function setLogger(callable $logger): void;
}
