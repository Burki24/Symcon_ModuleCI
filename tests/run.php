<?php

declare(strict_types=1);

$encoding = proc_open([PHP_BINARY, __DIR__ . '/../php-tests/scripts/check-encoding.php', dirname(__DIR__)], [STDIN, STDOUT, STDERR], $pipes, dirname(__DIR__));
if (!is_resource($encoding) || proc_close($encoding) !== 0) {
    exit(1);
}

$tests = [
    __DIR__ . '/validate_structure.php',
    __DIR__ . '/encoding.php',
    __DIR__ . '/visu-toolkit.php'
];

foreach ($tests as $test) {
    echo 'Running ' . basename($test) . "...\n";
    passthru(PHP_BINARY . ' ' . escapeshellarg($test), $exitCode);
    if ($exitCode !== 0) {
        exit($exitCode);
    }
}

foreach (['library_metadata.py', 'application_metadata.py', 'style_composer.py'] as $script) {
    $process = proc_open(['python', __DIR__ . '/' . $script], [STDIN, STDOUT, STDERR], $pipes, dirname(__DIR__));
    if (!is_resource($process) || proc_close($process) !== 0) {
        exit(1);
    }
}

echo "All Symcon_ModuleCI tests passed.\n";
