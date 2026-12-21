<?php

// Independent expectations: do not derive these from Endpoints::all().
$merchant = [
    'merchantsName' => '测试商户', 'enterpriseIdNumber' => 'TEST-ID', 'typeOfTaxpayer' => 0,
    'businessLicenseAddress' => 'https://example.com/license.jpg', 'taxSourcesId' => 1,
    'feeRates' => '6.00', 'projectName' => '测试项目',
];
$recharge = [
    'merchantsAccountId' => 16, 'merchantsName' => '测试商户', 'merchantsAccount' => '00001234',
    'merchantsBank' => '测试银行', 'rechargeAmount' => '10.00', 'rechargeTime' => '1641002400000',
    'rechargeVoucher' => 'https://example.com/voucher.jpg', 'rechargeRemark' => '备注',
];
$invoice = [
    'invoiceType' => 0, 'categoryOfInvoice' => '测试类目', 'shippingAddress' => '测试地址',
    'nameOfRecipient' => '测试收件人', 'contactNumber' => '00000000000', 'amountOfApply' => '10.00',
    'email' => 'test@example.com', 'openingBank' => '测试银行', 'bankAccount' => '00001234',
];
$person = ['name' => '测试用户', 'phone' => '00000000000', 'idCard' => 'TEST-ONLY'];

// service, camelCase method, legacy method, path, data, extra signed fields, identity.
return [
    ['Merchant', 'listTax', 'merchants_list_tax', '/cxy/merchantsSign/listTax', ['pageNum' => 1], [], 'agentNumber'],
    ['Merchant', 'sign', 'merchants_sign', '/cxy/merchantsSign/merchantsSign', $merchant, ['merchantsName', 'enterpriseIdNumber', 'typeOfTaxpayer', 'businessLicenseAddress', 'taxSourcesId', 'feeRates'], 'agentNumber'],
    ['Merchant', 'listInfo', 'merchants_list_info', '/cxy/merchantsSign/listInfo', ['partnerCode' => '000123'], [], 'agentNumber'],
    ['FreelanceContract', 'signContract', 'sign_contract', '/cxy/freelanceContract/signContract', ['dtlList' => [$person]], [], 'partnerCode'],
    ['FreelanceContract', 'listInfo', 'list_info', '/cxy/freelanceContract/listInfo', ['pageSize' => 20], [], 'partnerCode'],
    ['FreelanceContract', 'signUrl', 'sign_url', '/cxy/dg/freelanceContract/signUrl', ['dtlList' => [$person], 'frontUrl' => 'https://example.com/done'], [], 'partnerCode'],
    ['Salary', 'add', 'add', '/cxy/salary/add', ['orderDetailList' => [array_merge($person, ['partnerOrderId' => 'TEST-1', 'cash' => 1, 'accountType' => 1, 'accountCard' => '00001234'])]], [], 'partnerCode'],
    ['Salary', 'detail', 'detail', '/cxy/salary/detail', ['batchId' => 'PC-TEST'], ['batchId'], 'partnerCode'],
    ['Salary', 'orderDtl', 'order_dtl', '/cxy/salary/orderDtl', ['partnerOrderId' => 'TEST-1'], [], 'partnerCode'],
    ['Salary', 'balance', 'balance', '/cxy/salary/balance', [], [], 'partnerCode'],
    ['Salary', 'refundList', 'refund_list', '/cxy/salary/refundList', ['batchId' => 'PC-TEST'], [], 'partnerCode'],
    ['Salary', 'calculator', 'calculator', '/cxy/salary/calculator', ['salaryPayDto' => [['idCard' => 'TEST-ONLY', 'name' => '测试用户', 'paymentAmount' => 1]]], [], 'partnerCode'],
    ['Recharge', 'getAccount', 'get_account', '/recharge/getAccount', [], [], 'partnerCode'],
    ['Recharge', 'getRecharge', 'get_recharge', '/recharge/getRecharge', ['accountId' => 16, 'amount' => '10.00'], ['accountId'], 'partnerCode'],
    ['Recharge', 'addRechargeOrder', 'add_recharge_order', '/recharge/addRechargeOrder', $recharge, ['merchantsAccountId', 'merchantsName', 'merchantsAccount', 'merchantsBank', 'rechargeAmount', 'rechargeTime', 'rechargeVoucher'], 'partnerCode'],
    ['Recharge', 'getRechargeResult', 'get_recharge_result', '/recharge/getRechargeResult', ['rechargeNumber' => 'CZ-TEST'], ['rechargeNumber'], 'partnerCode'],
    ['Recharge', 'listRechargeResult', 'list_recharge_result', '/recharge/listRechargeResult', ['startDate' => '1641002400000', 'endDate' => '1641002400010'], [], 'partnerCode'],
    ['Recharge', 'createPaymentOrder', 'create_payment_order', '/recharge/createPaymentOrder', ['merchantsAccountId' => 16, 'merchantsAccount' => '00001234', 'rechargeAmount' => '10.00', 'rechargeRemark' => '备注'], ['merchantsAccountId', 'merchantsAccount', 'rechargeAmount'], 'partnerCode'],
    ['Invoice', 'getInvoiceType', 'get_invoice_type', '/invoice/getInvoiceType', [], [], 'partnerCode'],
    ['Invoice', 'addInvoice', 'add_invoice', '/invoice/addInvoice', $invoice, ['invoiceType', 'categoryOfInvoice', 'shippingAddress', 'nameOfRecipient', 'contactNumber', 'amountOfApply', 'email'], 'partnerCode'],
    ['Invoice', 'getInvoiceResult', 'get_invoice_result', '/invoice/getInvoiceResult', ['invoiceOrderNumber' => 'KP-TEST'], ['invoiceOrderNumber'], 'partnerCode'],
    ['DutyPaidProof', 'listInfo', 'list_info', '/cxy/dutyPaidProof/list', ['dutyPaidProofMonth' => '2026-11', 'pageNum' => 1], [], 'partnerCode'],
];
