<?php

namespace Chengxinyun\api;

use Chengxinyun\Core;

class Recharge extends Core
{
    public function getAccount(array $data = []): array
    {
        return $this->callEndpoint('recharge.getAccount', $data);
    }

    public function get_account(array $data = []): array
    {
        return $this->getAccount($data);
    }

    public function getRecharge(array $data = []): array
    {
        return $this->callEndpoint('recharge.getRecharge', $data);
    }

    public function get_recharge(array $data = []): array
    {
        return $this->getRecharge($data);
    }

    public function addRechargeOrder(array $data = []): array
    {
        return $this->callEndpoint('recharge.addRechargeOrder', $data);
    }

    public function add_recharge_order(array $data = []): array
    {
        return $this->addRechargeOrder($data);
    }

    public function getRechargeResult(array $data = []): array
    {
        return $this->callEndpoint('recharge.getRechargeResult', $data);
    }

    public function get_recharge_result(array $data = []): array
    {
        return $this->getRechargeResult($data);
    }

    public function listRechargeResult(array $data = []): array
    {
        return $this->callEndpoint('recharge.listRechargeResult', $data);
    }

    public function list_recharge_result(array $data = []): array
    {
        return $this->listRechargeResult($data);
    }

    public function createPaymentOrder(array $data = []): array
    {
        return $this->callEndpoint('recharge.createPaymentOrder', $data);
    }

    public function create_payment_order(array $data = []): array
    {
        return $this->createPaymentOrder($data);
    }
}
