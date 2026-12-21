<?php

require dirname(__DIR__) . '/vendor/autoload.php';

use Chengxinyun\Client;
use Chengxinyun\api\Callback;
use Chengxinyun\Exception\InvalidCallbackException;

try {
    $client = new Client(require dirname(__DIR__) . '/config/chengxinyun.php');
    $notification = $client->callback()->parse(file_get_contents('php://input'));
} catch (InvalidCallbackException $exception) {
    http_response_code(400);
    exit('invalid callback');
} catch (InvalidArgumentException $exception) {
    http_response_code(500);
    exit('callback configuration missing');
}

// Supply an application handler accepting ($event, $bizContent).
// It must verify business state, deduplicate and COMMIT its database transaction
// before returning true. This example deliberately refuses to acknowledge until installed.
$handler = $GLOBALS['chengxinyun_callback_handler'] ?? null;
if (!is_callable($handler)) {
    http_response_code(503);
    exit('callback handler is not configured');
}

try {
    if ($handler($notification['msgMethod'], $notification['bizContent']) !== true) {
        http_response_code(500);
        exit('callback processing failed');
    }
} catch (Throwable $exception) {
    http_response_code(500);
    exit('callback processing failed');
}

header('Content-Type: text/plain; charset=utf-8');
echo Callback::ACKNOWLEDGEMENT;
