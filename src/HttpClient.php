<?php

namespace Chengxinyun;

use Chengxinyun\Exception\TransportException;
use GuzzleHttp\Client;
use GuzzleHttp\ClientInterface;
use GuzzleHttp\Exception\GuzzleException;

class HttpClient
{
    private static $instance;
    private $client;

    public function __construct(?ClientInterface $client = null)
    {
        $this->client = $client ?? new Client();
    }

    /** @deprecated Inject HttpClient or a Guzzle ClientInterface into Core/Client. */
    public static function getInstance(): self
    {
        if (!self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public function sendRequest($method, $url, $options = []): string
    {
        $options['allow_redirects'] = false;
        $options['http_errors'] = false;
        $options['verify'] = true;
        $options += ['timeout' => 30, 'connect_timeout' => 10];
        try {
            $response = $this->client->request($method, $url, $options);
        } catch (GuzzleException $exception) {
            throw new TransportException('Chengxinyun request failed; query the order status before resubmitting.', 0, $exception);
        }
        $status = $response->getStatusCode();
        if ($status < 200 || $status >= 300) {
            throw new TransportException('Chengxinyun returned HTTP ' . $status . '.', $status);
        }
        return (string) $response->getBody();
    }
}
