<?php

declare(strict_types=1);

use DoriBot\ReminderScheduler;

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI only');
}

$app = require __DIR__ . '/src/bootstrap.php';

$isLoop = in_array('--loop', $argv ?? [], true);
$lockPath = __DIR__ . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'scheduler.lock';
$lockFp = @fopen($lockPath, 'c+');
if ($lockFp === false || !flock($lockFp, LOCK_EX | LOCK_NB)) {
    echo "[Scheduler] Allaqachon ishlab turibdi.\n";
    exit(0);
}
fwrite($lockFp, (string) getmypid());
fflush($lockFp);

$scheduler = new ReminderScheduler($app['pdo'], $app['telegram']);

if (!$isLoop) {
    $stats = $scheduler->runOnce();
    echo sprintf(
        "[%s] sent=%d retried=%d missed=%d\n",
        date('Y-m-d H:i:s'),
        $stats['sent'],
        $stats['retried'],
        $stats['missed']
    );
    exit(0);
}

echo "[Scheduler] Parallel daemon ishga tushdi.\n";
$lastMinute = '';
$lastTick = 0;
while (true) {
    try {
        $curMinute = gmdate('Y-m-d H:i');
        if ($curMinute !== $lastMinute || (time() - $lastTick) >= 20) {
            $stats = $scheduler->runOnce();
            $lastMinute = $curMinute;
            $lastTick = time();
            if (($stats['sent'] + $stats['retried'] + $stats['missed']) > 0) {
                echo sprintf(
                    "[%s] sent=%d retried=%d missed=%d\n",
                    date('Y-m-d H:i:s'),
                    $stats['sent'],
                    $stats['retried'],
                    $stats['missed']
                );
            }
        }
    } catch (Throwable $e) {
        error_log('[DoriBot] Scheduler loop error: ' . $e->getMessage());
    }
    sleep(2);
}
