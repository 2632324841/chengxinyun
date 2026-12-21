<?php

namespace Chengxinyun;

use Chengxinyun\Exception\ApiException;
use Chengxinyun\Exception\InvalidResponseException;
use GuzzleHttp\ClientInterface;

class Core
{
    protected $secretKey;
    protected $config;
    protected $httpClient;

    /** @param string|array|Config $config Legacy secret key strings remain supported. */
    public function __construct($config, $httpClient = null)
    {
        if (is_string($config)) {
            $config = ['secret_key' => $config];
        }
        $this->config = $config instanceof Config ? $config : new Config($config);
        $this->secretKey = $this->config->get('secret_key');
        if ($httpClient !== null && !$httpClient instanceof HttpClient && !$httpClient instanceof ClientInterface) {
            throw new \InvalidArgumentException('httpClient must be HttpClient or Guzzle ClientInterface.');
        }
        $this->httpClient = $httpClient instanceof HttpClient ? $httpClient : new HttpClient($httpClient);
    }

    public function getConfig(): Config
    {
        return $this->config;
    }

    public function getHttpClient(): HttpClient
    {
        return $this->httpClient;
    }

    public function setTest($isTest = true): self
    {
        if (!is_bool($isTest)) {
            throw new \InvalidArgumentException('isTest must be a boolean.');
        }
        $this->config = $this->config->with(['environment' => $isTest ? 'testing' : 'production', 'base_uri' => null]);
        return $this;
    }

    /** @deprecated Use setTest(). Retained for the original misspelled API. */
    public function setTset($isTest = true): self
    {
        return $this->setTest($isTest);
    }

    public function generateSignature($params): string
    {
        return (new Signature($this->secretKey))->generate($params);
    }

    public function request($method, $url, $data = []): array
    {
        if (!is_string($url) || !preg_match('~^/[A-Za-z0-9/_-]+$~D', $url)) {
            throw new \InvalidArgumentException('API path must be an absolute path without a host, query or traversal.');
        }
        if (!is_array($data)) {
            throw new \InvalidArgumentException('Request data must be an array.');
        }
        $method = strtoupper($method);
        if (!in_array($method, ['GET', 'POST'], true)) {
            throw new \InvalidArgumentException('Only GET and POST are supported.');
        }
        $options = [
            'timeout' => $this->config->get('timeout'),
            'connect_timeout' => $this->config->get('connect_timeout'),
            'headers' => ['Accept' => 'application/json'],
        ];
        if ($method === 'GET') {
            $options['query'] = $data;
        } else {
            $body = json_encode((object) $data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRESERVE_ZERO_FRACTION);
            if ($body === false) {
                throw new \InvalidArgumentException('Request data cannot be encoded as JSON.');
            }
            $options['body'] = $body;
            $options['headers']['Content-Type'] = 'application/json';
        }
        $raw = $this->httpClient->sendRequest($method, $this->config->getBaseUri() . $url, $options);
        $response = json_decode($raw, true, 512, JSON_BIGINT_AS_STRING);
        if (json_last_error() !== JSON_ERROR_NONE || !is_array($response) || substr(ltrim($raw), 0, 1) !== '{') {
            throw new InvalidResponseException('Chengxinyun response must be a JSON object.');
        }
        if (!isset($response['status']) || !is_string($response['status'])) {
            throw new InvalidResponseException('Chengxinyun response is missing a valid status.');
        }
        if ($this->config->get('throw_on_api_error') && $response['status'] !== 'S000') {
            throw new ApiException($response);
        }
        return $response;
    }

    protected function callEndpoint(string $operation, array $data): array
    {
        $endpoint = Endpoints::get($operation);
        $identity = $endpoint['identity'];
        if (!array_key_exists($identity, $data)) {
            $data[$identity] = $this->config->get($identity === 'agentNumber' ? 'agent_number' : 'partner_code');
        }
        $data['timestamp'] = $this->getCurrentMilliseconds();
        unset($data['sign']);
        foreach ($endpoint['required'] as $field) {
            if (!array_key_exists($field, $data) || $data[$field] === null || $data[$field] === '' || (is_array($data[$field]) && !$data[$field])) {
                throw new \InvalidArgumentException($operation . ': missing required field ' . $field . '.');
            }
        }
        foreach ($endpoint['lists'] as $field => $required) {
            if (!isset($data[$field]) || !is_array($data[$field]) || array_keys($data[$field]) !== range(0, count($data[$field]) - 1)) {
                throw new \InvalidArgumentException($operation . ': ' . $field . ' must be a non-empty list.');
            }
            foreach ($data[$field] as $item) {
                if (!is_array($item)) {
                    throw new \InvalidArgumentException($operation . ': list items must be objects.');
                }
                foreach ($required as $name) {
                    if (!array_key_exists($name, $item) || $item[$name] === null || $item[$name] === '') {
                        throw new \InvalidArgumentException($operation . ': missing ' . $field . '[].' . $name . '.');
                    }
                }
            }
        }
        $signed = [];
        foreach ($endpoint['signed'] as $field) {
            if (!array_key_exists($field, $data)) {
                throw new \InvalidArgumentException($operation . ': missing signed field ' . $field . '.');
            }
            $signed[$field] = $data[$field];
        }
        $data['sign'] = $this->generateSignature($signed);
        return $this->request('POST', $endpoint['path'], $data);
    }

    protected function postData($property)
    {
        $data = json_decode(file_get_contents('php://input'), true, 512, JSON_BIGINT_AS_STRING);
        return $this->getPropertyValue($property, is_array($data) ? $data : []);
    }

    protected function getPropertyValue($property, $dataArray)
    {
        foreach (explode('.', $property) as $key) {
            if (!is_array($dataArray) || !array_key_exists($key, $dataArray)) {
                return null;
            }
            $dataArray = $dataArray[$key];
        }
        return $dataArray;
    }

    protected function getCurrentMilliseconds()
    {
        return PHP_INT_SIZE >= 8 ? (int) floor(microtime(true) * 1000) : sprintf('%.0f', floor(microtime(true) * 1000));
    }

    public function __debugInfo(): array
    {
        return ['config' => $this->config];
    }
}
