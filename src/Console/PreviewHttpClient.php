<?php

namespace Chengxinyun\Console;

use Chengxinyun\HttpClient;

/** Captures the fully prepared request without opening a connection. */
final class PreviewHttpClient extends HttpClient
{
    private $request;

    public function sendRequest($method, $url, $options = []): string
    {
        $parameters = json_decode($options['body'] ?? '{}', true, 512, JSON_BIGINT_AS_STRING);
        if (isset($parameters['sign'])) {
            $parameters['sign'] = '[REDACTED]';
        }
        $this->request = ['sent' => false, 'method' => $method, 'url' => $url, 'parameters' => $parameters];
        return '{"status":"S000"}';
    }

    public function getRequest(): array
    {
        return $this->request;
    }
}
