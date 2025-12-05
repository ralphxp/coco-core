<?php
namespace Codizium\CocoCore\Managers;

use Codizium\CocoCore\Helpers\CurlHelper;

class SMSManager
{
    protected string $apiKey;
    protected string $baseURl;
    protected CurlHelper $curl;
    public function __construct(CurlHelper $curl)
    {
        $this->baseURl = "https://content.africastalking.com/version1/";
        $this->curl = $curl;
        $this->apiKey = env("AFFRICASTALKING_SMS_API_KEY", 'atsk_3e37c744d676c81b295199557a91f53c1aa32057c471ff894cb75c087a1431be8e3ceb1d');
        $this->curl->setHeader('accept', 'application/json');
        $this->curl->setHeader('Authorization', 'Bearer ' . $this->apiKey);
        $this->curl->setHeader('Cache-Control', 'no-cache');

    }

    public function bulkSms($data)
    {
        $url = $this->baseURl .'messaging';
        $data = http_build_query($data);
        $response = $this->curl->request($url, 'POST', $data);
        return json_decode($response, false);
    }

    public function sendSMS($data)
    {
        $url = $this->baseURl .'messaging';
        $data = http_build_query($data);
        $response = $this->curl->request($url, 'POST', $data);
        return json_decode($response, false);
    }
}