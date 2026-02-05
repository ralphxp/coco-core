<?php

namespace Codizium\CocoCore\Managers;

use Illuminate\Support\Facades\Route;

class PaystackManager
{

    protected $curl;
    protected $baseUrl = 'https://api.paystack.co/';
    public function __construct()
    {
        $this->curl = new \Codizium\CocoCore\Helpers\CurlHelper();
        // $this->curl->setHeader('Content-Type', 'application/json');
        $this->curl->setHeader('accept', 'application/json');
        $this->curl->setHeader('Authorization', 'Bearer ' . env('PAYSTACK_SECRET_KEY', 'sk_test_xxxxxxxxxxxxxxxxxxxxx'));
        $this->curl->setHeader('Cache-Control', 'no-cache');
    }

    public function verifyHeader(): bool
    {
        $payload = request()->getContent();
        $signature = request()->headers->get('x-paystack-signature');
        $secret = env('PAYSTACK_SECRET_KEY', 'sk_test_xxxxxxxxxxxxxxxxxxxxx');
        $expectedSignature = hash_hmac('sha512', $payload, $secret);
        return hash_equals($expectedSignature, $signature);
    }

    public function healthCheck()
    {
        $req = $this->curl->request($this->baseUrl, 'GET');
        return $req;
    }

    public function initializePayment(array $data)
    {
        try {
            $url = $this->baseUrl . "transaction/initialize";
            if (Route::has('fin-api.payment.callback'))
                $data['callback_url'] =  route('fin-api.payment.callback');

            $data = http_build_query($data);
            $res = $this->curl->request($url, 'POST', $data);

            return json_decode($res, false);
        } catch (\Exception $e) {
            return json_decode($e->getMessage(), false);
        }
    }

    public function verifyTransaction($reference, $maxRetries = 3, $initialDelay = 1)
    {
        $attempts = 0;
        $delay = $initialDelay;

        while ($attempts < $maxRetries) {
            try {
                $url = $this->baseUrl . "transaction/verify/{$reference}";
                $data = $this->curl->request($url, "GET");
                $response = json_decode($data, false);

                // Check if the response indicates success
                if ($response && isset($response->status) && $response->status === true) {
                    \Log::info('Paystack verification successful', [
                        'reference' => $reference,
                        'response' => $response,
                        'attempt' => $attempts + 1
                    ]);
                    return $response;
                }

                // If verification failed but API responded, don't retry
                if ($response && isset($response->status) && $response->status === false) {
                    \Log::warning('Paystack verification failed', [
                        'reference' => $reference,
                        'response' => $response,
                        'attempt' => $attempts + 1
                    ]);
                    return $response;
                }

                // If we get here, it's likely a network or API error, so retry
                $attempts++;
                if ($attempts < $maxRetries) {
                    \Log::info('Paystack verification retry', [
                        'reference' => $reference,
                        'attempt' => $attempts,
                        'delay' => $delay
                    ]);
                    sleep($delay);
                    $delay *= 2; // Exponential backoff
                }
            } catch (\Exception $e) {
                $attempts++;
                \Log::error('Paystack verification exception', [
                    'reference' => $reference,
                    'attempt' => $attempts,
                    'error' => $e->getMessage(),
                    'delay' => $delay
                ]);

                if ($attempts < $maxRetries) {
                    sleep($delay);
                    $delay *= 2; // Exponential backoff
                } else {
                    // Max retries reached, return error response
                    return (object) [
                        'status' => false,
                        'message' => 'Verification failed after maximum retries',
                        'data' => null,
                        'error' => $e->getMessage()
                    ];
                }
            }
        }

        // This should not be reached, but just in case
        return (object) [
            'status' => false,
            'message' => 'Verification failed after maximum retries',
            'data' => null
        ];
    }

    public function listNUBAN()
    {
        $url = $this->baseUrl . "bank?currency=NGN";
        $res = $this->curl->request($url, 'GET');
        $data = json_decode($res, false);
        return $data;
    }

    public function resolveNUBANAccount(array $data)
    {
        $url = $this->baseUrl . "bank/resolve?account_number={$data['account_number']}&bank_code={$data['bank_code']}";
        $res = $this->curl->request($url, 'GET');

        return json_decode($res, false);
    }

    public function createTransferRecipient(array $data)
    {
        $url = $this->baseUrl . "transferrecipient";
        $data = http_build_query($data);
        $res = $this->curl->request($url, 'POST', $data);

        return json_decode($res, false);
    }

    public function balance()
    {
        $url = $this->baseUrl .'balance';
        $res = $this->curl->request($url,'GET');
        return json_decode($res, false);
    }

    public function bulkTransfer(array $data)
    {
        $url = $this->baseUrl . 'transfer/bulk';
        $data = http_build_query($data);
        $res = $this->curl->request($url, 'POST', $data);
        return json_decode($res, false);
    }

    public function generateTransferReference(): string
    {
        return 'TRF_' . uniqid();
    }

    public function initializeTransfer(array $data)
    {
        $url = $this->baseUrl . "transfer";
        $data = http_build_query($data);
        $res = $this->curl->request($url, 'POST', $data);
        return json_decode($res, false);
    }

    public function verifyTransfer(string $reference, $maxRetries = 3, $initialDelay = 1)
    {
        $attempts = 0;
        $delay = $initialDelay;

        while ($attempts < $maxRetries) {
            try {
                $url = $this->baseUrl . "transfer/verify/{$reference}";
                $res = $this->curl->request($url, 'GET');
                $response = json_decode($res, false);

                // Check if the response indicates success
                if ($response && isset($response->status) && $response->status === true) {
                    return $response;
                }

                // If transfer verification failed but API responded, don't retry
                if ($response && isset($response->status) && $response->status === false) {
                    \Log::warning('Paystack transfer verification failed', [
                        'reference' => $reference,
                        'response' => $response,
                        'attempt' => $attempts + 1
                    ]);
                    return $response;
                }

                // Network or API error, retry
                $attempts++;
                if ($attempts < $maxRetries) {
                    \Log::info('Paystack transfer verification retry', [
                        'reference' => $reference,
                        'attempt' => $attempts,
                        'delay' => $delay
                    ]);
                    sleep($delay);
                    $delay *= 2;
                }
            } catch (\Exception $e) {
                $attempts++;
                \Log::error('Paystack transfer verification exception', [
                    'reference' => $reference,
                    'attempt' => $attempts,
                    'error' => $e->getMessage(),
                    'delay' => $delay
                ]);

                if ($attempts < $maxRetries) {
                    sleep($delay);
                    $delay *= 2;
                } else {
                    return (object) [
                        'status' => false,
                        'message' => 'Transfer verification failed after maximum retries',
                        'data' => null,
                        'error' => $e->getMessage()
                    ];
                }
            }
        }

        return (object) [
            'status' => false,
            'message' => 'Transfer verification failed after maximum retries',
            'data' => null
        ];
    }

    public function getPaystack(string $id)
    {
        // Code to retrieve Paystack payment details by ID
    }
    public function createPaystack(array $data)
    {
        // Code to create a new Paystack payment
    }
    public function generateVirtualAccount(array $data) {}

    public function verifyAccount(array $data)
    {
        $url = $this->baseUrl . "bank/resolve?account_number={$data['account_number']}&bank_code={$data['bank_code']}";
        $res = $this->curl->request($url, 'GET');

        return json_decode($res, false);
    }

    public function verifyBVN(array $data)
    {
        $url = $this->baseUrl . "bank/resolve_bvn";
    }

    public function createDedicatedAccount(array $data)
    {


        if (app()->environment(['local', 'development'])) {
            $res = [
                "status" => false,
                "message" => "NUBAN successfully created",
                "data" => [
                    "bank" => [
                        "name" => "Wema Bank",
                        "id" => 20,
                        "slug" => "wema-bank"
                    ],
                    "account_name" => $data['first_name'] . ' ' . $data['last_name'],
                    "account_number" => "9930000737",
                    "assigned" => false,
                    "currency" => "NGN",
                    "metadata" => null,
                    "active" => false,
                    "id" => 253,
                    "created_at" => "2019-12-12T12:39:04.000Z",
                    "updated_at" => "2020-01-06T15:51:24.000Z",
                    "assignment" => [
                        "integration" => 100043,
                        "assignee_id" => 7454289,
                        "assignee_type" => "Customer",
                        "expired" => false,
                        "account_type" => "PAY-WITH-TRANSFER-RECURRING",
                        "assigned_at" => "2020-01-06T15:51:24.764Z"
                    ],
                    "customer" => [
                        "id" => $data['user_id'],
                        "first_name" => $data['first_name'],
                        "last_name" => $data['last_name'],
                        "email" => $data['email'],
                        "customer_code" => "CUS_kpb3qj71u1m0rw8",
                        "phone" => $data['phone_number'],
                        "risk_action" => "default"
                    ]
                ]
            ];
            $res = json_encode($res);
        } else {
            $url = $this->baseUrl . "dedicated_account";
            $data = http_build_query($data);
            $res = $this->curl->request($url, 'POST', $data);
        }


        return json_decode($res, true);
    }

    public function assignDedicatedAccount(array $data)
    {
        $url = $this->baseUrl . "dedicated_account/assign";
        $data = http_build_query($data);
        $res = $this->curl->request($url, 'POST', $data);

        return json_decode($res, false);
    }

    public function listDedicatedAccounts(array $filters = [])
    {
        $url = $this->baseUrl . "dedicated_account";
        if (!empty($filters)) {
            $url .= '?' . http_build_query($filters);
        }
        $res = $this->curl->request($url, 'GET');

        return json_decode($res, false);
    }

    public function fetchDedicatedAccount(string $accountNumber)
    {
        $url = $this->baseUrl . "dedicated_account/{$accountNumber}";
        $res = $this->curl->request($url, 'GET');

        return json_decode($res, false);
    }

    public function queryDedicatedAccountTransactions(string $accountNumber, array $filters = [])
    {
        // ?account_number=$accountNumber&provider_slug=$providerSlug&date=$date
        $url = $this->baseUrl . "dedicated_account/requery?account={$accountNumber}";
        if (!empty($filters)) {
            $url .= '?' . http_build_query($filters);
        }
        $res = $this->curl->request($url, 'GET');

        return json_decode($res, false);
    }

    public function deactivateDedicatedAccount(string $account_id)
    {
        $url = $this->baseUrl . "dedicated_account/{$account_id}";
        $res = $this->curl->request($url, 'DELETE');

        return json_decode($res, false);
    }

    public function splitDVATransaction(array $data)
    {
        $url = $this->baseUrl . 'dedicated_account/split';
        $data = http_build_query($data);
        $res = $this->curl->request($url, 'POST', $data);

        return json_decode($res, false);
    }

    public function removeSplitDVATransaction(array $data)
    {
        $url = $this->baseUrl . 'dedicated_account/split';
        $data = http_build_query($data);
        $res = $this->curl->request($url, 'DEL', $data);

        return json_decode($res, false);
    }



    public function validateBankAccount(array $data)
    {
        $url = $this->baseUrl . "customer/{$data['customer_code']}/identifications/";
        $data = http_build_query($data);
        $res = $this->curl->request($url, 'POST', $data);

        return json_decode($res, false);
    }

    public function getBanks()
    {

        $url = $this->baseUrl . "dedicated_account/available_providers";
        $res = $this->curl->request($url, 'GET');

        return json_decode($res, false);
    }

    public function transfer(array $data)
    {
        $url = $this->baseUrl . "transfer";
        $data = http_build_query($data);
        $res = $this->curl->request($url, 'POST', $data);
        return json_decode($res, false);
    }

    public function finalizeTransfer(array $data)
    {
        $url = $this->baseUrl . "transfer/finalize_transfer";
        $data = http_build_query($data);
        $res = $this->curl->request($url, 'POST', $data);
        return json_decode($res, false);
    }

    public function fetchTransfer(string $transfer_code)
    {
        $url = $this->baseUrl . "transfer/{$transfer_code}";
        $res = $this->curl->request($url, 'GET');
        return json_decode($res, false);
    }

    // public function verifyTransfer(string $reference)
    // {
    //     $url = $this->baseUrl . "transfer/verify/{$reference}";
    //     $res = $this->curl->request($url, 'GET');
    //     return json_decode($res, false);
    // }

    /**
     * Handle verification failure with rollback and alerting
     */
    public function handleVerificationFailure(string $reference, string $type = 'transaction', array $transactionData = [])
    {
        \Log::error("Paystack {$type} verification failed", [
            'reference' => $reference,
            'type' => $type,
            'transaction_data' => $transactionData,
            'timestamp' => now()
        ]);

        // Send alert for persistent failures (could integrate with notification system)
        $this->sendFailureAlert($reference, $type, $transactionData);

        // Return failure response for controller to handle rollback
        return [
            'status' => false,
            'message' => "Paystack {$type} verification failed",
            'reference' => $reference,
            'requires_rollback' => true,
            'alert_sent' => true
        ];
    }

    /**
     * Send alert for verification failures
     */
    private function sendFailureAlert(string $reference, string $type, array $transactionData = [])
    {
        // This could be enhanced to send emails, Slack notifications, etc.
        \Log::critical("ALERT: Paystack {$type} verification failure requires attention", [
            'reference' => $reference,
            'type' => $type,
            'transaction_data' => $transactionData,
            'timestamp' => now(),
            'severity' => 'high'
        ]);

        // TODO: Implement actual notification system (email, SMS, Slack, etc.)
        // Example: Notification::route('slack', config('services.slack.webhook'))
        //     ->notify(new PaystackFailureAlert($reference, $type, $transactionData));
    }

    /**
     * Check if verification response indicates a permanent failure
     */
    public function isPermanentFailure($response): bool
    {
        if (!$response || !isset($response->status)) {
            return false; // Network error, might be temporary
        }

        // Paystack specific permanent failure indicators
        $permanentErrors = [
            'Transaction not found',
            'Invalid transaction reference',
            'Transaction has expired',
            'Transaction was declined'
        ];

        if (isset($response->message) && in_array($response->message, $permanentErrors)) {
            return true;
        }

        return false;
    }

    /**
     * Enhanced initialize payment with timeout and retry
     */
    public function initializePaymentWithRetry(array $data, $maxRetries = 2, $timeout = 30)
    {
        $attempts = 0;

        while ($attempts < $maxRetries) {
            try {
                // Set timeout for the request
                $this->curl->setTimeout($timeout);

                $result = $this->initializePayment($data);

                if ($result && isset($result->status) && $result->status === true) {
                    return $result;
                }

                $attempts++;
                if ($attempts < $maxRetries) {
                    \Log::info('Paystack payment initialization retry', [
                        'attempt' => $attempts,
                        'data' => $data
                    ]);
                    sleep(1); // Short delay before retry
                }
            } catch (\Exception $e) {
                $attempts++;
                \Log::error('Paystack payment initialization exception', [
                    'attempt' => $attempts,
                    'error' => $e->getMessage(),
                    'data' => $data
                ]);

                if ($attempts < $maxRetries) {
                    sleep(1);
                } else {
                    return (object) [
                        'status' => false,
                        'message' => 'Payment initialization failed after retries',
                        'error' => $e->getMessage()
                    ];
                }
            }
        }

        return (object) [
            'status' => false,
            'message' => 'Payment initialization failed after maximum retries'
        ];
    }
}
