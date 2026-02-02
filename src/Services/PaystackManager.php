<?php

namespace Codizium\CocoCore\Services;

use Codizium\CocoCore\Exceptions\Paystack\PaystackAPIException;
use Codizium\CocoCore\Exceptions\Paystack\PaymentException;
use Codizium\CocoCore\Exceptions\Paystack\TransferException;
use Codizium\CocoCore\Exceptions\Paystack\RefundException;
use Codizium\CocoCore\Exceptions\Paystack\SubscriptionException;
use Codizium\CocoCore\Exceptions\Paystack\DedicatedAccountException;
use Codizium\CocoCore\Interfaces\PaystackManagerInterface;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * PaystackManager - Comprehensive Paystack API Integration
 * 
 * This service class provides a complete wrapper for all Paystack API operations
 * including payments, transfers, dedicated accounts, subscriptions, and more.
 * 
 * @package Codizium\CocoCore\Services
 * @author CocoCore Development Team
 * @version 1.0.0
 * @license MIT
 */
class PaystackManager implements PaystackManagerInterface
{
    /**
     * Base URL for Paystack API
     */
    private const BASE_URL = 'https://api.paystack.co/';

    /**
     * Default timeout for API requests
     */
    private const DEFAULT_TIMEOUT = 30;

    /**
     * Default retry count for failed requests
     */
    private const DEFAULT_RETRY_COUNT = 3;

    /**
     * The secret API key
     */
    private string $secretKey;

    /**
     * The base URL for API requests
     */
    private string $baseUrl;

    /**
     * Timeout for API requests
     */
    private int $timeout;

    /**
     * Retry count for failed requests
     */
    private int $retryCount;

    /**
     * Whether to enable logging
     */
    private bool $loggingEnabled;

    /**
     * Custom logger callable
     */
    private $customLogger = null;

    /**
     * Request ID for tracing
     */
    private string $requestId;

    /**
     * Create a new PaystackManager instance.
     * 
     * @param string $secretKey The Paystack secret key
     * @param array $options Additional options
     */
    public function __construct(string $secretKey, array $options = [])
    {
        $this->secretKey = $secretKey;
        $this->baseUrl = self::BASE_URL;
        $this->timeout = $options['timeout'] ?? self::DEFAULT_TIMEOUT;
        $this->retryCount = $options['retry_count'] ?? self::DEFAULT_RETRY_COUNT;
        $this->loggingEnabled = $options['logging'] ?? true;
        $this->requestId = $this->generateRequestId();
    }

    // ==================== Configuration Methods ====================

    /**
     * {@inheritdoc}
     */
    public function getBaseUrl(): string
    {
        return $this->baseUrl;
    }

    /**
     * {@inheritdoc}
     */
    public function getSecretKey(): string
    {
        return $this->secretKey;
    }

    /**
     * Generate a unique request ID for tracing.
     * 
     * @return string
     */
    private function generateRequestId(): string
    {
        return 'req_' . Str::random(16);
    }

    // ==================== Transaction References ====================

    /**
     * {@inheritdoc}
     */
    public function generateTransactionReference(?string $prefix = null): string
    {
        $prefix = $prefix ?? 'txn';
        $timestamp = now()->format('YmdHis');
        $random = Str::random(8);
        
        return "{$prefix}_{$timestamp}_{$random}";
    }

    // ==================== Payment Operations ====================

    /**
     * {@inheritdoc}
     */
    public function initializePayment(array $data): array
    {
        $this->validatePaymentData($data);
        
        $payload = $this->preparePaymentPayload($data);
        
        return $this->request('POST', 'transaction/initialize', $payload);
    }

    /**
     * {@inheritdoc}
     */
    public function initializePaymentWithRetry(array $data, int $maxRetries = 2, int $timeout = 30): array
    {
        $attempts = 0;
        $delay = 1;

        while ($attempts < $maxRetries) {
            try {
                return $this->initializePayment($data);
            } catch (\Exception $e) {
                $attempts++;
                $this->log('payment_retry', [
                    'attempt' => $attempts,
                    'error' => $e->getMessage(),
                    'delay' => $delay,
                ]);

                if ($attempts < $maxRetries) {
                    sleep($delay);
                    $delay *= 2;
                }
            }
        }

        throw new PaymentException('Payment initialization failed after maximum retries');
    }

    /**
     * {@inheritdoc}
     */
    public function verifyTransaction(string $reference, int $maxRetries = 3, int $initialDelay = 1): array
    {
        if (empty($reference)) {
            throw new PaymentException('Transaction reference is required');
        }

        $attempts = 0;
        $delay = $initialDelay;

        while ($attempts < $maxRetries) {
            try {
                $response = $this->request('GET', "transaction/verify/{$reference}");
                
                if ($response['status'] === true) {
                    return $response;
                }

                // If API responded but transaction failed, don't retry
                if (isset($response['status']) && $response['status'] === false) {
                    $this->log('verification_failed', [
                        'reference' => $reference,
                        'response' => $response,
                    ]);
                    return $response;
                }

                // Network error, retry
                $attempts++;
                if ($attempts < $maxRetries) {
                    sleep($delay);
                    $delay *= 2;
                }
            } catch (\Exception $e) {
                $attempts++;
                $this->log('verification_exception', [
                    'reference' => $reference,
                    'attempt' => $attempts,
                    'error' => $e->getMessage(),
                ]);

                if ($attempts < $maxRetries) {
                    sleep($delay);
                    $delay *= 2;
                } else {
                    return [
                        'status' => false,
                        'message' => 'Verification failed after maximum retries',
                        'error' => $e->getMessage(),
                    ];
                }
            }
        }

        return [
            'status' => false,
            'message' => 'Verification failed after maximum retries',
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function listTransactions(array $filters = []): array
    {
        $queryString = http_build_query($filters);
        $endpoint = 'transaction';
        
        if (!empty($queryString)) {
            $endpoint .= "?{$queryString}";
        }
        
        return $this->request('GET', $endpoint);
    }

    /**
     * Validate payment data.
     * 
     * @param array $data
     * @throws PaymentException
     */
    private function validatePaymentData(array $data): void
    {
        $requiredFields = ['amount', 'email', 'reference'];
        
        foreach ($requiredFields as $field) {
            if (!isset($data[$field]) || empty($data[$field])) {
                throw new PaymentException("Missing required field: {$field}");
            }
        }
    }

    /**
     * Prepare payment payload.
     * 
     * @param array $data
     * @return array
     */
    private function preparePaymentPayload(array $data): array
    {
        return [
            'reference' => $data['reference'],
            'amount' => $data['amount'],
            'email' => $data['email'],
            'currency' => $data['currency'] ?? 'NGN',
            'callback_url' => $data['callback_url'] ?? null,
            'metadata' => $data['metadata'] ?? [],
            'channels' => $data['channels'] ?? ['card', 'bank', 'ussd', 'qr'],
            'label' => $data['label'] ?? null,
            'first_name' => $data['first_name'] ?? null,
            'last_name' => $data['last_name'] ?? null,
            'phone' => $data['phone'] ?? null,
        ];
    }

    // ==================== Refund Operations ====================

    /**
     * {@inheritdoc}
     */
    public function processRefund(string $transactionId, ?float $amount = null, ?string $reason = null): array
    {
        if (empty($transactionId)) {
            throw new RefundException('Transaction ID is required');
        }

        $payload = [
            'transaction' => $transactionId,
        ];

        if ($amount !== null) {
            $payload['amount'] = $amount;
        }

        if ($reason !== null) {
            $payload['customer_note'] = $reason;
        }

        return $this->request('POST', 'refund', $payload);
    }

    /**
     * {@inheritdoc}
     */
    public function getRefundStatus(string $refundId): array
    {
        if (empty($refundId)) {
            throw new RefundException('Refund ID is required');
        }

        return $this->request('GET', "refund/{$refundId}");
    }

    // ==================== Transfer Operations ====================

    /**
     * {@inheritdoc}
     */
    public function createTransferRecipient(array $data): array
    {
        $this->validateRecipientData($data);

        return $this->request('POST', 'transferrecipient', $data);
    }

    /**
     * {@inheritdoc}
     */
    public function initiateTransfer(array $data): array
    {
        $this->validateTransferData($data);

        return $this->request('POST', 'transfer', $data);
    }

    /**
     * {@inheritdoc}
     */
    public function finalizeTransfer(array $data): array
    {
        $requiredFields = ['transfer_code', 'otp'];
        
        foreach ($requiredFields as $field) {
            if (!isset($data[$field]) || empty($data[$field])) {
                throw new TransferException("Missing required field: {$field}");
            }
        }

        return $this->request('POST', 'transfer/finalize_transfer', $data);
    }

    /**
     * {@inheritdoc}
     */
    public function bulkTransfer(array $data): array
    {
        if (!isset($data['transfers']) || empty($data['transfers'])) {
            throw new TransferException('Transfers array is required for bulk transfer');
        }

        return $this->request('POST', 'transfer/bulk', $data);
    }

    /**
     * {@inheritdoc}
     */
    public function verifyTransfer(string $reference, int $maxRetries = 3, int $initialDelay = 1): array
    {
        if (empty($reference)) {
            throw new TransferException('Transfer reference is required');
        }

        $attempts = 0;
        $delay = $initialDelay;

        while ($attempts < $maxRetries) {
            try {
                $response = $this->request('GET', "transfer/verify/{$reference}");
                
                if ($response['status'] === true) {
                    return $response;
                }

                if (isset($response['status']) && $response['status'] === false) {
                    return $response;
                }

                $attempts++;
                if ($attempts < $maxRetries) {
                    sleep($delay);
                    $delay *= 2;
                }
            } catch (\Exception $e) {
                $attempts++;
                if ($attempts < $maxRetries) {
                    sleep($delay);
                    $delay *= 2;
                } else {
                    return [
                        'status' => false,
                        'message' => 'Transfer verification failed after maximum retries',
                        'error' => $e->getMessage(),
                    ];
                }
            }
        }

        return [
            'status' => false,
            'message' => 'Transfer verification failed after maximum retries',
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function fetchTransfer(string $transferCode): array
    {
        if (empty($transferCode)) {
            throw new TransferException('Transfer code is required');
        }

        return $this->request('GET', "transfer/{$transferCode}");
    }

    /**
     * Validate recipient data.
     * 
     * @param array $data
     * @throws TransferException
     */
    private function validateRecipientData(array $data): void
    {
        $requiredFields = ['type', 'name', 'account_number', 'bank_code'];
        
        foreach ($requiredFields as $field) {
            if (!isset($data[$field]) || empty($data[$field])) {
                throw new TransferException("Missing required field: {$field}");
            }
        }
    }

    /**
     * Validate transfer data.
     * 
     * @param array $data
     * @throws TransferException
     */
    private function validateTransferData(array $data): void
    {
        $requiredFields = ['amount', 'recipient', 'reason'];
        
        foreach ($requiredFields as $field) {
            if (!isset($data[$field]) || empty($data[$field])) {
                throw new TransferException("Missing required field: {$field}");
            }
        }
    }

    // ==================== Bank Account Operations ====================

    /**
     * {@inheritdoc}
     */
    public function resolveNUBANAccount(array $data): array
    {
        if (!isset($data['account_number']) || !isset($data['bank_code'])) {
            throw new TransferException('Account number and bank code are required');
        }

        return $this->request('GET', "bank/resolve?account_number={$data['account_number']}&bank_code={$data['bank_code']}");
    }

    /**
     * {@inheritdoc}
     */
    public function getBanks(): array
    {
        return $this->request('GET', 'bank?currency=NGN');
    }

    /**
     * {@inheritdoc}
     */
    public function verifyAccount(array $data): array
    {
        if (!isset($data['account_number']) || !isset($data['bank_code'])) {
            throw new TransferException('Account number and bank code are required');
        }

        return $this->request('GET', "bank/resolve?account_number={$data['account_number']}&bank_code={$data['bank_code']}");
    }

    // ==================== Dedicated Account Operations ====================

    /**
     * {@inheritdoc}
     */
    public function createDedicatedAccount(array $data): array
    {
        $this->validateDedicatedAccountData($data);

        return $this->request('POST', 'dedicated_account', $data);
    }

    /**
     * {@inheritdoc}
     */
    public function assignDedicatedAccount(array $data): array
    {
        $requiredFields = ['customer', 'account_number', 'bank_code'];
        
        foreach ($requiredFields as $field) {
            if (!isset($data[$field]) || empty($data[$field])) {
                throw new DedicatedAccountException("Missing required field: {$field}");
            }
        }

        return $this->request('POST', 'dedicated_account/assign', $data);
    }

    /**
     * {@inheritdoc}
     */
    public function listDedicatedAccounts(array $filters = []): array
    {
        $queryString = http_build_query($filters);
        $endpoint = 'dedicated_account';
        
        if (!empty($queryString)) {
            $endpoint .= "?{$queryString}";
        }
        
        return $this->request('GET', $endpoint);
    }

    /**
     * {@inheritdoc}
     */
    public function fetchDedicatedAccount(string $accountNumber): array
    {
        if (empty($accountNumber)) {
            throw new DedicatedAccountException('Account number is required');
        }

        return $this->request('GET', "dedicated_account/{$accountNumber}");
    }

    /**
     * {@inheritdoc}
     */
    public function queryDedicatedAccountTransactions(string $accountNumber, array $filters = []): array
    {
        if (empty($accountNumber)) {
            throw new DedicatedAccountException('Account number is required');
        }

        $queryString = http_build_query($filters);
        $endpoint = "dedicated_account/requery?account={$accountNumber}";
        
        if (!empty($queryString)) {
            $endpoint .= "&{$queryString}";
        }
        
        return $this->request('GET', $endpoint);
    }

    /**
     * {@inheritdoc}
     */
    public function deactivateDedicatedAccount(string $accountId): array
    {
        if (empty($accountId)) {
            throw new DedicatedAccountException('Account ID is required');
        }

        return $this->request('DELETE', "dedicated_account/{$accountId}");
    }

    /**
     * {@inheritdoc}
     */
    public function splitDVATransaction(array $data): array
    {
        return $this->request('POST', 'dedicated_account/split', $data);
    }

    /**
     * {@inheritdoc}
     */
    public function removeSplitDVATransaction(array $data): array
    {
        return $this->request('DELETE', 'dedicated_account/split', $data);
    }

    /**
     * Validate dedicated account data.
     * 
     * @param array $data
     * @throws DedicatedAccountException
     */
    private function validateDedicatedAccountData(array $data): void
    {
        $requiredFields = ['email', 'first_name', 'last_name', 'phone'];
        
        foreach ($requiredFields as $field) {
            if (!isset($data[$field]) || empty($data[$field])) {
                throw new DedicatedAccountException("Missing required field: {$field}");
            }
        }
    }

    // ==================== Customer Operations ====================

    /**
     * {@inheritdoc}
     */
    public function createOrUpdateCustomer(array $data): array
    {
        $this->validateCustomerData($data);

        return $this->request('POST', 'customer', $data);
    }

    /**
     * {@inheritdoc}
     */
    public function getCustomer(string $customerId): array
    {
        if (empty($customerId)) {
            throw new \InvalidArgumentException('Customer ID is required');
        }

        return $this->request('GET', "customer/{$customerId}");
    }

    /**
     * {@inheritdoc}
     */
    public function validateBankAccount(array $data): array
    {
        $requiredFields = ['customer_code', 'bank', 'account_number'];
        
        foreach ($requiredFields as $field) {
            if (!isset($data[$field]) || empty($data[$field])) {
                throw new \InvalidArgumentException("Missing required field: {$field}");
            }
        }

        return $this->request('POST', "customer/{$data['customer_code']}/identifications", $data);
    }

    /**
     * Validate customer data.
     * 
     * @param array $data
     * @throws \InvalidArgumentException
     */
    private function validateCustomerData(array $data): void
    {
        $requiredFields = ['email', 'first_name', 'last_name'];
        
        foreach ($requiredFields as $field) {
            if (!isset($data[$field]) || empty($data[$field])) {
                throw new \InvalidArgumentException("Missing required field: {$field}");
            }
        }
    }

    // ==================== Subscription Operations ====================

    /**
     * {@inheritdoc}
     */
    public function createSubscription(array $data): array
    {
        $this->validateSubscriptionData($data);

        return $this->request('POST', 'subscription', $data);
    }

    /**
     * {@inheritdoc}
     */
    public function getSubscription(string $subscriptionId): array
    {
        if (empty($subscriptionId)) {
            throw new SubscriptionException('Subscription ID is required');
        }

        return $this->request('GET', "subscription/{$subscriptionId}");
    }

    /**
     * {@inheritdoc}
     */
    public function getSubscriptions(array $filters = []): array
    {
        $queryString = http_build_query($filters);
        $endpoint = 'subscription';
        
        if (!empty($queryString)) {
            $endpoint .= "?{$queryString}";
        }
        
        return $this->request('GET', $endpoint);
    }

    /**
     * {@inheritdoc}
     */
    public function cancelSubscription(string $subscriptionId): array
    {
        if (empty($subscriptionId)) {
            throw new SubscriptionException('Subscription ID is required');
        }

        return $this->request('POST', "subscription/{$subscriptionId}/cancel");
    }

    /**
     * {@inheritdoc}
     */
    public function activateSubscription(string $subscriptionId): array
    {
        if (empty($subscriptionId)) {
            throw new SubscriptionException('Subscription ID is required');
        }

        // In Paystack, activating a subscription is done by providing an OTP
        return $this->request('POST', "subscription/{$subscriptionId}/activate", [
            'code' => func_get_args()[1] ?? null,
        ]);
    }

    /**
     * Validate subscription data.
     * 
     * @param array $data
     * @throws SubscriptionException
     */
    private function validateSubscriptionData(array $data): void
    {
        $requiredFields = ['customer', 'plan'];
        
        foreach ($requiredFields as $field) {
            if (!isset($data[$field]) || empty($data[$field])) {
                throw new SubscriptionException("Missing required field: {$field}");
            }
        }
    }

    // ==================== Webhook Handling ====================

    /**
     * {@inheritdoc}
     */
    public function validateWebhookSignature(Request $request): bool
    {
        $signature = $request->header('x-paystack-signature');
        
        if (empty($signature)) {
            return false;
        }

        $payload = $request->getContent();
        $secret = $this->secretKey;
        $expectedSignature = hash_hmac('sha512', $payload, $secret);

        return hash_equals($expectedSignature, $signature);
    }

    /**
     * {@inheritdoc}
     */
    public function parseWebhookPayload(Request $request): array
    {
        return $request->all();
    }

    /**
     * {@inheritdoc}
     */
    public function handleWebhook(Request $request): array
    {
        $payload = $this->parseWebhookPayload($request);
        
        if (!$this->validateWebhookSignature($request)) {
            return [
                'status' => 'error',
                'message' => 'Invalid webhook signature',
            ];
        }
        
        $event = $payload['event'] ?? null;
        
        if (!$event) {
            return [
                'status' => 'error',
                'message' => 'No event type in payload',
            ];
        }
        
        return $this->processWebhookEvent($event, $payload);
    }

    /**
     * Process a webhook event.
     * 
     * @param string $event
     * @param array $payload
     * @return array
     */
    private function processWebhookEvent(string $event, array $payload): array
    {
        $eventHandlers = [
            'charge.success' => 'handleChargeSuccess',
            'charge.failed' => 'handleChargeFailed',
            'transfer.success' => 'handleTransferSuccess',
            'transfer.failed' => 'handleTransferFailed',
            'refund.created' => 'handleRefundCreated',
        ];
        
        if (isset($eventHandlers[$event]) && method_exists($this, $eventHandlers[$event])) {
            return $this->{$eventHandlers[$event]}($payload);
        }
        
        return [
            'status' => 'success',
            'message' => 'Event received but not processed',
            'event' => $event,
        ];
    }

    /**
     * Handle charge.success webhook event.
     * 
     * @param array $payload
     * @return array
     */
    private function handleChargeSuccess(array $payload): array
    {
        return [
            'status' => 'success',
            'event' => 'charge.success',
            'data' => $payload['data'] ?? [],
        ];
    }

    /**
     * Handle charge.failed webhook event.
     * 
     * @param array $payload
     * @return array
     */
    private function handleChargeFailed(array $payload): array
    {
        return [
            'status' => 'success',
            'event' => 'charge.failed',
            'data' => $payload['data'] ?? [],
        ];
    }

    /**
     * Handle transfer.success webhook event.
     * 
     * @param array $payload
     * @return array
     */
    private function handleTransferSuccess(array $payload): array
    {
        return [
            'status' => 'success',
            'event' => 'transfer.success',
            'data' => $payload['data'] ?? [],
        ];
    }

    /**
     * Handle transfer.failed webhook event.
     * 
     * @param array $payload
     * @return array
     */
    private function handleTransferFailed(array $payload): array
    {
        return [
            'status' => 'success',
            'event' => 'transfer.failed',
            'data' => $payload['data'] ?? [],
        ];
    }

    /**
     * Handle refund.created webhook event.
     * 
     * @param array $payload
     * @return array
     */
    private function handleRefundCreated(array $payload): array
    {
        return [
            'status' => 'success',
            'event' => 'refund.created',
            'data' => $payload['data'] ?? [],
        ];
    }

    // ==================== API Request Methods ====================

    /**
     * {@inheritdoc}
     */
    public function request(string $method, string $endpoint, array $data = []): array
    {
        $this->requestId = $this->generateRequestId();
        
        $url = $this->baseUrl . $endpoint;
        
        $this->log('request_start', [
            'method' => $method,
            'url' => $url,
            'request_id' => $this->requestId,
        ]);
        
        $retryCount = 0;
        $lastException = null;
        
        while ($retryCount <= $this->retryCount) {
            try {
                $response = $this->makeRequest($method, $url, $data);
                
                $this->log('request_success', [
                    'method' => $method,
                    'url' => $url,
                    'request_id' => $this->requestId,
                    'status' => $response['status'] ?? null,
                ]);
                
                return $response;
            } catch (\Exception $e) {
                $lastException = $e;
                
                $this->log('request_error', [
                    'method' => $method,
                    'url' => $url,
                    'request_id' => $this->requestId,
                    'error' => $e->getMessage(),
                    'retry_count' => $retryCount,
                ]);
                
                if ($retryCount < $this->retryCount && $this->isRetryableError($e)) {
                    $retryCount++;
                    usleep($this->getRetryDelay($retryCount));
                } else {
                    throw $this->handleApiError($e, $endpoint, $data);
                }
            }
        }
        
        throw $this->handleApiError($lastException, $endpoint, $data);
    }

    /**
     * Make an HTTP request to the Paystack API.
     * 
     * @param string $method
     * @param string $url
     * @param array $data
     * @return array
     */
    private function makeRequest(string $method, string $url, array $data = []): array
    {
        $headers = [
            'Authorization' => 'Bearer ' . $this->secretKey,
            'Content-Type' => 'application/json',
            'Accept' => 'application/json',
            'Cache-Control' => 'no-cache',
        ];
        
        try {
            $httpMethod = strtolower($method);
            
            if ($httpMethod === 'delete') {
                $request = Http::withHeaders($headers)
                    ->timeout($this->timeout)
                    ->delete($url, $data);
            } else {
                $request = Http::withHeaders($headers)
                    ->timeout($this->timeout)
                    ->{$httpMethod}($url, $data);
            }
            
            $responseData = $request->json();
            
            $this->log('response', [
                'url' => $url,
                'status' => $request->status(),
                'response' => $responseData,
            ]);
            
            if ($request->failed()) {
                $statusCode = $request->status();
                
                if (isset($responseData['message'])) {
                    $errorMessage = $responseData['message'];
                } elseif (isset($responseData['error'])) {
                    $errorMessage = $responseData['error'];
                } else {
                    $errorMessage = 'API request failed';
                }
                
                throw new PaystackAPIException(
                    $errorMessage,
                    $statusCode,
                    null,
                    [
                        'endpoint' => $url,
                        'status_code' => $statusCode,
                        'response' => $responseData,
                    ]
                );
            }
            
            if (!isset($responseData['status']) || $responseData['status'] !== true) {
                $errorMessage = $responseData['message'] ?? 'Unknown API error';
                $errorCode = $responseData['code'] ?? 'UNKNOWN_ERROR';
                
                throw new PaystackAPIException(
                    $errorMessage,
                    400,
                    null,
                    [
                        'endpoint' => $url,
                        'error_code' => $errorCode,
                        'response' => $responseData,
                    ]
                );
            }
            
            return $responseData['data'] ?? $responseData;
            
        } catch (\Illuminate\Http\Client\ConnectionException $e) {
            throw PaystackAPIException::networkError(
                'Network error: ' . $e->getMessage(),
                [
                    'endpoint' => $url,
                    'exception' => get_class($e),
                ]
            );
        } catch (\Exception $e) {
            if ($e instanceof PaystackAPIException) {
                throw $e;
            }
            
            throw new PaystackAPIException(
                'Unexpected error: ' . $e->getMessage(),
                500,
                $e,
                [
                    'endpoint' => $url,
                    'exception' => get_class($e),
                ]
            );
        }
    }

    /**
     * Handle API errors and convert to appropriate exceptions.
     * 
     * @param \Exception $e
     * @param string $endpoint
     * @param array $data
     * @return \Exception
     */
    private function handleApiError(\Exception $e, string $endpoint, array $data): \Exception
    {
        if ($e instanceof PaystackAPIException) {
            return $e;
        }
        
        return new PaystackAPIException(
            $e->getMessage(),
            500,
            $e,
            [
                'endpoint' => $endpoint,
                'request_data' => $data,
            ]
        );
    }

    /**
     * Check if an error is retryable.
     * 
     * @param \Exception $e
     * @return bool
     */
    private function isRetryableError(\Exception $e): bool
    {
        if ($e instanceof PaystackAPIException) {
            $statusCode = $e->getStatusCode();
            
            // Retry on rate limiting or server errors
            return $statusCode === 429 || $statusCode >= 500;
        }
        
        // Retry on network errors
        return true;
    }

    /**
     * Get the delay for retry.
     * 
     * @param int $attempt
     * @return int
     */
    private function getRetryDelay(int $attempt): int
    {
        // Exponential backoff: 100ms, 200ms, 400ms, etc.
        return 100000 * pow(2, $attempt - 1);
    }

    // ==================== Logging Methods ====================

    /**
     * {@inheritdoc}
     */
    public function log(string $type, array $data): void
    {
        if (!$this->loggingEnabled) {
            return;
        }
        
        $logData = array_merge([
            'request_id' => $this->requestId,
            'timestamp' => now()->toISOString(),
        ], $data);
        
        if ($this->customLogger !== null) {
            ($this->customLogger)($type, $logData);
        } else {
            $level = $this->getLogLevel($type);
            Log::log($level, "Paystack [{$type}]", $logData);
        }
    }

    /**
     * Get the log level based on the log type.
     * 
     * @param string $type
     * @return string
     */
    private function getLogLevel(string $type): string
    {
        $levels = [
            'request_error' => 'error',
            'response' => 'debug',
            'request_success' => 'debug',
            'request_start' => 'debug',
        ];
        
        return $levels[$type] ?? 'info';
    }

    /**
     * {@inheritdoc}
     */
    public function setLogger(callable $logger): void
    {
        $this->customLogger = $logger;
    }

    // ==================== Utility Methods ====================

    /**
     * {@inheritdoc}
     */
    public function isPermanentFailure($response): bool
    {
        if (!$response || !isset($response['status'])) {
            return false;
        }

        $permanentErrors = [
            'Transaction not found',
            'Invalid transaction reference',
            'Transaction has expired',
            'Transaction was declined',
        ];

        if (isset($response['message']) && in_array($response['message'], $permanentErrors)) {
            return true;
        }

        return false;
    }

    /**
     * {@inheritdoc}
     */
    public function handleVerificationFailure(string $reference, string $type = 'transaction', array $transactionData = []): array
    {
        $this->log('verification_failure', [
            'reference' => $reference,
            'type' => $type,
            'transaction_data' => $transactionData,
            'timestamp' => now(),
        ]);

        $this->sendFailureAlert($reference, $type, $transactionData);

        return [
            'status' => false,
            'message' => "Paystack {$type} verification failed",
            'reference' => $reference,
            'requires_rollback' => true,
            'alert_sent' => true,
        ];
    }

    /**
     * Send alert for verification failures.
     * 
     * @param string $reference
     * @param string $type
     * @param array $transactionData
     * @return void
     */
    private function sendFailureAlert(string $reference, string $type, array $transactionData): void
    {
        $this->log('failure_alert', [
            'reference' => $reference,
            'type' => $type,
            'transaction_data' => $transactionData,
            'timestamp' => now(),
            'severity' => 'high',
        ]);
    }

    // ==================== Static Factory Methods ====================

    /**
     * Create a new instance from configuration array.
     * 
     * @param array $config
     * @return self
     */
    public static function fromConfig(array $config): self
    {
        return new self(
            $config['secret_key'] ?? '',
            [
                'timeout' => $config['timeout'] ?? self::DEFAULT_TIMEOUT,
                'retry_count' => $config['retry_count'] ?? self::DEFAULT_RETRY_COUNT,
                'logging' => $config['logging'] ?? true,
            ]
        );
    }
}
