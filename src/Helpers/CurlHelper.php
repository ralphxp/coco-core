<?php
namespace Codizium\Core\Helpers;

class CurlHelper
{
    protected $curl;
    protected $headers = [];
    protected $options = [];

    public function __construct()
    {
        $this->curl = curl_init();
        $this->setDefaultOptions();
    }

    protected function setDefaultOptions()
    {
        $this->options = [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS => 5,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
        ];
    }

    public function setHeader($key, $value)
    {
        $this->headers[$key] = $value;
        return $this;
    }

    public function setHeaders(array $headers)
    {
        $this->headers = array_merge($this->headers, $headers);
        return $this;
    }

    public function setOption($option, $value)
    {
        $this->options[$option] = $value;
        return $this;
    }

    public function request($url, $method = 'GET', $data = null)
    {
        curl_setopt($this->curl, CURLOPT_URL, $url);
        curl_setopt($this->curl, CURLOPT_CUSTOMREQUEST, $method);

        if (!empty($this->headers)) {
            curl_setopt($this->curl, CURLOPT_HTTPHEADER, $this->formatHeaders());
        }

        if ($data) {
            curl_setopt($this->curl, CURLOPT_POSTFIELDS, $data);
        }

        foreach ($this->options as $option => $value) {
            curl_setopt($this->curl, $option, $value);
        }

        return curl_exec($this->curl);
    }

    protected function formatHeaders()
    {
        $formatted = [];
        foreach ($this->headers as $key => $value) {
            $formatted[] = "$key: $value";
        }
        return $formatted;
    }

    public function getError()
    {
        return curl_error($this->curl);
    }

    public function close()
    {
        curl_close($this->curl);
    }

    public function __destruct()
    {
        $this->close();
    }
}
