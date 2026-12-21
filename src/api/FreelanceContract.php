<?php

namespace Chengxinyun\api;

use Chengxinyun\Core;

class FreelanceContract extends Core
{
    public function signContract(array $data = []): array
    {
        return $this->callEndpoint('freelance.signContract', $data);
    }

    public function sign_contract(array $data = []): array
    {
        return $this->signContract($data);
    }

    public function listInfo(array $data = []): array
    {
        return $this->callEndpoint('freelance.listInfo', $data);
    }

    public function list_info(array $data = []): array
    {
        return $this->listInfo($data);
    }

    public function signUrl(array $data = []): array
    {
        return $this->callEndpoint('freelance.signUrl', $data);
    }

    public function sign_url(array $data = []): array
    {
        return $this->signUrl($data);
    }
}
