<?php

namespace Chengxinyun\api;

use Chengxinyun\Core;

class Salary extends Core
{
    public function add(array $data = []): array
    {
        return $this->callEndpoint('salary.add', $data);
    }

    public function detail(array $data = []): array
    {
        return $this->callEndpoint('salary.detail', $data);
    }

    public function orderDtl(array $data = []): array
    {
        return $this->callEndpoint('salary.orderDtl', $data);
    }

    public function order_dtl(array $data = []): array
    {
        return $this->orderDtl($data);
    }

    public function balance(array $data = []): array
    {
        return $this->callEndpoint('salary.balance', $data);
    }

    public function refundList(array $data = []): array
    {
        return $this->callEndpoint('salary.refundList', $data);
    }

    public function refund_list(array $data = []): array
    {
        return $this->refundList($data);
    }

    public function calculator(array $data = []): array
    {
        return $this->callEndpoint('salary.calculator', $data);
    }
}
