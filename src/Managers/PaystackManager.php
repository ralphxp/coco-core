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

    public function healthCheck()
    {
        $req = $this->curl->request($this->baseUrl, 'GET');
        return $req;
    }

    public function initializePayment(array $data)
    {
        try
        {
            $url = $this->baseUrl . "transaction/initialize";
        if (Route::has('fin-api.payment.callback'))
            $data['callback_url'] =  route('fin-api.payment.callback') ;

        $data = http_build_query($data);
        $res = $this->curl->request($url, 'POST', $data);

        return json_decode($res, false);
        }catch (\Exception $e)
        {
            return json_decode($e->getMessage(), false);
        }
    }

    public function verifyTransaction($reference)
    {
        $url = $this->baseUrl ."transaction/verify/{$reference}";
        $data = $this->curl->request($url,"GET");
        $data = json_decode($data, false);
        return $data;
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

    public function bulkTransfer(array $data)
    {
        $url = $this->baseUrl . 'transfer/bulk';
        $data = http_build_query($data);
        $res = $this->curl->request($url,'POST', $data);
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

    public function verifyTransfer(string $reference)
    {
        $url = $this->baseUrl . "transfer/verify/{$reference}";
        $res = $this->curl->request($url, 'GET');
        return json_decode($res, false);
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
        $url = $this->baseUrl . "dedicated_account";
        $data = http_build_query($data);
        $res = $this->curl->request($url, 'POST', $data);
        // $res = [
        //     "status" => false,
        //     "message" => "NUBAN successfully created",
        //     "data" => [
        //         "bank" => [
        //             "name" => "Wema Bank",
        //             "id" => 20,
        //             "slug" => "wema-bank"
        //         ],
        //         "account_name" => "KAROKART / RHODA CHURCH",
        //         "account_number" => "9930000737",
        //         "assigned" => false,
        //         "currency" => "NGN",
        //         "metadata" => null,
        //         "active" => false,
        //         "id" => 253,
        //         "created_at" => "2019-12-12T12:39:04.000Z",
        //         "updated_at" => "2020-01-06T15:51:24.000Z",
        //         "assignment" => [
        //             "integration" => 100043,
        //             "assignee_id" => 7454289,
        //             "assignee_type" => "Customer",
        //             "expired" => false,
        //             "account_type" => "PAY-WITH-TRANSFER-RECURRING",
        //             "assigned_at" => "2020-01-06T15:51:24.764Z"
        //         ],
        //         "customer" => [
        //             "id" => 7454289,
        //             "first_name" => "RHODA",
        //             "last_name" => "CHURCH",
        //             "email" => "rhodachurch@email.com",
        //             "customer_code" => "CUS_kpb3qj71u1m0rw8",
        //             "phone" => "+2349053267565",
        //             "risk_action" => "default"
        //         ]
        //     ]
        // ];

        
        return json_decode($res, false);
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
        $url = $this->baseUrl .'dedicated_account/split';
        $data = http_build_query($data);
        $res = $this->curl->request($url,'POST', $data);

        return json_decode($res, false);
    }

    public function removeSplitDVATransaction(array $data)
    {
        $url = $this->baseUrl .'dedicated_account/split';
        $data = http_build_query($data);
        $res = $this->curl->request($url,'DEL', $data);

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
}
