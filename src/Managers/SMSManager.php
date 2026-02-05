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
        $this->baseURl = "https://v3.api.termii.com/api/";
        $this->curl = $curl;
        $this->apiKey = 'TLKSIiRSJKfXDcaTYUDeddvHkwgJuLKJbHhGxnNIFkceCYQdiMHmeFBTtkeDQw';
        $this->curl->setHeader('accept', 'application/json');
        $this->curl->setHeader('Authorization', 'Bearer ' . $this->apiKey);
        $this->curl->setHeader('Cache-Control', 'no-cache');

    }

    public function bulkSms($data)
    {
        $url = $this->baseURl . 'messaging/bulk';
        $data = http_build_query($data);
        $response = $this->curl->request($url, 'POST', $data);
        return json_decode($response, false);
    }

    public function sendSMS($data)
    {
        $curl = curl_init();
       
        $data['api_key'] = 'TLLzINvGDnUspGWvfDrbRSVzPXbHUttMxlWkUKRkGaredqmqyXNWHTUVdHqJbI';
        $post_data = json_encode($data);

        curl_setopt_array($curl, array(
            CURLOPT_URL => $this->baseURl."sms/send",
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => "",
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_TIMEOUT => 0,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => "POST",
            CURLOPT_POSTFIELDS => $post_data,
            CURLOPT_HTTPHEADER => array(
                "Content-Type: application/json"
            ),
        ));

        $response = curl_exec($curl);

        curl_close($curl);
        return json_decode($response, false);
    }
}