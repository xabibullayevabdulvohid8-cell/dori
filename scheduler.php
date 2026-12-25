<?php

declare(strict_types=1);

use DoriBot\ReminderScheduler;

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI only');
}

$app = require __DIR__ . '/src/bootstrap.php';

$scheduler = new ReminderScheduler($app['pdo'], $app['telegram']);
$stats = $scheduler->runOnce();

echo sprintf(
    "[%s] sent=%d retried=%d missed=%d\n",
    date('Y-m-d H:i:s'),
    $stats['sent'],
    $stats['retried'],
    $stats['missed']
);
