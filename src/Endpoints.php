<?php

namespace Chengxinyun;

/** Auditable request paths and signing fields from the linked API documentation. */
final class Endpoints
{
    public static function all(): array
    {
        return [
            'merchant.listTax' => self::definition('/cxy/merchantsSign/listTax', 'agentNumber'),
            'merchant.sign' => self::definition('/cxy/merchantsSign/merchantsSign', 'agentNumber', [
                'merchantsName', 'enterpriseIdNumber', 'typeOfTaxpayer', 'businessLicenseAddress', 'taxSourcesId', 'feeRates',
            ], ['projectName']),
            'merchant.listInfo' => self::definition('/cxy/merchantsSign/listInfo', 'agentNumber'),
            'freelance.signContract' => self::definition('/cxy/freelanceContract/signContract', 'partnerCode', [], ['dtlList'], ['dtlList' => ['name', 'phone', 'idCard']]),
            'freelance.listInfo' => self::definition('/cxy/freelanceContract/listInfo'),
            'freelance.signUrl' => self::definition('/cxy/dg/freelanceContract/signUrl', 'partnerCode', [], ['dtlList'], ['dtlList' => ['name', 'phone', 'idCard']]),
            // Legacy operation: the current online document omits section 3.1.
            'salary.add' => self::definition('/cxy/salary/add', 'partnerCode', [], ['orderDetailList'], ['orderDetailList' => ['name', 'phone', 'idCard', 'partnerOrderId', 'cash', 'accountType', 'accountCard']]),
            'salary.detail' => self::definition('/cxy/salary/detail', 'partnerCode', ['batchId']),
            'salary.orderDtl' => self::definition('/cxy/salary/orderDtl', 'partnerCode', [], ['partnerOrderId']),
            'salary.balance' => self::definition('/cxy/salary/balance'),
            'salary.refundList' => self::definition('/cxy/salary/refundList'),
            'salary.calculator' => self::definition('/cxy/salary/calculator', 'partnerCode', [], ['salaryPayDto'], ['salaryPayDto' => ['idCard', 'name', 'paymentAmount']]),
            'recharge.getAccount' => self::definition('/recharge/getAccount'),
            'recharge.getRecharge' => self::definition('/recharge/getRecharge', 'partnerCode', ['accountId']),
            'recharge.addRechargeOrder' => self::definition('/recharge/addRechargeOrder', 'partnerCode', [
                'merchantsAccountId', 'merchantsName', 'merchantsAccount', 'merchantsBank', 'rechargeAmount', 'rechargeTime', 'rechargeVoucher',
            ]),
            'recharge.getRechargeResult' => self::definition('/recharge/getRechargeResult', 'partnerCode', ['rechargeNumber']),
            'recharge.listRechargeResult' => self::definition('/recharge/listRechargeResult'),
            'recharge.createPaymentOrder' => self::definition('/recharge/createPaymentOrder', 'partnerCode', ['merchantsAccountId', 'merchantsAccount', 'rechargeAmount']),
            'invoice.getInvoiceType' => self::definition('/invoice/getInvoiceType'),
            'invoice.addInvoice' => self::definition('/invoice/addInvoice', 'partnerCode', [
                'invoiceType', 'categoryOfInvoice', 'shippingAddress', 'nameOfRecipient', 'contactNumber', 'amountOfApply', 'email',
            ]),
            'invoice.getInvoiceResult' => self::definition('/invoice/getInvoiceResult', 'partnerCode', ['invoiceOrderNumber']),
            'dutyPaidProof.list' => self::definition('/cxy/dutyPaidProof/list'),
        ];
    }

    public static function get(string $operation): array
    {
        $all = self::all();
        if (!isset($all[$operation])) {
            throw new \InvalidArgumentException('Unknown operation: ' . $operation);
        }
        return $all[$operation];
    }

    private static function definition(string $path, string $identity = 'partnerCode', array $signed = [], array $required = [], array $lists = []): array
    {
        $signed = array_merge([$identity, 'timestamp'], $signed);
        return [
            'path' => $path, 'identity' => $identity, 'signed' => $signed,
            'required' => array_values(array_unique(array_merge($signed, $required))), 'lists' => $lists,
        ];
    }
}
