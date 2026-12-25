<?php

namespace SajjadRakhshani\IrSmsGates\Classes;

use \Exception;
use \Throwable;

class FarazSms implements GateWayInterface
{
    use Validate;

    public function __construct(protected string $api_key, protected string $base_url = 'https://api.farazsms.com')
    {
    }

    private function sendRequest(array $vars) : bool
    {
        $this->validate(['to', 'from', 'text'], $vars);
        return $this->post('/ws/v1/sms/simple', [
            'text' => $vars['text'],
            'recipients' => is_array($vars['to']) ? array_values($vars['to']) : [$vars['to']],
            'line_number' => $vars['from'],
            'number_format' => 'english',
        ]);
    }

    private function sendPatternRequest(array $vars) : bool
    {
        $this->validate(['to', 'from', 'text', 'pattern'], $vars);
        return $this->post('/ws/v1/sms/pattern', [
            'code' => $vars['pattern'],
            'attributes' => $this->patternAttributes($vars['text']),
            'recipient' => is_array($vars['to']) ? (string) reset($vars['to']) : $vars['to'],
            'line_number' => $vars['from'],
            'number_format' => 'english',
        ]);
    }

    private function patternAttributes(string|array $text) : array
    {
        if (!is_array($text)) return ['var1' => $text];
        $is_list = $text === [] || array_keys($text) === range(0, count($text) - 1);
        if ($is_list) {
            $attributes = [];
            foreach ($text as $index => $value) {
                $attributes['var' . ($index + 1)] = $value;
            }
            return $attributes;
        }
        return $text;
    }

    private function post(string $path, array $payload) : bool
    {
        $url = rtrim($this->base_url, '/') . $path;
        $body = json_encode($payload, JSON_UNESCAPED_UNICODE);
        $curl = curl_init($url);
        curl_setopt_array($curl, [
            CURLOPT_POST => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => [
                'Api-Key: ' . $this->api_key,
                'Content-Type: application/json',
                'Accept: application/json',
            ],
            CURLOPT_POSTFIELDS => $body,
            CURLOPT_TIMEOUT => 30,
        ]);
        $response = curl_exec($curl);
        $http_code = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
        $curl_error = curl_error($curl);
        curl_close($curl);

        if ($response === false) {
            $this->logError($curl_error !== '' ? $curl_error : 'Faraz SMS request failed');
            return false;
        }

        $decoded = json_decode($response, true);
        if ($http_code === 200 && is_array($decoded) && (($decoded['status'] ?? '') === 'success')) {
            return true;
        }

        $this->logError(is_string($response) ? $response : 'Faraz SMS request failed');
        return false;
    }

    private function logError(string $text) : void
    {
        try {
            (new Log())->logToFile($text);
        }catch (Throwable){}
    }

    public function send(array $vars) : bool
    {
        $request = (!empty($vars['pattern'])) ? 'sendPatternRequest' : 'sendRequest';
        try {
            return $this->$request($vars);
        }catch (Exception $exception){
            $this->logError($exception->getMessage());
            return false;
        }
    }
}
