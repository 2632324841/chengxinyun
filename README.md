# 橙薪云 PHP SDK v2.0.0

基于[官网开发入口](https://www.chengxinyun.com/dev/)及其中链接的在线接口文档重构。覆盖商户、自由职业者签约、费用发放、充值、发票、完税凭证及回调；保留原有 `Factory` 和下划线方法。

接口覆盖、签名字段和文档缺项见 [API 核对记录](docs/api-coverage.md)，升级差异见 [CHANGELOG](CHANGELOG.md)。

## 安装和验证

PHP >= 7.2.5，需要 JSON 扩展。建议使用仍在维护的 PHP 版本。

在现有项目中通过 Composer 安装 2.x：

```bash
composer require deadlymous/chengxinyun:^2.0
```

从 1.x 升级前，请按 [v2.0.0 升级说明](CHANGELOG.md#升级时需要调整)调整回调处理和异常捕获。

从源码运行或参与开发时：

```bash
composer install
composer validate --strict
composer check
```

`composer check` 执行语法检查和离线 Mock 回归，不向平台发请求；`php Test.php` 也是离线测试。依赖锁按 PHP 7.2.5 解析，CI 配置覆盖 PHP 7.2/7.4/8.0/8.2/8.4/8.5。

## 配置和调用

```php
require __DIR__ . '/vendor/autoload.php';

use Chengxinyun\Client;

$sdk = new Client([
    'secret_key' => '平台分配的密钥',
    'partner_code' => '平台分配的商户号',
    'agent_number' => '平台分配的渠道号', // 仅商户管理接口需要
    'environment' => 'production',
    'timeout' => 30,
    'connect_timeout' => 10,
    'throw_on_api_error' => true,
]);

$result = $sdk->salary()->balance();
```

没有默认凭证。商户号、渠道号、银行卡号等请用字符串，保留前导零。服务方法自动补入所需商户/渠道号，并在每次请求前重新生成毫秒时间戳和签名；传参可显式覆盖商户号或渠道号。

| 配置键 | 默认值 | 含义 |
| --- | --- | --- |
| secret_key | 必填 | 平台分配的签名密钥 |
| partner_code | 空字符串 | 除商户管理外的请求所需商户号；也可逐次传入 |
| agent_number | 空字符串 | 商户管理请求所需渠道号；也可逐次传入 |
| environment | production | production / testing |
| base_uri | null | 自定义 HTTPS API 根地址，须包含 `/api` |
| timeout | 30 | 请求总超时，正数秒 |
| connect_timeout | 10 | 建连超时，正数秒；具体支持取决于 Guzzle handler |
| throw_on_api_error | false | true 时将非 S000 业务状态转为 ApiException |

生产地址是 `https://www.chengxinyun.com/api`。测试请将平台确认的测试地址写入 `base_uri`；`testing` 默认保留旧 SDK 的 demo 域名，当前可用性未验证。

也可使用进程环境变量，名称见 [.env.example](.env.example)：

```php
use Chengxinyun\Config;

$sdk = new Client(Config::fromEnvironment());
// 或：$sdk = new Client(require __DIR__ . '/config/chengxinyun.php');
```

SDK 不自动加载 `.env`。请由应用的环境加载器将变量传入 PHP 进程，或直接传入配置数组；已有框架配置时可自行映射到数组。`Config::fromEnvironment($overrides)` 中的显式配置优先。

Windows PowerShell 的只读余额查询示例：

```powershell
$env:CHENGXINYUN_SECRET_KEY = '平台密钥'
$env:CHENGXINYUN_PARTNER_CODE = '平台商户号'
php examples/balance.php
```

真实请求前，需要平台配置相关 IP 白名单。示例中的凭证均为占位内容。

## 独立命令行调用

无需接入框架，在 SDK 根目录即可运行：

```powershell
Set-Location D:\github\chengxinyun
php bin/chengxinyun.php --help
php bin/chengxinyun.php --list
```

配置可沿用前面的进程环境变量，也可以复制 JSON 模板，填入真实凭证：

```powershell
Copy-Item config/chengxinyun.example.json config/chengxinyun.local.json
# 编辑 config/chengxinyun.local.json 后查询余额。
php bin/chengxinyun.php salary balance --config=config/chengxinyun.local.json

# 先在 examples/requests/salary-detail.json 中填写实际 batchId。
php bin/chengxinyun.php salary detail --config=config/chengxinyun.local.json --params-file=examples/requests/salary-detail.json

# 只校验参数和预览，不发请求；输出 sent=false，签名已隐藏。
php bin/chengxinyun.php salary detail --config=config/chengxinyun.local.json --params-file=examples/requests/salary-detail.json --dry-run
```

`config/*.local.json` 已加入 Git 忽略。`--config` 为 JSON 文件，配置值覆盖环境变量；`--params` 接收内联 JSON，`--params-file` 接收 UTF-8 JSON 文件，支持 Windows UTF-8 BOM，两者二选一。参数中金额请用十进制字符串。

`--list` 包含旧下划线方法。未加 `--dry-run` 时会真实调用平台；创建发放、充值、开票等方法会执行相应业务。回调验签继续使用 PHP SDK 的 `Callback`，不属于此命令行的业务方法列表。

成功响应以 JSON 输出到 stdout，配置/网络错误写入 stderr。退出码：`0` 成功或预览完成，`1` 平台业务失败，`2` 配置/参数错误，`3` 网络/响应错误。PowerShell 通过 `$LASTEXITCODE` 获取。

离线回归测试仍使用 `composer test` 或 `php Test.php`。真实调用需要平台凭证和 IP 白名单；`--help`、`--list` 无需凭证，`--dry-run` 仍需有效配置。

通过 Composer 安装到其他项目后，也可以使用 `vendor/bin/chengxinyun.php` 生成的入口。

## 常用业务

```php
// 商户列表，SDK 使用配置中的 agent_number。
$merchants = $sdk->merchant()->listInfo(['pageNum' => 1, 'pageSize' => 20]);

// 创建有感签署链接。
$links = $sdk->freelanceContract()->signUrl([
    'dtlList' => [[
        'name' => '实际姓名',
        'phone' => '实际手机号',
        'idCard' => '实际身份证号',
    ]],
    'frontUrl' => 'https://your-app.example.com/sign-complete',
]);

// 费用试算，paymentAmount 单位为分。
$calculated = $sdk->salary()->calculator([
    'salaryPayDto' => [[
        'idCard' => '实际身份证号',
        'name' => '实际姓名',
        'paymentAmount' => 10000,
    ]],
]);

// 汇付充值动态码，十进制金额使用字符串。
$payment = $sdk->recharge()->createPaymentOrder([
    'merchantsAccountId' => 16,
    'merchantsAccount' => '实际付款银行卡号',
    'rechargeAmount' => '100.00',
]);

$proofs = $sdk->dutyPaidProof()->listInfo([
    'dutyPaidProofMonth' => '2026-11', 'pageNum' => 1, 'pageSize' => 20,
]);
```

发放中的 `cash`、试算中的 `paymentAmount` 单位为分；充值、开票及费率等 BigDecimal 参数用文档规定的单位和十进制字符串，如 `'100.00'`、`'6.00'`。参与签名的浮点数会被拒绝。

所有完整方法见 [接口表](docs/api-coverage.md)。平台返回字段原样保留，成功状态为 `S000`；SDK 不将传输成功当成业务成功。

## 兼容原有调用

```php
use Chengxinyun\Factory;

$merchant = Factory::Merchant('平台密钥');
$result = $merchant->merchants_list_info([
    'agentNumber' => '平台渠道号', 'pageNum' => 1, 'pageSize' => 20,
]);

$salary = Factory::Salary(['secret_key' => '平台密钥', 'partner_code' => '平台商户号']);
$result = $salary->order_dtl(['partnerOrderId' => '业务订单号']);
```

原有下划线方法及 `setTset()` 保留。工厂每次返回独立实例；需要复用配置状态时，请保存该实例。`setTest()` / `setTset()` 会清除自定义 `base_uri`，并使用相应默认环境地址。

`Core::request()` 是低层传输接口，不自动选择签名字段；业务调用优先使用服务方法。

## 回调处理

```php
use Chengxinyun\api\Callback;
use Chengxinyun\Exception\InvalidCallbackException;

try {
    $event = $sdk->callback()->parse(file_get_contents('php://input'));
    // 事务中持久化去重键并处理 $event['msgMethod'] 和 $event['bizContent']。
    // 完成业务状态核对并提交事务后，再确认通知。
    echo Callback::ACKNOWLEDGEMENT; // 纯文本 ok
} catch (InvalidCallbackException $exception) {
    http_response_code(400);
    echo 'invalid callback';
}
```

`parse()` 验签成功后返回带 `msgMethod` 和数组 `bizContent` 的报文。旧方法 `salary()`、`merchant_change()`、`return_invoice()` 等返回已验签的 `bizContent`，事件不匹配返回 `false`；无效报文或签名抛出 `InvalidCallbackException`。配置了 `partner_code` 时也校验回调商户是否一致。

支持 `recharge`、`invoice`、`salary`、`salary_refund`、`merchants`、`average_sign_result` 六类事件。充值、开票回调因官方文档缺少明确验签规则，默认拒绝处理，需提供**经平台确认并实际验证签名**的自定义验证器：

```php
// 由你的应用实现这段 callable，并按平台确认的协议计算、比较签名。
// 接收 ($originalEnvelope, $decodedBizContent, Chengxinyun\Signature $signer)。
// 仅严格返回 true 才算通过；需要原始字节时可通过闭包捕获 $rawBody。
$event = $sdk->callback()->parse($rawBody, $platformConfirmedVerifier);
```

文档中的字段拼写、事件名冲突及签名范围详见 [回调核对记录](docs/api-coverage.md#回调)。重复通知应按事件及业务编号持久化去重；签名并不替代金额、订单归属与最终状态核对。只有处理成功才返回 `ok`。

[examples/callback.php](examples/callback.php) 是集成骨架：未配置真实业务处理器时返回 503，不会空确认通知。将业务处理器作为 `$GLOBALS['chengxinyun_callback_handler']` 注入后再由应用路由包含该文件。

## 异常和测试注入

- `InvalidArgumentException`：配置、必填字段、列表结构或签名值类型不合法。
- `TransportException`：网络失败、重定向或非 2xx HTTP 状态。
- `InvalidResponseException`：响应不是有效 JSON 对象或缺少字符串 `status`。
- `ApiException`：开启 `throw_on_api_error` 后收到非 `S000`；通过 `getStatus()`、`getResponse()` 获取业务详情。
- `InvalidCallbackException`：回调结构错误、商户不符、缺少验证规则或验签失败。

默认不自动重试发放、充值、开票请求。网络失败时先用原订单号查询状态，再由业务决定后续操作。

```php
// 可以注入 Guzzle ClientInterface 或 Chengxinyun\HttpClient。
// 具体 MockHandler + history 示例见 tests/run.php。
$sdk = new Client($config, $guzzleClient);
```

普通 `print_r` 调试信息会遮蔽密钥；调试扩展或序列化可能绕过此展示方式，请勿把 SDK 对象、完整请求/响应、回调报文或异常链写入公开日志。
