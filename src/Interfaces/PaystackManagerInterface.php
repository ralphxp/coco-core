<?php

namespace Codizium\CocoCore\Interfaces;

use Codizium\CocoCore\Exceptions\Paystack\PaystackAPIException;
use Codizium\CocoCore\Exceptions\Paystack\PaymentException;
use Codizium\CocoCore\Exceptions\Paystack\TransferException;
use Codizium\CocoCore\Exceptions\Paystack\RefundException;
use Codizium\CocoCore\Exceptions\Paystack\SubscriptionException;
use Codizium\CocoCore\Exceptions\Paystack\DedicatedAccountException;
use Illuminate\Http\Request;

/**
 * Interface for Paystack Payment Service Manager
 * 
 * This interface defines all the methods that must be implemented
 * by the PaystackManager service class for handling Paystack
 * payment operations.
 */
interface PaystackManagerInterface
{
    // ==================== Configuration ====================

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
     * Initialize a payment with retry logic.
     * 
     * @param array $data Payment data
     * @param int $maxRetries Maximum retry attempts
     * @param int $timeout Request timeout in seconds
     * @return array
     * @throws PaymentException
     */
    public function initializePaymentWithRetry(array $data, int $maxRetries = 2, int $timeout = 30): array;

    /**
     * Verify a transaction by reference.
     * 
     * @param string $reference Transaction reference
     * @param int $maxRetries Maximum retry attempts
     * @param int $initialDelay Initial delay in seconds
     * @return array
     * @throws PaymentException
     */
    public function verifyTransaction(string $reference, int $maxRetries = 3, int $initialDelay = 1): array;

    /**
     * List transactions with optional filters.
     * 
     * @param array $filters Optional filters
     * @return array
     * @throws PaymentException
     */
    public function listTransactions(array $filters = []): array;

    // ==================== Refund Operations ====================

    /**
     * Process a refund.
     * 
     * @param string $transactionId The original transaction ID or reference
     * @param float|null $amount Amount to refund (optional, defaults to full amount)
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

    // ==================== Transfer Operations ====================

    /**
     * Create a transfer recipient.
     * 
     * @param array $data Recipient data
     * @return array
     * @throws TransferException
     */
    public function createTransferRecipient(array $data): array;

    /**
     * Initiate a transfer.
     * 
     * @param array $data Transfer data
     * @return array
     * @throws TransferException
     */
    public function initiateTransfer(array $data): array;

    /**
     * Finalize a transfer (for OTP required transfers).
     * 
     * @param array $data Finalization data
     * @return array
     * @throws TransferException
     */
    public function finalizeTransfer(array $data): array;

    /**
     * Initiate a bulk transfer.
     * 
     * @param array $data Bulk transfer data
     * @return array
     * @throws TransferException
     */
    public function bulkTransfer(array $data): array;

    /**
     * Verify a transfer by reference.
     * 
     * @param string $reference Transfer reference
     * @param int $maxRetries Maximum retry attempts
     * @param int $initialDelay Initial delay in seconds
     * @return array
     * @throws TransferException
     */
    public function verifyTransfer(string $reference, int $maxRetries = 3, int $initialDelay = 1): array;

    /**
     * Fetch transfer details.
     * 
     * @param string $transferCode Transfer code
     * @return array
     * @throws TransferException
     */
    public function fetchTransfer(string $transferCode): array;

    // ==================== Bank Account Operations ====================

    /**
     * Resolve a NUBAN account.
     * 
     * @param array $data Account data
     * @return array
     * @throws TransferException
     */
    public function resolveNUBANAccount(array $data): array;

    /**
     * List available banks.
     * 
     * @return array
     */
    public function getBanks(): array;

    /**
     * Verify a bank account.
     * 
     * @param array $data Account data
     * @return array
     * @throws TransferException
     */
    public function verifyAccount(array $data): array;

    // ==================== Dedicated Account Operations ====================

    /**
     * Create a dedicated account.
     * 
     * @param array $data Account data
     * @return array
     * @throws DedicatedAccountException
     */
    public function createDedicatedAccount(array $data): array;

    /**
     * Assign a dedicated account.
     * 
     * @param array $data Assignment data
     * @return array
     * @throws DedicatedAccountException
     */
    public function assignDedicatedAccount(array $data): array;

    /**
     * List dedicated accounts.
     * 
     * @param array $filters Optional filters
     * @return array
     * @throws DedicatedAccountException
     */
    public function listDedicatedAccounts(array $filters = []): array;

    /**
     * Fetch a dedicated account.
     * 
     * @param string $accountNumber Account number
     * @return array
     * @throws DedicatedAccountException
     */
    public function fetchDedicatedAccount(string $accountNumber): array;

    /**
     * Query dedicated account transactions.
     * 
     * @param string $accountNumber Account number
     * @param array $filters Optional filters
     * @return array
     * @throws DedicatedAccountException
     */
    public function queryDedicatedAccountTransactions(string $accountNumber, array $filters = []): array;

    /**
     * Deactivate a dedicated account.
     * 
     * @param string $accountId Account ID
     * @return array
     * @throws DedicatedAccountException
     */
    public function deactivateDedicatedAccount(string $accountId): array;

    /**
     * Split transaction for dedicated account.
     * 
     * @param array $data Split data
     * @return array
     * @throws DedicatedAccountException
     */
    public function splitDVATransaction(array $data): array;

    /**
     * Remove split transaction from dedicated account.
     * 
     * @param array $data Split data
     * @return array
     * @throws DedicatedAccountException
     */
    public function removeSplitDVATransaction(array $data): array;

    // ==================== Customer Operations ====================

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
     * Validate customer identification.
     * 
     * @param array $data Identification data
     * @return array
     */
    public function validateBankAccount(array $data): array;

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
     * @throws PaystackAPIException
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

    /**
     * Check if verification response indicates a permanent failure.
     * 
     * @param mixed $response
     * @return bool
     */
    public function isPermanentFailure($response): bool;

    /**
     * Handle verification failure with rollback and alerting.
     * 
     * @param string $reference
     * @param string $type
     * @param array $transactionData
     * @return array
     */
    public function handleVerificationFailure(string $reference, string $type = 'transaction', array $transactionData = []): array;
}
