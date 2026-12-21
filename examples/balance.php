<?php

require dirname(__DIR__) . '/vendor/autoload.php';

use Chengxinyun\Client;
use Chengxinyun\Exception\ApiException;
use Chengxinyun\Exception\InvalidResponseException;
use Chengxinyun\Exception\TransportException;

try {
    $config = require dirname(__DIR__) . '/config/chengxinyun.php';
    $client = new Client($config->with(['throw_on_api_error' => true]));
    // Read-only query. No payment, recharge or invoice is created.
    $result = $client->salary()->balance();
    echo json_encode($result, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) . PHP_EOL;
} catch (ApiException $exception) {
    fwrite(STDERR, 'Platform business error: ' . $exception->getStatus() . PHP_EOL);
    exit(1);
} catch (TransportException | InvalidResponseException | InvalidArgumentException $exception) {
    fwrite(STDERR, $exception->getMessage() . PHP_EOL);
    exit(1);
}
