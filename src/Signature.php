<?php

namespace Chengxinyun;

/** Implements the platform's documented wire protocol. */
final class Signature
{
    private $secretKey;

    public function __construct(string $secretKey)
    {
        if (trim($secretKey) === '') {
            throw new \InvalidArgumentException('secret_key is required.');
        }
        $this->secretKey = $secretKey;
    }

    public function generate(array $parameters): string
    {
        unset($parameters['sign']);
        ksort($parameters, SORT_STRING);
        $text = '';
        foreach ($parameters as $key => $value) {
            if (!is_string($value) && !is_int($value)) {
                throw new \InvalidArgumentException('Signed field ' . $key . ' must be a string or integer; use decimal strings for money.');
            }
            $text .= $key . '=' . $value . '&';
        }
        return md5($text . $this->secretKey);
    }

    public function verify(array $parameters, string $signature): bool
    {
        return preg_match('/^[a-f0-9]{32}$/iD', $signature) === 1
            && hash_equals($this->generate($parameters), strtolower($signature));
    }

    public function __debugInfo(): array
    {
        return ['secretKey' => '[REDACTED]'];
    }
}
