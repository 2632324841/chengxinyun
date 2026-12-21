<?php

namespace Chengxinyun\api;

use Chengxinyun\Core;

class Invoice extends Core
{
    public function getInvoiceType(array $data = []): array
    {
        return $this->callEndpoint('invoice.getInvoiceType', $data);
    }

    public function get_invoice_type(array $data = []): array
    {
        return $this->getInvoiceType($data);
    }

    public function addInvoice(array $data = []): array
    {
        return $this->callEndpoint('invoice.addInvoice', $data);
    }

    public function add_invoice(array $data = []): array
    {
        return $this->addInvoice($data);
    }

    public function getInvoiceResult(array $data = []): array
    {
        return $this->callEndpoint('invoice.getInvoiceResult', $data);
    }

    public function get_invoice_result(array $data = []): array
    {
        return $this->getInvoiceResult($data);
    }
}
