<?php

namespace Chengxinyun\Exception;

class ApiException extends \RuntimeException
{
    private $response;

    public function __construct(array $response)
    {
        $this->response = $response;
        parent::__construct('Chengxinyun API returned a business error.');
    }

    public function getResponse(): array
    {
        return $this->response;
    }

    public function getStatus(): string
    {
        return (string) ($this->response['status'] ?? '');
    }
}
