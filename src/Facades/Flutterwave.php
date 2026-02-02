<?php

namespace Codizium\CocoCore\Facades;

use Codizium\CocoCore\Interfaces\FlutterwaveManagerInterface;
use Illuminate\Support\Facades\Facade;

/**
 * Flutterwave Facade
 * 
 * This facade provides a convenient way to access the FlutterwaveManager
 * service throughout the application using static method calls.
 * 
 * @package Codizium\CocoCore\Facades
 * @version 1.0.0
 * 
 * @method static string getEnvironment()
 * @method static string getBaseUrl()
 * @method static string getSecretKey()
 * @method static string generateTransactionReference(?string $prefix = null)
 * @method static array initializePayment(array $data)
 * @method static array verifyPayment(string $transactionReference)
 * @method static array verifyPaymentById(string $transactionId)
 * @method static array processCardPayment(array $data)
 * @method static array processBankTransfer(array $data)
 * @method static array processUssdPayment(array $data)
 * @method static array processQrPayment(array $data)
 * @method static array processRefund(string $transactionId, ?float $amount = null, ?string $reason = null)
 * @method static array getRefundStatus(string $refundId)
 * @method static array getTransactionRefunds(string $transactionId)
 * @method static array initiateTransfer(array $data)
 * @method static array getTransferStatus(string $transferId)
 * @method static array getTransfers(array $filters = [])
 * @method static array retryTransfer(string $transferId)
 * @method static array createBeneficiary(array $data)
 * @method static array getBeneficiary(string $beneficiaryId)
 * @method static array getBeneficiaries(array $filters = [])
 * @method static bool deleteBeneficiary(string $beneficiaryId)
 * @method static array createVirtualCard(array $data)
 * @method static array getVirtualCard(string $cardId)
 * @method static array getVirtualCards(array $filters = [])
 * @method static array fundVirtualCard(string $cardId, float $amount, string $currency = 'NGN')
 * @method static array withdrawFromVirtualCard(string $cardId, float $amount, string $currency = 'NGN')
 * @method static array freezeVirtualCard(string $cardId)
 * @method static array unfreezeVirtualCard(string $cardId)
 * @method static array terminateVirtualCard(string $cardId)
 * @method static array getBillCategories()
 * @method static array getBillers(string $categoryId)
 * @method static array getBillPaymentItems(string $billerId)
 * @method static array payBill(array $data)
 * @method static array getBillPaymentStatus(string $transactionReference)
 * @method static array createSubscription(array $data)
 * @method static array getSubscription(string $subscriptionId)
 * @method static array getSubscriptions(array $filters = [])
 * @method static array cancelSubscription(string $subscriptionId)
 * @method static array activateSubscription(string $subscriptionId)
 * @method static array createOrUpdateCustomer(array $data)
 * @method static array getCustomer(string $customerId)
 * @method static array getCustomerByEmailOrPhone(string $email, ?string $phone = null)
 * @method static bool validateWebhookSignature(\Illuminate\Http\Request $request)
 * @method static array parseWebhookPayload(\Illuminate\Http\Request $request)
 * @method static array handleWebhook(\Illuminate\Http\Request $request)
 * @method static array request(string $method, string $endpoint, array $data = [])
 * @method static void log(string $type, array $data)
 * @method static void setLogger(callable $logger)
 */
class Flutterwave extends Facade
{
    /**
     * Get the registered name of the component.
     * 
     * @return string
     */
    protected static function getFacadeAccessor(): string
    {
        return FlutterwaveManagerInterface::class;
    }

    /**
     * Get the FlutterwaveManager instance.
     * 
     * @return \Codizium\CocoCore\Interfaces\FlutterwaveManagerInterface
     */
    public static function getManager(): FlutterwaveManagerInterface
    {
        return static::getFacadeRoot();
    }

    /**
     * Create a payment and get the checkout URL.
     * 
     * @param array $data
     * @return string
     */
    public static function createPayment(array $data): string
    {
        $response = static::getManager()->initializePayment($data);
        
        return $response['link'] ?? '';
    }

    /**
     * Complete a payment by reference.
     * 
     * @param string $reference
     * @return array
     */
    public static function completePayment(string $reference): array
    {
        return static::getManager()->verifyPayment($reference);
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
     * Create a virtual card for a user.
     * 
     * @param array $data
     * @return array
     */
    public static function createCard(array $data): array
    {
        return static::getManager()->createVirtualCard($data);
    }

    /**
     * Pay a bill.
     * 
     * @param array $data
     * @return array
     */
    public static function payBill(array $data): array
    {
        return static::getManager()->payBill($data);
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
}
