<?php
namespace Codizium\CocoCore\Managers;

class FlutterwaveManager
{
    
    protected $curl;
    protected $baseUrl = 'https://api.flutterwave.com/v3/';
    public function __construct()
    {
        $this->curl = new \Codizium\CocoCore\Helpers\CurlHelper();
        $this->curl->setHeader('Content-Type', 'application/json');
        $this->curl->setHeader('accept','application/json');
        $this->curl->setHeader('Authorization', 'Bearer ' . env('FLUTTERWAVE_SECRET_KEY', 'FLWSECK_TEST-SANDBOXDEMOKEY-X'));


    }

    public function healthCheck()
    {
        $req = $this->curl->request($this->baseUrl, 'POST');
        return $req;
    }   

    public function getFlutterwave($id)
    {
        // Code to retrieve Flutterwave payment details by ID
    }

    public function createFlutterwave($data)
    {
        // Code to create a new Flutterwave payment
    }

    public function generateVirtualAccount($data)
    {
        // Code to generate a virtual account for Flutterwave
    }

    public function verifyPayment($transactionId)
    {
        // Code to verify a Flutterwave payment by transaction ID
    }

    public function verifyBVN($bvn)
    {
        // Code to verify a BVN in Flutterwave
    }

    public function instantiatePayment($data)
    {
        // Code to instantiate a Flutterwave payment
    }


}