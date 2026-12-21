#!/usr/bin/env php
<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$autoload = dirname(__DIR__) . '/vendor/autoload.php';
// Composer's generated proxy sets $_composer_autoload_path when installed as a dependency.
if (isset($_composer_autoload_path)) {
    $autoload = $_composer_autoload_path;
}
if (!is_file($autoload)) {
    fwrite(STDERR, '请先在项目目录执行 composer install。' . PHP_EOL);
    exit(2);
}
require $autoload;

exit((new \Chengxinyun\Console\Application())->run(array_slice($argv, 1), STDOUT, STDERR));
