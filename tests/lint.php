<?php

$root = dirname(__DIR__);
$files = [$root . '/Test.php'];
foreach (['src', 'tests', 'examples', 'config', 'bin'] as $directory) {
    if (!is_dir($root . '/' . $directory)) {
        continue;
    }
    $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root . '/' . $directory));
    foreach ($iterator as $file) {
        if ($file->isFile() && $file->getExtension() === 'php') {
            $files[] = $file->getPathname();
        }
    }
}
foreach ($files as $file) {
    exec(escapeshellarg(PHP_BINARY) . ' -l ' . escapeshellarg($file) . ' 2>&1', $output, $status);
    if ($status !== 0) {
        fwrite(STDERR, implode(PHP_EOL, $output) . PHP_EOL);
        exit(1);
    }
    $output = [];
}
echo 'Syntax OK: ' . count($files) . ' PHP files on PHP ' . PHP_VERSION . PHP_EOL;
