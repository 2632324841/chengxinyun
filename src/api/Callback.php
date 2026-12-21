<?php

namespace Chengxinyun\api;

use Chengxinyun\Core;
use Chengxinyun\Exception\InvalidCallbackException;
use Chengxinyun\Signature;

class Callback extends Core
{
    const ACKNOWLEDGEMENT = 'ok';
    private $input;

    /**
     * Decodes and verifies before exposing business data.
     * Custom verifiers receive the original envelope, normalized bizContent and Signature.
     * Recharge/invoice require a platform-confirmed verifier due to incomplete documentation.
     */
    public function parse($payload = null, ?callable $verifier = null): array
    {
        $envelope = $this->decode($payload);
        return $this->verifyEnvelope($envelope, $verifier);
    }

    private function verifyEnvelope(array $envelope, ?callable $verifier): array
    {
        $content = $envelope['bizContent'];
        if (is_string($content)) {
            $content = $this->decodeObject($content);
        }
        if (!is_array($content) || !$content || array_keys($content) === range(0, count($content) - 1)) {
            throw new InvalidCallbackException('bizContent must be a non-empty JSON object.');
        }
        $partner = $content['partnerCode'] ?? ($content['partnCodeer'] ?? null);
        $configuredPartner = $this->config->get('partner_code');
        if ($configuredPartner !== '' && (!is_string($partner) || !hash_equals($configuredPartner, $partner))) {
            throw new InvalidCallbackException('Callback merchant does not match the configured merchant.');
        }
        $signature = new Signature($this->secretKey);
        if ($verifier !== null) {
            $valid = $verifier($envelope, $content, $signature) === true;
        } else {
            $fields = [
                'salary' => ['partnerCode', 'batchId', 'timestamp'],
                'salary_refund' => ['partnerCode', 'batchId', 'partnerOrderId', 'timestamp'],
                'merchants' => ['partnerCode', 'merchantsState', 'timestamp'],
                'average_sign_result' => ['partnerCode', 'timestamp', 'contractNumber'],
            ];
            if (!isset($fields[$envelope['msgMethod']])) {
                throw new InvalidCallbackException('This callback requires a platform-confirmed custom verifier.');
            }
            $parameters = [];
            foreach ($fields[$envelope['msgMethod']] as $field) {
                if (!array_key_exists($field, $content) || $content[$field] === '' || $content[$field] === null) {
                    throw new InvalidCallbackException('Callback is missing signed field ' . $field . '.');
                }
                $parameters[$field] = $content[$field];
            }
            if (!isset($content['sign']) || !is_string($content['sign'])) {
                throw new InvalidCallbackException('Callback signature is missing.');
            }
            try {
                $valid = $signature->verify($parameters, $content['sign']);
            } catch (\InvalidArgumentException $exception) {
                throw new InvalidCallbackException('Callback signed fields have invalid types.', 0, $exception);
            }
        }
        if (!$valid) {
            throw new InvalidCallbackException('Callback signature verification failed.');
        }
        $envelope['bizContent'] = $content;
        return $envelope;
    }

    private function decode($payload): array
    {
        if ($payload === null) {
            if ($this->input === null) {
                $this->input = file_get_contents('php://input');
            }
            $payload = $this->input;
        }
        if (is_string($payload)) {
            $payload = $this->decodeObject($payload);
        }
        if (!is_array($payload) || !isset($payload['msgMethod']) || !is_string($payload['msgMethod']) || !array_key_exists('bizContent', $payload)) {
            throw new InvalidCallbackException('Callback must contain msgMethod and bizContent.');
        }
        if (!in_array($payload['msgMethod'], ['recharge', 'invoice', 'salary', 'salary_refund', 'merchants', 'average_sign_result'], true)) {
            throw new InvalidCallbackException('Unknown callback event.');
        }
        return $payload;
    }

    private function decodeObject(string $json): array
    {
        $value = json_decode($json, true, 512, JSON_BIGINT_AS_STRING);
        if (json_last_error() !== JSON_ERROR_NONE || !is_array($value) || substr(ltrim($json), 0, 1) !== '{') {
            throw new InvalidCallbackException('Callback payload must be a valid JSON object.');
        }
        return $value;
    }

    private function content(string $event, $payload, ?callable $verifier)
    {
        $envelope = $this->decode($payload);
        if ($envelope['msgMethod'] !== $event) {
            return false;
        }
        return $this->verifyEnvelope($envelope, $verifier)['bizContent'];
    }

    public function recharge($payload = null, ?callable $verifier = null)
    {
        return $this->content('recharge', $payload, $verifier);
    }

    public function invoicing($payload = null, ?callable $verifier = null)
    {
        return $this->content('invoice', $payload, $verifier);
    }

    public function salary($payload = null, ?callable $verifier = null)
    {
        return $this->content('salary', $payload, $verifier);
    }

    public function return_invoice($payload = null, ?callable $verifier = null)
    {
        return $this->content('salary_refund', $payload, $verifier);
    }

    public function merchant_change($payload = null, ?callable $verifier = null)
    {
        return $this->content('merchants', $payload, $verifier);
    }

    public function average_sign_result($payload = null, ?callable $verifier = null)
    {
        return $this->content('average_sign_result', $payload, $verifier);
    }
}
