<?php

namespace Codizium\CocoCore\Facades;

use Codizium\CocoCore\Interfaces\PaystackManagerInterface;
use Illuminate\Support\Facades\Facade;

/**
 * Paystack Facade
 * 
 * This facade provides a convenient way to access the PaystackManager
 * service throughout the application using static method calls.
 * 
 * @package Codizium\CocoCore\Facades
 * @version 1.0.0
 * 
 * @method static string getBaseUrl()
 * @method static string getSecretKey()
 * @method static string generateTransactionReference(?string $prefix = null)
 * @method static array initializePayment(array $data)
 * @method static array initializePaymentWithRetry(array $data, int $maxRetries = 2, int $timeout = 30)
 * @method static array verifyTransaction(string $reference, int $maxRetries = 3, int $initialDelay = 1)
 * @method static array listTransactions(array $filters = [])
 * @method static array processRefund(string $transactionId, ?float $amount = null, ?string $reason = null)
 * @method static array getRefundStatus(string $refundId)
 * @method static array createTransferRecipient(array $data)
 * @method static array initiateTransfer(array $data)
 * @method static array finalizeTransfer(array $data)
 * @method static array bulkTransfer(array $data)
 * @method static array verifyTransfer(string $reference, int $maxRetries = 3, int $initialDelay = 1)
 * @method static array fetchTransfer(string $transferCode)
 * @method static array resolveNUBANAccount(array $data)
 * @method static array getBanks()
 * @method static array verifyAccount(array $data)
 * @method static array createDedicatedAccount(array $data)
 * @method static array assignDedicatedAccount(array $data)
 * @method static array listDedicatedAccounts(array $filters = [])
 * @method static array fetchDedicatedAccount(string $accountNumber)
 * @method static array queryDedicatedAccountTransactions(string $accountNumber, array $filters = [])
 * @method static array deactivateDedicatedAccount(string $accountId)
 * @method static array splitDVATransaction(array $data)
 * @method static array removeSplitDVATransaction(array $data)
 * @method static array createOrUpdateCustomer(array $data)
 * @method static array getCustomer(string $customerId)
 * @method static array validateBankAccount(array $data)
 * @method static array createSubscription(array $data)
 * @method static array getSubscription(string $subscriptionId)
 * @method static array getSubscriptions(array $filters = [])
 * @method static array cancelSubscription(string $subscriptionId)
 * @method static array activateSubscription(string $subscriptionId)
 * @method static bool validateWebhookSignature(\Illuminate\Http\Request $request)
 * @method static array parseWebhookPayload(\Illuminate\Http\Request $request)
 * @method static array handleWebhook(\Illuminate\Http\Request $request)
 * @method static array request(string $method, string $endpoint, array $data = [])
 * @method static void log(string $type, array $data)
 * @method static void setLogger(callable $logger)
 * @method static bool isPermanentFailure($response)
 * @method static array handleVerificationFailure(string $reference, string $type = 'transaction', array $transactionData = [])
 */
class Paystack extends Facade
{
    /**
     * Get the registered name of the component.
     * 
     * @return string
     */
    protected static function getFacadeAccessor(): string
    {
        return PaystackManagerInterface::class;
    }

    /**
     * Get the PaystackManager instance.
     * 
     * @return \Codizium\CocoCore\Interfaces\PaystackManagerInterface
     */
    public static function getManager(): PaystackManagerInterface
    {
        return static::getFacadeRoot();
    }

    /**
     * Create a payment and get the authorization URL.
     * 
     * @param array $data
     * @return string
     */
    public static function createPayment(array $data): string
    {
        $response = static::getManager()->initializePayment($data);
        
        return $response['authorization_url'] ?? '';
    }

    /**
     * Complete a payment by reference.
     * 
     * @param string $reference
     * @return array
     */
    public static function completePayment(string $reference): array
    {
        return static::getManager()->verifyTransaction($reference);
    }

    /**
     * Send money to a bank account.
     * 
     * @param array $data
     * @return array
     */
    public static function sendMoney(array $data): array
    {
        return static::getManager()->initiateTransfer($data);
    }

    /**
     * Create a dedicated account for a customer.
     * 
     * @param array $data
     * @return array
     */
    public static function createDedicatedAccount(array $data): array
    {
        return static::getManager()->createDedicatedAccount($data);
    }

    /**
     * Create a customer.
     * 
     * @param array $data
     * @return array
     */
    public static function createCustomer(array $data): array
    {
        return static::getManager()->createOrUpdateCustomer($data);
    }

    /**
     * Process a refund.
     * 
     * @param string $transactionId
     * @param float|null $amount
     * @param string|null $reason
     * @return array
     */
    public static function refund(string $transactionId, ?float $amount = null, ?string $reason = null): array
    {
        return static::getManager()->processRefund($transactionId, $amount, $reason);
    }

    /**
     * Create a subscription.
     * 
     * @param array $data
     * @return array
     */
    public static function createSubscription(array $data): array
    {
        return static::getManager()->createSubscription($data);
    }

    /**
     * Cancel a subscription.
     * 
     * @param string $subscriptionId
     * @return array
     */
    public static function cancelSubscription(string $subscriptionId): array
    {
        return static::getManager()->cancelSubscription($subscriptionId);
    }

    /**
     * Resolve a bank account.
     * 
     * @param string $accountNumber
     * @param string $bankCode
     * @return array
     */
    public static function resolveBankAccount(string $accountNumber, string $bankCode): array
    {
        return static::getManager()->resolveNUBANAccount([
            'account_number' => $accountNumber,
            'bank_code' => $bankCode,
        ]);
    }
}
