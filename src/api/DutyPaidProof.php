<?php

namespace Chengxinyun\api;

use Chengxinyun\Core;

class DutyPaidProof extends Core
{
    public function listInfo(array $data = []): array
    {
        return $this->callEndpoint('dutyPaidProof.list', $data);
    }

    public function list_info(array $data = []): array
    {
        return $this->listInfo($data);
    }
}
