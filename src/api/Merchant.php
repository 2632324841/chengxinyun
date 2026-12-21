<?php

namespace Chengxinyun\api;

use Chengxinyun\Core;

class Merchant extends Core
{
    public function listTax(array $data = []): array
    {
        return $this->callEndpoint('merchant.listTax', $data);
    }

    public function merchants_list_tax(array $data = []): array
    {
        return $this->listTax($data);
    }

    public function sign(array $data = []): array
    {
        return $this->callEndpoint('merchant.sign', $data);
    }

    public function merchants_sign(array $data = []): array
    {
        return $this->sign($data);
    }

    public function listInfo(array $data = []): array
    {
        return $this->callEndpoint('merchant.listInfo', $data);
    }

    public function merchants_list_info(array $data = []): array
    {
        return $this->listInfo($data);
    }
}
