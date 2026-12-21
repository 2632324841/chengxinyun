<?php

namespace Chengxinyun;

/** A configured entry point. Each service gets independent mutable state. */
final class Client
{
    private $config;
    private $httpClient;

    public function __construct($config, $httpClient = null)
    {
        $core = new Core($config, $httpClient);
        $this->config = $core->getConfig();
        $this->httpClient = $core->getHttpClient();
    }

    public function merchant(): api\Merchant
    {
        return new api\Merchant($this->config, $this->httpClient);
    }

    public function freelanceContract(): api\FreelanceContract
    {
        return new api\FreelanceContract($this->config, $this->httpClient);
    }

    public function salary(): api\Salary
    {
        return new api\Salary($this->config, $this->httpClient);
    }

    public function recharge(): api\Recharge
    {
        return new api\Recharge($this->config, $this->httpClient);
    }

    public function invoice(): api\Invoice
    {
        return new api\Invoice($this->config, $this->httpClient);
    }

    public function dutyPaidProof(): api\DutyPaidProof
    {
        return new api\DutyPaidProof($this->config, $this->httpClient);
    }

    public function callback(): api\Callback
    {
        return new api\Callback($this->config, $this->httpClient);
    }

    public function __debugInfo(): array
    {
        return ['config' => $this->config];
    }
}
