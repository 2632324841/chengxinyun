<?php

use Chengxinyun\Console\Application;

function consoleRun(array $arguments, $transport = null): array
{
    $output = fopen('php://temp', 'w+');
    $error = fopen('php://temp', 'w+');
    try {
        $code = (new Application($transport))->run($arguments, $output, $error);
        rewind($output);
        rewind($error);
        return [$code, stream_get_contents($output), stream_get_contents($error)];
    } finally {
        fclose($output);
        fclose($error);
    }
}

function consoleConfigFile(): string
{
    $path = tempnam(sys_get_temp_dir(), 'cxy-cli-');
    file_put_contents($path, json_encode(settings(['throw_on_api_error' => true])));
    return $path;
}

test('CLI help and list require no credentials', function () {
    foreach ([[], ['--help'], ['-h'], ['--list']] as $arguments) {
        list($code, $output, $error) = consoleRun($arguments);
        same(0, $code); same('', $error);
        same(true, strlen($output) > 0);
        if ($arguments === ['--list']) {
            same(true, strpos($output, 'salary balance') !== false);
            same(true, strpos($output, 'merchant merchants_list_info') !== false);
            same(false, strpos($output, 'request') !== false);
            same(false, strpos($output, '__construct') !== false);
        }
    }
});

test('CLI invokes legacy alias using a JSON configuration file', function () {
    $path = consoleConfigFile();
    $history = [];
    try {
        list($code, $output, $error) = consoleRun(['Merchant', 'merchants_list_info', '--config', $path, '--params={"pageNum":1}'], http([success()], $history));
        same(0, $code); same('', $error); same('S000', json_decode($output, true)['status']);
        same('/api/cxy/merchantsSign/listInfo', $history[0]['request']->getUri()->getPath());
        $body = json_decode((string) $history[0]['request']->getBody(), true);
        same(1, $body['pageNum']); same('000456', $body['agentNumber']);
    } finally { unlink($path); }
});

test('CLI reads BOM JSON files and preserves large identifiers', function () {
    $path = consoleConfigFile();
    $parameters = tempnam(sys_get_temp_dir(), 'cxy-cli-');
    file_put_contents($parameters, "\xEF\xBB\xBF" . '{"batchId":"PC-TEST","id":1234567890123456789012345}');
    $history = [];
    try {
        list($code, $output, $error) = consoleRun(['salary', 'detail', '--config=' . $path, '--params-file', $parameters], http([success()], $history));
        same(0, $code); same('', $error);
        $body = json_decode((string) $history[0]['request']->getBody(), true);
        same('PC-TEST', $body['batchId']); same('1234567890123456789012345', $body['id']);
    } finally { unlink($path); unlink($parameters); }
});

test('CLI dry run validates write operations without invoking a transport', function () {
    $path = consoleConfigFile();
    $history = [];
    try {
        list($code, $output, $error) = consoleRun([
            'recharge', 'createPaymentOrder', '--config=' . $path,
            '--params={"merchantsAccountId":16,"merchantsAccount":"00001234","rechargeAmount":"10.00"}', '--dry-run',
        ], http([], $history));
        same(0, $code); same('', $error); same([], $history);
        $preview = json_decode($output, true);
        same(false, $preview['sent']);
        same('https://www.chengxinyun.com/api/recharge/createPaymentOrder', $preview['url']);
        same('10.00', $preview['parameters']['rechargeAmount']);
        same('[REDACTED]', $preview['parameters']['sign']);
        same(false, strpos($output, 'test-secret') !== false);
        list($code) = consoleRun(['salary', 'detail', '--config=' . $path, '--dry-run'], http([], $history));
        same(2, $code); same([], $history);
    } finally { unlink($path); }
});

test('CLI rejects invalid options, JSON and inherited methods before HTTP', function () {
    $path = consoleConfigFile();
    $history = [];
    try {
        $invalid = [
            ['missing', 'balance'], ['salary', 'missing'], ['salary', 'request'],
            ['salary', 'setTest'], ['salary', 'getConfig'], ['salary', '__construct'], ['callback', 'salary'],
            ['salary'], ['salary', 'balance', 'extra'], ['salary', 'balance', '--unknown'],
            ['salary', 'balance', '--params'], ['salary', 'balance', '--params='],
            ['salary', 'balance', '--params=[]'], ['salary', 'balance', '--params=null'],
            ['salary', 'balance', '--params={bad'], ['salary', 'balance', '--dry-run=true'],
            ['salary', 'balance', '--params={}', '--params={}'],
            ['salary', 'balance', '--params={}', '--params-file=' . $path],
            ['salary', 'balance', '--params-file=' . $path . '-missing'],
        ];
        foreach ($invalid as $arguments) {
            $arguments[] = '--config=' . $path;
            list($code, $output, $error) = consoleRun($arguments, http([], $history));
            same(2, $code); same('', $output); same(true, strlen($error) > 0);
        }
        same([], $history);
    } finally { unlink($path); }
});

test('CLI business and transport errors have distinct exit codes', function () {
    $path = consoleConfigFile();
    $history = [];
    try {
        $body = '{"status":"S006","msg":"参数不正确","data":null}';
        list($code, $output, $error) = consoleRun(['salary', 'balance', '--config=' . $path], http([new \GuzzleHttp\Psr7\Response(200, [], $body)], $history));
        same(1, $code); same('', $error); same('S006', json_decode($output, true)['status']);
        foreach ([new \GuzzleHttp\Psr7\Response(503), new \GuzzleHttp\Psr7\Response(200, [], 'not JSON')] as $response) {
            list($code, $output, $error) = consoleRun(['salary', 'balance', '--config=' . $path], http([$response], $history));
            same(3, $code); same('', $output); same(true, strlen($error) > 0);
        }
        // Same business exit code when SDK business exceptions are disabled.
        file_put_contents($path, json_encode(settings()));
        list($code, $output, $error) = consoleRun(['salary', 'balance', '--config=' . $path], http([new \GuzzleHttp\Psr7\Response(200, [], $body)], $history));
        same(1, $code); same('', $error); same('S006', json_decode($output, true)['status']);
    } finally { unlink($path); }
});
