<?php

require dirname(__DIR__) . '/vendor/autoload.php';

use Chengxinyun\Client;
use Chengxinyun\Config;
use Chengxinyun\Core;
use Chengxinyun\Factory;
use Chengxinyun\Signature;
use Chengxinyun\api\Callback;
use Chengxinyun\Exception\ApiException;
use Chengxinyun\Exception\InvalidCallbackException;
use Chengxinyun\Exception\InvalidResponseException;
use Chengxinyun\Exception\TransportException;
use GuzzleHttp\Client as Guzzle;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;

error_reporting(E_ALL);
set_error_handler(function ($level, $message, $file, $line) {
    if (error_reporting() & $level) {
        throw new ErrorException($message, 0, $level, $file, $line);
    }
    return false;
});

$tests = [];
function test($name, callable $body) { global $tests; $tests[$name] = $body; }
function same($expected, $actual) {
    if ($expected !== $actual) {
        throw new RuntimeException('Expected ' . var_export($expected, true) . '; got ' . var_export($actual, true));
    }
}
function raises($class, callable $body) {
    try { $body(); } catch (Throwable $error) {
        if ($error instanceof $class) { return $error; }
        throw $error;
    }
    throw new RuntimeException('Expected exception ' . $class);
}
function http(array $responses, array &$history) {
    $stack = HandlerStack::create(new MockHandler($responses));
    $stack->push(Middleware::history($history));
    return new Guzzle(['handler' => $stack]);
}
function settings(array $extra = []) {
    return array_replace(['secret_key' => 'test-secret', 'partner_code' => '000123', 'agent_number' => '000456'], $extra);
}
function success() { return new Response(200, [], '{"status":"S000","msg":"操作成功","data":{}}'); }
function callbackPayload($event, array $signed, array $extra = []) {
    $content = array_merge($extra, $signed);
    $content['sign'] = (new Signature('test-secret'))->generate($signed);
    return ['msgMethod' => $event, 'bizContent' => $content];
}

test('published signature example', function () {
    $signer = new Signature('f296e_abd93_05589_22c0f_2fdb5');
    same('83013f46f856bf697a331a74f6757b08', $signer->generate(['timestamp' => '1589868717233', 'partnerCode' => '2020051410002560268']));
});
test('signature preserves zero and decimal strings, ignores sign', function () {
    $signer = new Signature('test-secret');
    same(md5('a=0&b=10.00&test-secret'), $signer->generate(['b' => '10.00', 'a' => 0, 'sign' => 'old']));
    same(true, $signer->verify(['a' => 0], strtoupper(md5('a=0&test-secret'))));
    same(false, $signer->verify(['a' => 0], 'bad'));
    foreach ([null, false, [], new stdClass(), 1.2] as $value) {
        raises(InvalidArgumentException::class, function () use ($signer, $value) { $signer->generate(['amount' => $value]); });
    }
});

$fixtures = require __DIR__ . '/fixtures.php';
foreach ($fixtures as $fixture) {
    list($service, $modern, $legacy, $path, $data, $fields, $identity) = $fixture;
    foreach (array_unique([$modern, $legacy]) as $method) {
        test($service . '::' . $method . ' path, JSON and signature', function () use ($service, $method, $path, $data, $fields, $identity) {
            $history = [];
            $guzzle = http([success()], $history);
            $instance = Factory::$service(settings(['timeout' => 12, 'connect_timeout' => 3]), $guzzle);
            $input = array_merge($data, ['sign' => 'stale', 'timestamp' => 1]);
            same('S000', $instance->$method($input)['status']);
            same(1, count($history));
            $request = $history[0]['request'];
            same('POST', $request->getMethod());
            same('https://www.chengxinyun.com/api' . $path, (string) $request->getUri());
            same('application/json', $request->getHeaderLine('Content-Type'));
            same('application/json', $request->getHeaderLine('Accept'));
            $body = json_decode((string) $request->getBody(), true);
            same($identity === 'partnerCode' ? '000123' : '000456', $body[$identity]);
            same(true, (float) $body['timestamp'] > 1000000000000);
            $signed = [];
            foreach (array_merge([$identity, 'timestamp'], $fields) as $key) { $signed[$key] = $body[$key]; }
            ksort($signed, SORT_STRING);
            $text = '';
            foreach ($signed as $key => $value) { $text .= $key . '=' . $value . '&'; }
            same(md5($text . 'test-secret'), $body['sign']);
            foreach ($data as $key => $value) { same($value, $body[$key]); }
            same(12.0, $history[0]['options']['timeout']);
            same(3.0, $history[0]['options']['connect_timeout']);
            same(false, $history[0]['options']['allow_redirects']);
            same(true, $history[0]['options']['verify']);
        });
    }
}

test('all documented endpoints have independent fixtures', function () use ($fixtures) {
    same(22, count($fixtures));
    same(22, count(Chengxinyun\Endpoints::all()));
    raises(InvalidArgumentException::class, function () { Chengxinyun\Endpoints::get('missing'); });
});
test('missing parameters are rejected before HTTP', function () use ($fixtures) {
    foreach ($fixtures as $fixture) {
        list($service, $method, , , $data) = $fixture;
        $history = [];
        $instance = Factory::$service(['secret_key' => 'test-secret'], http([], $history));
        raises(InvalidArgumentException::class, function () use ($instance, $method, $data) { $instance->$method($data); });
        same([], $history);
    }
});
test('missing signed fields, zero values and nested list validation', function () {
    $history = [];
    $client = new Client(settings(), http([], $history));
    raises(InvalidArgumentException::class, function () use ($client) { $client->salary()->detail(); });
    raises(InvalidArgumentException::class, function () use ($client) { $client->salary()->orderDtl(); });
    foreach ([[], 'invalid', ['name' => 'user'], [['name' => 'user']], [1 => ['name' => 'user']]] as $list) {
        raises(InvalidArgumentException::class, function () use ($client, $list) { $client->freelanceContract()->signUrl(['dtlList' => $list]); });
    }
    raises(InvalidArgumentException::class, function () use ($client) { $client->salary()->calculator(['salaryPayDto' => [['idCard' => 'TEST', 'name' => 'user']]]); });
    same([], $history);
});
test('per request identity override and custom base URI', function () {
    $history = [];
    $sdk = new Client(settings(['base_uri' => 'https://sandbox.example.com/api/']), http([success()], $history));
    $sdk->salary()->balance(['partnerCode' => '000999']);
    same('https://sandbox.example.com/api/cxy/salary/balance', (string) $history[0]['request']->getUri());
    same('000999', json_decode((string) $history[0]['request']->getBody(), true)['partnerCode']);
});
test('factory instances and client service environments are isolated', function () {
    $a = Factory::Salary('test-secret');
    $b = Factory::Salary('test-secret');
    same(false, $a === $b);
    same($a, $a->setTset());
    same(Config::TESTING_BASE_URI, $a->getConfig()->getBaseUri());
    same(Config::PRODUCTION_BASE_URI, $b->getConfig()->getBaseUri());
    $a->setTest(false);
    same(Config::PRODUCTION_BASE_URI, $a->getConfig()->getBaseUri());
    $client = new Client(settings());
    $client->salary()->setTest();
    same(Config::PRODUCTION_BASE_URI, $client->salary()->getConfig()->getBaseUri());
    foreach (['merchant', 'freelanceContract', 'salary', 'recharge', 'invoice', 'dutyPaidProof', 'callback'] as $method) {
        same(true, $client->$method() instanceof Core);
    }
    Factory::set('named', $a); same($a, Factory::get('named')); Factory::clear(); same(null, Factory::get('named'));
    raises(BadMethodCallException::class, function () { Factory::Missing('key'); });
    raises(InvalidArgumentException::class, function () { Factory::Salary(); });
});

test('configuration validation and debug redaction', function () {
    foreach ([['secret_key' => ''], settings(['environment' => 'dev']), settings(['timeout' => 0]), settings(['timeout' => INF]), settings(['connect_timeout' => 'invalid']), settings(['throw_on_api_error' => 'false']), settings(['partner_code' => 123]), settings(['typo' => true])] as $config) {
        raises(InvalidArgumentException::class, function () use ($config) { new Config($config); });
    }
    foreach (['http://example.com/api', '//example.com/api', 'https://user:pass@example.com/api', 'https://example.com/api?secret=x', 'https://example.com/api#x'] as $uri) {
        raises(InvalidArgumentException::class, function () use ($uri) { new Config(settings(['base_uri' => $uri])); });
    }
    // Native print_r respects __debugInfo; Xdebug's var_dump overload may bypass it.
    $dump = print_r([new Client(settings()), new Signature('test-secret'), Factory::Callback('test-secret')], true);
    same(false, strpos($dump, 'test-secret') !== false);
});
test('environment configuration handles false and overrides', function () {
    $variables = ['CHENGXINYUN_SECRET_KEY', 'CHENGXINYUN_PARTNER_CODE', 'CHENGXINYUN_THROW_ON_API_ERROR', 'CHENGXINYUN_TIMEOUT'];
    $saved = [];
    foreach ($variables as $name) { $saved[$name] = getenv($name); }
    try {
        putenv('CHENGXINYUN_SECRET_KEY=test-env-key'); putenv('CHENGXINYUN_PARTNER_CODE=000111');
        putenv('CHENGXINYUN_THROW_ON_API_ERROR=false'); putenv('CHENGXINYUN_TIMEOUT=4.5');
        $config = Config::fromEnvironment(['partner_code' => '000222']);
        same('000222', $config->get('partner_code')); same(false, $config->get('throw_on_api_error')); same(4.5, $config->get('timeout'));
        putenv('CHENGXINYUN_THROW_ON_API_ERROR=typo');
        raises(InvalidArgumentException::class, function () { Config::fromEnvironment(); });
    } finally {
        foreach ($saved as $name => $value) { putenv($value === false ? $name : $name . '=' . $value); }
    }
});

test('GET query, invalid paths and JSON input failures', function () {
    $history = [];
    $core = new Core(settings(), http([success()], $history));
    $core->request('get', '/query', ['page' => 1, 'name' => '测试']);
    parse_str($history[0]['request']->getUri()->getQuery(), $query);
    same(['page' => '1', 'name' => '测试'], $query);
    foreach (['https://example.com', '//evil.example.com', '/../path', '/path?x=1'] as $path) {
        raises(InvalidArgumentException::class, function () use ($core, $path) { $core->request('POST', $path); });
    }
    raises(InvalidArgumentException::class, function () use ($core) { $core->request('DELETE', '/path'); });
    raises(InvalidArgumentException::class, function () use ($core) { $core->request('POST', '/path', ['bad' => "\xB1\x31"]); });
    same(1, count($history));
});
test('HTTP errors and network failures are typed and never retried', function () {
    foreach ([new Response(302, ['Location' => 'https://example.com']), new Response(500, [], 'private data'), new ConnectException('private diagnostic', new Request('POST', 'https://example.com'))] as $response) {
        $history = [];
        $core = new Core(settings(), http([$response], $history));
        $error = raises(TransportException::class, function () use ($core) { $core->request('POST', '/path'); });
        same(false, strpos($error->getMessage(), 'private') !== false);
        same(1, count($history));
    }
});
test('invalid responses never masquerade as successful arrays', function () {
    foreach (['<html>Error</html>', 'null', 'true', '[]', '[1,2]', '{}', '{"status":0}', '{"status":null}', '{broken'] as $body) {
        $history = [];
        $core = new Core(settings(), http([new Response(200, [], $body)], $history));
        raises(InvalidResponseException::class, function () use ($core) { $core->request('POST', '/path'); });
    }
});
test('business errors support compatible return and opt-in exceptions', function () {
    $body = '{"status":"S006","msg":"private diagnostic","data":null}';
    $history = [];
    same('S006', (new Core(settings(), http([new Response(200, [], $body)], $history)))->request('POST', '/path')['status']);
    $core = new Core(settings(['throw_on_api_error' => true]), http([new Response(200, [], $body)], $history));
    $error = raises(ApiException::class, function () use ($core) { $core->request('POST', '/path'); });
    same('S006', $error->getStatus()); same('private diagnostic', $error->getResponse()['msg']);
    same(false, strpos($error->getMessage(), 'private') !== false);
});
test('large identifiers survive JSON response parsing', function () {
    $history = [];
    $core = new Core(settings(), http([new Response(200, [], '{"status":"S000","data":{"id":1234567890123456789012345}}')], $history));
    same('1234567890123456789012345', $core->request('POST', '/path')['data']['id']);
});

$callbacks = [
    ['salary', 'salary', ['partnerCode' => '000123', 'batchId' => 'PC-TEST', 'timestamp' => '1641002400000']],
    ['salary_refund', 'return_invoice', ['partnerCode' => '000123', 'batchId' => 'PC-TEST', 'partnerOrderId' => 'TEST-1', 'timestamp' => '1641002400000']],
    ['merchants', 'merchant_change', ['partnerCode' => '000123', 'merchantsState' => 1, 'timestamp' => '1641002400000']],
    ['average_sign_result', 'average_sign_result', ['partnerCode' => '000123', 'timestamp' => '1641002400000', 'contractNumber' => 'FLOW-1']],
];
foreach ($callbacks as $fixture) {
    list($event, $method, $signed) = $fixture;
    test('callback ' . $event . ' routes and verifies', function () use ($event, $method, $signed) {
        $callback = Factory::Callback(settings());
        $payload = callbackPayload($event, $signed, ['extra' => 'kept']);
        same($payload, $callback->parse(json_encode($payload)));
        same($payload['bizContent'], $callback->$method($payload));
        $stringContent = $payload; $stringContent['bizContent'] = json_encode($payload['bizContent']);
        same($payload, $callback->parse($stringContent));
        foreach (array_keys($signed) as $field) {
            $bad = $payload; $bad['bizContent'][$field] = 'tampered';
            raises(InvalidCallbackException::class, function () use ($callback, $bad) { $callback->parse($bad); });
            $bad = $payload; unset($bad['bizContent'][$field]);
            raises(InvalidCallbackException::class, function () use ($callback, $bad) { $callback->parse($bad); });
        }
        same(false, $callback->invoicing($payload));
        same(false, $callback->recharge($payload));
    });
}
test('recharge and invoice require an explicit verified integration rule', function () {
    $callback = Factory::Callback(settings());
    foreach (['recharge' => 'recharge', 'invoice' => 'invoicing'] as $event => $method) {
        $payload = ['msgMethod' => $event, 'bizContent' => ['partnCodeer' => '000123', 'sign' => 'platform-value']];
        raises(InvalidCallbackException::class, function () use ($callback, $payload) { $callback->parse($payload); });
        $called = false;
        $verifier = function ($original, $content, $signature) use (&$called, $payload) {
            same($payload, $original); same($payload['bizContent'], $content); same(true, $signature instanceof Signature);
            $called = true;
            // Test double for a separately verified, platform-confirmed rule.
            return true;
        };
        same($payload['bizContent'], $callback->$method($payload, $verifier)); same(true, $called);
        raises(InvalidCallbackException::class, function () use ($callback, $payload) { $callback->parse($payload, function () { return false; }); });
        raises(InvalidCallbackException::class, function () use ($callback, $payload) { $callback->parse($payload, function () { return 1; }); });
    }
});
test('malformed and unsigned callbacks are rejected', function () {
    $callback = Factory::Callback(settings());
    foreach (['', 'null', '[]', '{}', '{bad', ['msgMethod' => 'unknown', 'bizContent' => []], ['msgMethod' => 'salary', 'bizContent' => []], ['msgMethod' => 'salary', 'bizContent' => [1]], ['msgMethod' => 'salary', 'bizContent' => 'invalid']] as $payload) {
        raises(InvalidCallbackException::class, function () use ($callback, $payload) { $callback->parse($payload); });
    }
    $payload = callbackPayload('salary', ['partnerCode' => '000123', 'batchId' => 'PC-TEST', 'timestamp' => 123]);
    unset($payload['bizContent']['sign']);
    raises(InvalidCallbackException::class, function () use ($callback, $payload) { $callback->parse($payload); });
    same('ok', Callback::ACKNOWLEDGEMENT);
});

require __DIR__ . '/console.php';

$failed = 0;
foreach ($tests as $name => $body) {
    try { $body(); echo '[PASS] ' . $name . PHP_EOL; }
    catch (Throwable $error) { $failed++; fwrite(STDERR, '[FAIL] ' . $name . ': ' . $error->getMessage() . PHP_EOL); }
}
echo count($tests) . ' tests, ' . $failed . ' failures on PHP ' . PHP_VERSION . PHP_EOL;
exit($failed ? 1 : 0);
