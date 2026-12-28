<?php

declare(strict_types=1);

use DoriBot\VoiceCallService;

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI only');
}

$app = require __DIR__ . '/src/bootstrap.php';

$isLoop = in_array('--loop', $argv ?? [], true);
$lockPath = __DIR__ . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'call_worker.lock';
$lockFp = @fopen($lockPath, 'c+');
if ($lockFp === false || !flock($lockFp, LOCK_EX | LOCK_NB)) {
    echo "[CallWorker] Allaqachon ishlab turibdi.\n";
    exit(0);
}
fwrite($lockFp, (string) getmypid());
fflush($lockFp);

$voiceService = new VoiceCallService($app['pdo']);

if (!$isLoop) {
    $stats = $voiceService->dispatchQueuedCallsParallel(25);
    echo sprintf(
        "[%s] provider=%s dialed=%d simulated=%d failed=%d\n",
        date('Y-m-d H:i:s'),
        $voiceService->getActiveProvider(),
        $stats['dialed'],
        $stats['simulated'],
        $stats['failed']
    );
    exit(0);
}

echo '[CallWorker] Parallel telefon worker ishga tushdi (provider=' . $voiceService->getActiveProvider() . ").\n";
while (true) {
    try {
        $stats = $voiceService->dispatchQueuedCallsParallel(20);
        if (($stats['dialed'] + $stats['simulated'] + $stats['failed']) > 0) {
            echo sprintf(
                "[%s] dialed=%d simulated=%d failed=%d\n",
                date('Y-m-d H:i:s'),
                $stats['dialed'],
                $stats['simulated'],
                $stats['failed']
            );
        }
    } catch (Throwable $e) {
        error_log('[DoriBot] CallWorker error: ' . $e->getMessage());
    }
    sleep(2);
}
