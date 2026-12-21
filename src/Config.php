<?php

namespace Chengxinyun;

final class Config
{
    const PRODUCTION_BASE_URI = 'https://www.chengxinyun.com/api';
    // Historical sandbox address; confirm availability with the platform.
    const TESTING_BASE_URI = 'https://demo.chengxinyun.vip/api';
    private $values;

    public function __construct(array $values)
    {
        $defaults = [
            'secret_key' => '', 'partner_code' => '', 'agent_number' => '',
            'environment' => 'production', 'base_uri' => null,
            'timeout' => 30, 'connect_timeout' => 10, 'throw_on_api_error' => false,
        ];
        $unknown = array_diff_key($values, $defaults);
        if ($unknown) {
            throw new \InvalidArgumentException('Unknown configuration option: ' . implode(', ', array_keys($unknown)));
        }
        $this->values = array_replace($defaults, $values);
        foreach (['secret_key', 'partner_code', 'agent_number'] as $key) {
            if (!is_string($this->values[$key])) {
                throw new \InvalidArgumentException($key . ' must be a string.');
            }
        }
        if (trim($this->values['secret_key']) === '') {
            throw new \InvalidArgumentException('secret_key is required.');
        }
        if (!in_array($this->values['environment'], ['production', 'testing'], true)) {
            throw new \InvalidArgumentException('environment must be production or testing.');
        }
        foreach (['timeout', 'connect_timeout'] as $key) {
            if (!is_numeric($this->values[$key]) || !is_finite((float) $this->values[$key]) || $this->values[$key] <= 0) {
                throw new \InvalidArgumentException($key . ' must be a positive number of seconds.');
            }
            $this->values[$key] = (float) $this->values[$key];
        }
        if (!is_bool($this->values['throw_on_api_error'])) {
            throw new \InvalidArgumentException('throw_on_api_error must be a boolean.');
        }
        if ($this->values['base_uri'] !== null) {
            $url = $this->values['base_uri'];
            if (!is_string($url) || !filter_var($url, FILTER_VALIDATE_URL)) {
                throw new \InvalidArgumentException('base_uri must be an absolute HTTPS URL.');
            }
            $parts = parse_url($url);
            if ($parts['scheme'] !== 'https' || isset($parts['user']) || isset($parts['pass']) || isset($parts['query']) || isset($parts['fragment'])) {
                throw new \InvalidArgumentException('base_uri must use HTTPS without credentials, query or fragment.');
            }
            $this->values['base_uri'] = rtrim($url, '/');
        }
    }

    /** Loads process environment only. Applications can load their own .env files. */
    public static function fromEnvironment(array $overrides = []): self
    {
        $values = [];
        foreach (['secret_key', 'partner_code', 'agent_number', 'environment', 'base_uri', 'timeout', 'connect_timeout', 'throw_on_api_error'] as $key) {
            $variable = 'CHENGXINYUN_' . strtoupper($key);
            $value = getenv($variable);
            if ($value === false || $value === '') {
                continue;
            }
            if ($key === 'throw_on_api_error') {
                $value = filter_var($value, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
                if ($value === null) {
                    throw new \InvalidArgumentException($variable . ' must be true or false.');
                }
            }
            $values[$key] = $value;
        }
        return new self(array_replace($values, $overrides));
    }

    public function get(string $name)
    {
        if (!array_key_exists($name, $this->values)) {
            throw new \InvalidArgumentException('Unknown configuration option: ' . $name);
        }
        return $this->values[$name];
    }

    public function getBaseUri(): string
    {
        return $this->values['base_uri'] ?? ($this->values['environment'] === 'testing' ? self::TESTING_BASE_URI : self::PRODUCTION_BASE_URI);
    }

    public function with(array $values): self
    {
        return new self(array_replace($this->values, $values));
    }

    public function __debugInfo(): array
    {
        return array_replace($this->values, ['secret_key' => '[REDACTED]']);
    }
}
