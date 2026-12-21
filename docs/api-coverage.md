# 接口核对记录

核对日期：2026-12-22（Asia/Shanghai）。来源：[官网开发入口](https://www.chengxinyun.com/dev/)、入口中「查看在线 API 文档」指向的[橙薪云接口说明](https://alidocs.dingtalk.com/i/nodes/jb9Y4gmKWr5npA1PT9l2oeXY8GXn6lpz)，以及官网展示的 Java 调用示例。

这里记录 SDK 使用的接口路径和签名范围，方便后续与平台版本核对。请求均为 POST JSON，API 根地址为 `https://www.chengxinyun.com/api`。`sign`、毫秒 `timestamp` 由 SDK 生成。

下表「额外签名字段」不含公共字段：商户管理为 `agentNumber,timestamp`，其余为 `partnerCode,timestamp`。**只有文档标记参与签名的字段进入签名串**，列表、分页、备注等仍照常发送。

| 服务 / 方法 | 接口路径 | 额外签名字段 |
| --- | --- | --- |
| Merchant::listTax | /cxy/merchantsSign/listTax | — |
| Merchant::sign | /cxy/merchantsSign/merchantsSign | merchantsName, enterpriseIdNumber, typeOfTaxpayer, businessLicenseAddress, taxSourcesId, feeRates |
| Merchant::listInfo | /cxy/merchantsSign/listInfo | — |
| FreelanceContract::signContract | /cxy/freelanceContract/signContract | — |
| FreelanceContract::listInfo | /cxy/freelanceContract/listInfo | — |
| FreelanceContract::signUrl | /cxy/dg/freelanceContract/signUrl | — |
| Salary::add（保留的旧接口） | /cxy/salary/add | — |
| Salary::detail | /cxy/salary/detail | batchId |
| Salary::orderDtl | /cxy/salary/orderDtl | — |
| Salary::balance | /cxy/salary/balance | — |
| Salary::refundList | /cxy/salary/refundList | — |
| Salary::calculator | /cxy/salary/calculator | — |
| Recharge::getAccount | /recharge/getAccount | — |
| Recharge::getRecharge | /recharge/getRecharge | accountId |
| Recharge::addRechargeOrder | /recharge/addRechargeOrder | merchantsAccountId, merchantsName, merchantsAccount, merchantsBank, rechargeAmount, rechargeTime, rechargeVoucher |
| Recharge::getRechargeResult | /recharge/getRechargeResult | rechargeNumber |
| Recharge::listRechargeResult | /recharge/listRechargeResult | — |
| Recharge::createPaymentOrder | /recharge/createPaymentOrder | merchantsAccountId, merchantsAccount, rechargeAmount |
| Invoice::getInvoiceType | /invoice/getInvoiceType | — |
| Invoice::addInvoice | /invoice/addInvoice | invoiceType, categoryOfInvoice, shippingAddress, nameOfRecipient, contactNumber, amountOfApply, email |
| Invoice::getInvoiceResult | /invoice/getInvoiceResult | invoiceOrderNumber |
| DutyPaidProof::listInfo | /cxy/dutyPaidProof/list | — |

## 新增接口参数

- `signUrl`：必传 `dtlList`，每项含 `name,phone,idCard`；`frontUrl` 为可选回跳地址。
- `calculator`：必传 `salaryPayDto`，每项含 `idCard,name,paymentAmount`，金额单位为分。
- `createPaymentOrder`：必传 `merchantsAccountId,merchantsAccount,rechargeAmount`，`rechargeRemark` 可选；文档注明仅用于汇付充值。
- `DutyPaidProof::listInfo`：支持 `dutyPaidProofMonth`（YYYY-MM）、`pageNum,pageSize`。
- `Merchant::sign`：`projectName` 为必填但不参与签名。
- `getRecharge`：支持可选 `amount`，用于支付宝安全发充值金额，不参与签名。

## 回调

| msgMethod | SDK 方法 | 默认验签字段（来自 bizContent） |
| --- | --- | --- |
| recharge | recharge | 文档缺项，需要平台确认的自定义验证器 |
| invoice | invoicing | 文档缺项，需要平台确认的自定义验证器 |
| salary | salary | partnerCode, batchId, timestamp |
| salary_refund | return_invoice | partnerCode, batchId, partnerOrderId, timestamp |
| merchants | merchant_change | partnerCode, merchantsState, timestamp |
| average_sign_result | average_sign_result | partnerCode, timestamp, contractNumber |

`bizContent` 同时接受 JSON 对象和 JSON 字符串。已有的 `return_invoice()` 实际对应费用退票事件，与发票结果回调 `invoicing()` 分开。

文档要求业务处理成功后返回纯文本 `ok`，并描述最多 5 次通知：首次立即、之后按 5/10/20/30 分钟间隔重试。SDK 不用一个短时间窗口拒绝这些合法的延迟通知；业务方应持久化去重键，核对订单状态并在事务提交后确认。

## 文档限制及处理

1. 在线文档在 2.3 之后直接进入 3.2，未提供 3.1 创建发放的完整参数表。`Salary::add` 保留原路径和签名方式，必填列表依据旧 SDK 与官网 Java 示例；本次未通过真实发放验证。
2. 充值回调表将外层和内层都标注为参与 MD5，却未列出 `sign`；商户号写作 `partnCodeer`。开票回调虽列出 `sign`，但没有签名字段列，也使用 `partnCodeer`。SDK 不推测这两类的签名串，默认抛出 `InvalidCallbackException`；平台确认后通过 `parse($payload, $verifier)` 接入规则。
3. 自由职业者签署回调参数表写 `average_sign_result`，示例却写 `merchants`。SDK 采用参数表事件名；保留返回字段拼写 `protocalAddress`，不擅自改写平台数据。
4. 官网脚本保留了一段 AES 说明，当前开发页面实际链接的在线接口文档采用 POST JSON + MD5。SDK 按该在线文档实现，没有启用一个缺少明确参数及版本约定的 AES 模式。
5. 旧 SDK 的 `https://demo.chengxinyun.vip/api` 仅作为旧环境切换方法的兼容地址。官网当前入口未确认该测试域名可用；测试接入请使用平台提供的 HTTPS 地址配置 `base_uri`。

上述限制均不影响离线 Mock 测试。真实接入仍需要平台分配的商户号、渠道号、密钥及相应的 IP 白名单。
