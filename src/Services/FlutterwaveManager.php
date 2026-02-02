<?php

namespace Codizium\CocoCore\Services;

use Codizium\CocoCore\Exceptions\Flutterwave\FlutterwaveAPIException;
use Codizium\CocoCore\Exceptions\Flutterwave\PaymentException;
use Codizium\CocoCore\Exceptions\Flutterwave\TransferException;
use Codizium\CocoCore\Exceptions\Flutterwave\VirtualCardException;
use Codizium\CocoCore\Exceptions\Flutterwave\BillPaymentException;
use Codizium\CocoCore\Exceptions\Flutterwave\RefundException;
use Codizium\CocoCore\Exceptions\Flutterwave\SubscriptionException;
use Codizium\CocoCore\Interfaces\FlutterwaveManagerInterface;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * FlutterwaveManager - Comprehensive Flutterwave API Integration
 * 
 * This service class provides a complete wrapper for all Flutterwave API operations
 * including payments, transfers, virtual cards, bill payments, subscriptions, and more.
 * 
 * @package Codizium\CocoCore\Services
 * @author CocoCore Development Team
 * @version 1.0.0
 * @license MIT
 */
class FlutterwaveManager implements FlutterwaveManagerInterface
{
    /**
     * Sandbox environment base URL
     */
    private const SANDBOX_BASE_URL = 'https://api.flutterwave.com/v3';

    /**
     * Live environment base URL
     */
    private const LIVE_BASE_URL = 'https://api.flutterwave.com/v3';

    /**
     * Environment types
     */
    private const ENV_SANDBOX = 'sandbox';
    private const ENV_LIVE = 'live';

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
     * The environment (sandbox or live)
     */
    private string $environment;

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
     * Create a new FlutterwaveManager instance from configuration array.
     * 
     * @param array $config Configuration array with keys: secret_key, environment, timeout, retry_count, logging
     * @return self
     */
    public static function fromConfig(array $config): self
    {
        return new self(
            $config['secret_key'] ?? '',
            $config['environment'] ?? self::ENV_SANDBOX,
            [
                'timeout' => $config['timeout'] ?? self::DEFAULT_TIMEOUT,
                'retry_count' => $config['retry_count'] ?? self::DEFAULT_RETRY_COUNT,
                'logging' => $config['logging'] ?? true,
            ]
        );
    }

    /**
     * Create a new FlutterwaveManager instance.
     * 
     * @param string $secretKey The Flutterwave secret key
     * @param string $environment The environment (sandbox or live)
     * @param array $options Additional options
     */
    public function __construct(
        string $secretKey,
        string $environment = self::ENV_SANDBOX,
        array $options = []
    ) {
        $this->secretKey = $secretKey;
        $this->environment = $this->validateEnvironment($environment);
        $this->baseUrl = $this->getBaseUrlForEnvironment($this->environment);
        $this->timeout = $options['timeout'] ?? self::DEFAULT_TIMEOUT;
        $this->retryCount = $options['retry_count'] ?? self::DEFAULT_RETRY_COUNT;
        $this->loggingEnabled = $options['logging'] ?? true;
        $this->requestId = $this->generateRequestId();
    }

    // ==================== Configuration Methods ====================

    /**
     * {@inheritdoc}
     */
    public function getEnvironment(): string
    {
        return $this->environment;
    }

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
     * Validate and normalize environment.
     * 
     * @param string $environment
     * @return string
     */
    private function validateEnvironment(string $environment): string
    {
        $normalized = strtolower(trim($environment));
        
        if (!in_array($normalized, [self::ENV_SANDBOX, self::ENV_LIVE])) {
            return self::ENV_SANDBOX;
        }
        
        return $normalized;
    }

    /**
     * Get the base URL for the given environment.
     * 
     * @param string $environment
     * @return string
     */
    private function getBaseUrlForEnvironment(string $environment): string
    {
        return $environment === self::ENV_LIVE 
            ? self::LIVE_BASE_URL 
            : self::SANDBOX_BASE_URL;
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
        
        return $this->request('POST', '/payments', $payload);
    }

    /**
     * {@inheritdoc}
     */
    public function verifyPayment(string $transactionReference): array
    {
        if (empty($transactionReference)) {
            throw new PaymentException('Transaction reference is required');
        }
        
        return $this->request('GET', "/transactions/{$transactionReference}/verify");
    }

    /**
     * {@inheritdoc}
     */
    public function verifyPaymentById(string $transactionId): array
    {
        if (empty($transactionId)) {
            throw new PaymentException('Transaction ID is required');
        }
        
        return $this->request('GET', "/transactions/{$transactionId}");
    }

    /**
     * {@inheritdoc}
     */
    public function processCardPayment(array $data): array
    {
        $this->validateCardPaymentData($data);
        
        $payload = $this->prepareCardPaymentPayload($data);
        
        return $this->request('POST', '/payments', $payload);
    }

    /**
     * {@inheritdoc}
     */
    public function processBankTransfer(array $data): array
    {
        $this->validateBankTransferData($data);
        
        $payload = $this->prepareBankTransferPayload($data);
        
        return $this->request('POST', '/payments', $payload);
    }

    /**
     * {@inheritdoc}
     */
    public function processUssdPayment(array $data): array
    {
        $this->validateUssdData($data);
        
        $payload = $this->prepareUssdPayload($data);
        
        return $this->request('POST', '/payments', $payload);
    }

    /**
     * {@inheritdoc}
     */
    public function processQrPayment(array $data): array
    {
        $this->validateQrData($data);
        
        $payload = $this->prepareQrPayload($data);
        
        return $this->request('POST', '/payments', $payload);
    }

    /**
     * Validate payment data.
     * 
     * @param array $data
     * @throws PaymentException
     */
    private function validatePaymentData(array $data): void
    {
        $requiredFields = ['amount', 'currency', 'tx_ref', 'redirect_url'];
        
        foreach ($requiredFields as $field) {
            if (!isset($data[$field]) || empty($data[$field])) {
                throw new PaymentException("Missing required field: {$field}");
            }
        }
        
        if (!isset($data['customer']) || !is_array($data['customer'])) {
            throw new PaymentException('Customer data is required');
        }
        
        $customerRequired = ['email', 'phonenumber', 'name'];
        foreach ($customerRequired as $field) {
            if (!isset($data['customer'][$field]) || empty($data['customer'][$field])) {
                throw new PaymentException("Missing required customer field: {$field}");
            }
        }
    }

    /**
     * Validate card payment data.
     * 
     * @param array $data
     * @throws PaymentException
     */
    private function validateCardPaymentData(array $data): void
    {
        $this->validatePaymentData($data);
        
        if (!isset($data['card'])) {
            throw new PaymentException('Card data is required for card payments');
        }
        
        $cardRequired = ['card_number', 'cvv', 'expiry_month', 'expiry_year'];
        foreach ($cardRequired as $field) {
            if (!isset($data['card'][$field]) || empty($data['card'][$field])) {
                throw new PaymentException("Missing required card field: {$field}");
            }
        }
    }

    /**
     * Validate bank transfer data.
     * 
     * @param array $data
     * @throws PaymentException
     */
    private function validateBankTransferData(array $data): void
    {
        $this->validatePaymentData($data);
    }

    /**
     * Validate USSD data.
     * 
     * @param array $data
     * @throws PaymentException
     */
    private function validateUssdData(array $data): void
    {
        $this->validatePaymentData($data);
        
        if (!isset($data['account_bank'])) {
            throw new PaymentException('Account bank is required for USSD payments');
        }
    }

    /**
     * Validate QR payment data.
     * 
     * @param array $data
     * @throws PaymentException
     */
    private function validateQrData(array $data): void
    {
        $this->validatePaymentData($data);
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
            'tx_ref' => $data['tx_ref'] ?? $this->generateTransactionReference(),
            'amount' => $data['amount'],
            'currency' => $data['currency'] ?? 'NGN',
            'redirect_url' => $data['redirect_url'],
            'payment_options' => $data['payment_options'] ?? 'card,ussd,bank_transfer,qr',
            'customer' => [
                'email' => $data['customer']['email'],
                'phonenumber' => $data['customer']['phonenumber'],
                'name' => $data['customer']['name'],
            ],
            'customizations' => $data['customizations'] ?? [
                'title' => $data['customizations']['title'] ?? 'Payment',
                'description' => $data['customizations']['description'] ?? 'Payment description',
                'logo' => $data['customizations']['logo'] ?? null,
            ],
            'meta' => $data['meta'] ?? [],
        ];
    }

    /**
     * Prepare card payment payload.
     * 
     * @param array $data
     * @return array
     */
    private function prepareCardPaymentPayload(array $data): array
    {
        $payload = $this->preparePaymentPayload($data);
        
        $payload['payment_type'] = 'card';
        $payload['card'] = [
            'card_number' => $data['card']['card_number'],
            'cvv' => $data['card']['cvv'],
            'expiry_month' => $data['card']['expiry_month'],
            'expiry_year' => $data['card']['expiry_year'],
            'pin' => $data['card']['pin'] ?? null,
            'suggested_auth' => $data['card']['suggested_auth'] ?? null,
        ];
        
        return $payload;
    }

    /**
     * Prepare bank transfer payload.
     * 
     * @param array $data
     * @return array
     */
    private function prepareBankTransferPayload(array $data): array
    {
        $payload = $this->preparePaymentPayload($data);
        
        $payload['payment_type'] = 'bank_transfer';
        
        return $payload;
    }

    /**
     * Prepare USSD payload.
     * 
     * @param array $data
     * @return array
     */
    private function prepareUssdPayload(array $data): array
    {
        $payload = $this->preparePaymentPayload($data);
        
        $payload['payment_type'] = 'ussd';
        $payload['account_bank'] = $data['account_bank'];
        $payload['account_number'] = $data['account_number'] ?? null;
        $payload['ussd_type'] = $data['ussd_type'] ?? null;
        
        return $payload;
    }

    /**
     * Prepare QR payload.
     * 
     * @param array $data
     * @return array
     */
    private function prepareQrPayload(array $data): array
    {
        $payload = $this->preparePaymentPayload($data);
        
        $payload['payment_type'] = 'qr';
        
        return $payload;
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
            'id' => $transactionId,
        ];
        
        if ($amount !== null) {
            $payload['amount'] = $amount;
        }
        
        if ($reason !== null) {
            $payload['comment'] = $reason;
        }
        
        return $this->request('POST', '/refunds', $payload);
    }

    /**
     * {@inheritdoc}
     */
    public function getRefundStatus(string $refundId): array
    {
        if (empty($refundId)) {
            throw new RefundException('Refund ID is required');
        }
        
        return $this->request('GET', "/refunds/{$refundId}");
    }

    /**
     * {@inheritdoc}
     */
    public function getTransactionRefunds(string $transactionId): array
    {
        if (empty($transactionId)) {
            throw new RefundException('Transaction ID is required');
        }
        
        return $this->request('GET', "/refunds?transaction_id={$transactionId}");
    }

    // ==================== Transfer Operations ====================

    /**
     * {@inheritdoc}
     */
    public function initiateTransfer(array $data): array
    {
        $this->validateTransferData($data);
        
        return $this->request('POST', '/transfers', $data);
    }

    /**
     * {@inheritdoc}
     */
    public function getTransferStatus(string $transferId): array
    {
        if (empty($transferId)) {
            throw new TransferException('Transfer ID is required');
        }
        
        return $this->request('GET', "/transfers/{$transferId}");
    }

    /**
     * {@inheritdoc}
     */
    public function getTransfers(array $filters = []): array
    {
        $queryString = http_build_query($filters);
        $endpoint = '/transfers';
        
        if (!empty($queryString)) {
            $endpoint .= "?{$queryString}";
        }
        
        return $this->request('GET', $endpoint);
    }

    /**
     * {@inheritdoc}
     */
    public function retryTransfer(string $transferId): array
    {
        if (empty($transferId)) {
            throw new TransferException('Transfer ID is required');
        }
        
        return $this->request('POST', "/transfers/{$transferId}/retries");
    }

    /**
     * Validate transfer data.
     * 
     * @param array $data
     * @throws TransferException
     */
    private function validateTransferData(array $data): void
    {
        $requiredFields = ['amount', 'currency', 'account_bank', 'account_number', 'beneficiary_name'];
        
        foreach ($requiredFields as $field) {
            if (!isset($data[$field]) || empty($data[$field])) {
                throw new TransferException("Missing required field: {$field}");
            }
        }
    }

    // ==================== Beneficiary Operations ====================

    /**
     * {@inheritdoc}
     */
    public function createBeneficiary(array $data): array
    {
        $this->validateBeneficiaryData($data);
        
        return $this->request('POST', '/beneficiaries', $data);
    }

    /**
     * {@inheritdoc}
     */
    public function getBeneficiary(string $beneficiaryId): array
    {
        if (empty($beneficiaryId)) {
            throw new TransferException('Beneficiary ID is required');
        }
        
        return $this->request('GET', "/beneficiaries/{$beneficiaryId}");
    }

    /**
     * {@inheritdoc}
     */
    public function getBeneficiaries(array $filters = []): array
    {
        $queryString = http_build_query($filters);
        $endpoint = '/beneficiaries';
        
        if (!empty($queryString)) {
            $endpoint .= "?{$queryString}";
        }
        
        return $this->request('GET', $endpoint);
    }

    /**
     * {@inheritdoc}
     */
    public function deleteBeneficiary(string $beneficiaryId): bool
    {
        if (empty($beneficiaryId)) {
            throw new TransferException('Beneficiary ID is required');
        }
        
        $this->request('DELETE', "/beneficiaries/{$beneficiaryId}");
        
        return true;
    }

    /**
     * Validate beneficiary data.
     * 
     * @param array $data
     * @throws TransferException
     */
    private function validateBeneficiaryData(array $data): void
    {
        $requiredFields = ['account_number', 'account_bank', 'beneficiary_name', 'currency'];
        
        foreach ($requiredFields as $field) {
            if (!isset($data[$field]) || empty($data[$field])) {
                throw new TransferException("Missing required field: {$field}");
            }
        }
    }

    // ==================== Virtual Card Operations ====================

    /**
     * {@inheritdoc}
     */
    public function createVirtualCard(array $data): array
    {
        $this->validateVirtualCardData($data);
        
        return $this->request('POST', '/virtual-cards', $data);
    }

    /**
     * {@inheritdoc}
     */
    public function getVirtualCard(string $cardId): array
    {
        if (empty($cardId)) {
            throw new VirtualCardException('Card ID is required');
        }
        
        return $this->request('GET', "/virtual-cards/{$cardId}");
    }

    /**
     * {@inheritdoc}
     */
    public function getVirtualCards(array $filters = []): array
    {
        $queryString = http_build_query($filters);
        $endpoint = '/virtual-cards';
        
        if (!empty($queryString)) {
            $endpoint .= "?{$queryString}";
        }
        
        return $this->request('GET', $endpoint);
    }

    /**
     * {@inheritdoc}
     */
    public function fundVirtualCard(string $cardId, float $amount, string $currency = 'NGN'): array
    {
        if (empty($cardId)) {
            throw new VirtualCardException('Card ID is required');
        }
        
        if ($amount <= 0) {
            throw new VirtualCardException('Amount must be greater than zero');
        }
        
        return $this->request('POST', "/virtual-cards/{$cardId}/fund", [
            'amount' => $amount,
            'currency' => $currency,
        ]);
    }

    /**
     * {@inheritdoc}
     */
    public function withdrawFromVirtualCard(string $cardId, float $amount, string $currency = 'NGN'): array
    {
        if (empty($cardId)) {
            throw new VirtualCardException('Card ID is required');
        }
        
        if ($amount <= 0) {
            throw new VirtualCardException('Amount must be greater than zero');
        }
        
        return $this->request('POST', "/virtual-cards/{$cardId}/withdraw", [
            'amount' => $amount,
            'currency' => $currency,
        ]);
    }

    /**
     * {@inheritdoc}
     */
    public function freezeVirtualCard(string $cardId): array
    {
        if (empty($cardId)) {
            throw new VirtualCardException('Card ID is required');
        }
        
        return $this->request('POST', "/virtual-cards/{$cardId}/freeze");
    }

    /**
     * {@inheritdoc}
     */
    public function unfreezeVirtualCard(string $cardId): array
    {
        if (empty($cardId)) {
            throw new VirtualCardException('Card ID is required');
        }
        
        return $this->request('POST', "/virtual-cards/{$cardId}/unfreeze");
    }

    /**
     * {@inheritdoc}
     */
    public function terminateVirtualCard(string $cardId): array
    {
        if (empty($cardId)) {
            throw new VirtualCardException('Card ID is required');
        }
        
        return $this->request('POST', "/virtual-cards/{$cardId}/terminate");
    }

    /**
     * Validate virtual card data.
     * 
     * @param array $data
     * @throws VirtualCardException
     */
    private function validateVirtualCardData(array $data): void
    {
        $requiredFields = ['currency', 'amount', 'billing_name'];
        
        foreach ($requiredFields as $field) {
            if (!isset($data[$field]) || empty($data[$field])) {
                throw new VirtualCardException("Missing required field: {$field}");
            }
        }
    }

    // ==================== Bill Payment Operations ====================

    /**
     * {@inheritdoc}
     */
    public function getBillCategories(): array
    {
        return $this->request('GET', '/bills/categories');
    }

    /**
     * {@inheritdoc}
     */
    public function getBillers(string $categoryId): array
    {
        if (empty($categoryId)) {
            throw new BillPaymentException('Category ID is required');
        }
        
        return $this->request('GET', "/bills/categories/{$categoryId}/billers");
    }

    /**
     * {@inheritdoc}
     */
    public function getBillPaymentItems(string $billerId): array
    {
        if (empty($billerId)) {
            throw new BillPaymentException('Biller ID is required');
        }
        
        return $this->request('GET', "/billers/{$billerId}/items");
    }

    /**
     * {@inheritdoc}
     */
    public function payBill(array $data): array
    {
        $this->validateBillPaymentData($data);
        
        return $this->request('POST', '/bills', $data);
    }

    /**
     * {@inheritdoc}
     */
    public function getBillPaymentStatus(string $transactionReference): array
    {
        if (empty($transactionReference)) {
            throw new BillPaymentException('Transaction reference is required');
        }
        
        return $this->request('GET', "/bills/{$transactionReference}");
    }

    /**
     * Validate bill payment data.
     * 
     * @param array $data
     * @throws BillPaymentException
     */
    private function validateBillPaymentData(array $data): void
    {
        $requiredFields = ['country', 'biller_code', 'customer_id', 'amount', 'type', 'reference'];
        
        foreach ($requiredFields as $field) {
            if (!isset($data[$field]) || empty($data[$field])) {
                throw new BillPaymentException("Missing required field: {$field}");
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
        
        return $this->request('POST', '/subscriptions', $data);
    }

    /**
     * {@inheritdoc}
     */
    public function getSubscription(string $subscriptionId): array
    {
        if (empty($subscriptionId)) {
            throw new SubscriptionException('Subscription ID is required');
        }
        
        return $this->request('GET', "/subscriptions/{$subscriptionId}");
    }

    /**
     * {@inheritdoc}
     */
    public function getSubscriptions(array $filters = []): array
    {
        $queryString = http_build_query($filters);
        $endpoint = '/subscriptions';
        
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
        
        return $this->request('POST', "/subscriptions/{$subscriptionId}/cancel");
    }

    /**
     * {@inheritdoc}
     */
    public function activateSubscription(string $subscriptionId): array
    {
        if (empty($subscriptionId)) {
            throw new SubscriptionException('Subscription ID is required');
        }
        
        return $this->request('POST', "/subscriptions/{$subscriptionId}/activate");
    }

    /**
     * Validate subscription data.
     * 
     * @param array $data
     * @throws SubscriptionException
     */
    private function validateSubscriptionData(array $data): void
    {
        $requiredFields = ['plan_id', 'customer_email'];
        
        foreach ($requiredFields as $field) {
            if (!isset($data[$field]) || empty($data[$field])) {
                throw new SubscriptionException("Missing required field: {$field}");
            }
        }
    }

    // ==================== Customer Management ====================

    /**
     * {@inheritdoc}
     */
    public function createOrUpdateCustomer(array $data): array
    {
        $this->validateCustomerData($data);
        
        return $this->request('POST', '/customers', $data);
    }

    /**
     * {@inheritdoc}
     */
    public function getCustomer(string $customerId): array
    {
        if (empty($customerId)) {
            throw new \InvalidArgumentException('Customer ID is required');
        }
        
        return $this->request('GET', "/customers/{$customerId}");
    }

    /**
     * {@inheritdoc}
     */
    public function getCustomerByEmailOrPhone(string $email, ?string $phone = null): array
    {
        if (empty($email)) {
            throw new \InvalidArgumentException('Email is required');
        }
        
        $endpoint = "/customers?email={$email}";
        
        if ($phone !== null) {
            $endpoint .= "&phonenumber={$phone}";
        }
        
        return $this->request('GET', $endpoint);
    }

    /**
     * Validate customer data.
     * 
     * @param array $data
     * @throws \InvalidArgumentException
     */
    private function validateCustomerData(array $data): void
    {
        $requiredFields = ['email', 'phonenumber', 'first_name', 'last_name'];
        
        foreach ($requiredFields as $field) {
            if (!isset($data[$field]) || empty($data[$field])) {
                throw new \InvalidArgumentException("Missing required field: {$field}");
            }
        }
    }

    // ==================== Webhook Handling ====================

    /**
     * {@inheritdoc}
     */
    public function validateWebhookSignature(Request $request): bool
    {
        $signature = $request->header('Verif-Hash');
        
        if (empty($signature)) {
            return false;
        }
        
        return $signature === $this->secretKey;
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
        
        $event = $payload['event'] ?? $payload['event.type'] ?? null;
        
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
            'charge.completed' => 'handleChargeCompleted',
            'charge.failed' => 'handleChargeFailed',
            'transfer.completed' => 'handleTransferCompleted',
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
     * Handle charge completed webhook event.
     * 
     * @param array $payload
     * @return array
     */
    private function handleChargeCompleted(array $payload): array
    {
        return [
            'status' => 'success',
            'event' => 'charge.completed',
            'data' => $payload['data'] ?? [],
        ];
    }

    /**
     * Handle charge failed webhook event.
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
     * Handle transfer completed webhook event.
     * 
     * @param array $payload
     * @return array
     */
    private function handleTransferCompleted(array $payload): array
    {
        return [
            'status' => 'success',
            'event' => 'transfer.completed',
            'data' => $payload['data'] ?? [],
        ];
    }

    /**
     * Handle transfer failed webhook event.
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
     * Handle refund created webhook event.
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
            'environment' => $this->environment,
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
                    'status' => $response['status'],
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
     * Make an HTTP request to the Flutterwave API.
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
            'User-Agent' => 'CocoCore-Flutterwave/1.0.0',
        ];
        
        try {
            $httpMethod = strtolower($method);
            
            $request = Http::withHeaders($headers)
                ->timeout($this->timeout)
                ->{$httpMethod}($url, $data);
            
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
                
                throw new FlutterwaveAPIException(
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
            
            if (!isset($responseData['status']) || $responseData['status'] !== 'success') {
                $errorMessage = $responseData['message'] ?? 'Unknown API error';
                $errorCode = $responseData['code'] ?? 'UNKNOWN_ERROR';
                
                throw new FlutterwaveAPIException(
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
            throw FlutterwaveAPIException::networkError(
                'Network error: ' . $e->getMessage(),
                [
                    'endpoint' => $url,
                    'exception' => get_class($e),
                ]
            );
        } catch (\Exception $e) {
            if ($e instanceof FlutterwaveAPIException) {
                throw $e;
            }
            
            throw new FlutterwaveAPIException(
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
        if ($e instanceof FlutterwaveAPIException) {
            return $e;
        }
        
        return new FlutterwaveAPIException(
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
        if ($e instanceof FlutterwaveAPIException) {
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
            'environment' => $this->environment,
        ], $data);
        
        if ($this->customLogger !== null) {
            ($this->customLogger)($type, $logData);
        } else {
            $level = $this->getLogLevel($type);
            Log::log($level, "Flutterwave [{$type}]", $logData);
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

    // ==================== Static Factory Methods ====================

    /**
     * Create a new instance for sandbox environment.
     * 
     * @param string $secretKey
     * @param array $options
     * @return self
     */
    public static function sandbox(string $secretKey, array $options = []): self
    {
        return new self($secretKey, self::ENV_SANDBOX, $options);
    }

    /**
     * Create a new instance for live environment.
     * 
     * @param string $secretKey
     * @param array $options
     * @return self
     */
    public static function live(string $secretKey, array $options = []): self
    {
        return new self($secretKey, self::ENV_LIVE, $options);
    }

}
