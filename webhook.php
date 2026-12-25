<?php

declare(strict_types=1);

use DoriBot\BotHandler;
use DoriBot\Env;

$app = require __DIR__ . '/src/bootstrap.php';

$expectedSecret = Env::get('TELEGRAM_WEBHOOK_SECRET', '');
if ($expectedSecret !== '' && $expectedSecret !== 'change_this_random_secret') {
    $providedSecret = (string) ($_SERVER['HTTP_X_TELEGRAM_BOT_API_SECRET_TOKEN'] ?? '');
    if (!hash_equals($expectedSecret, $providedSecret)) {
        http_response_code(403);
        echo 'Forbidden';
        exit;
    }
}

$rawBody = file_get_contents('php://input');
$update = is_string($rawBody) ? json_decode($rawBody, true) : null;

if (!is_array($update)) {
    http_response_code(400);
    echo 'Invalid payload';
    exit;
}

try {
    $handler = new BotHandler($app['pdo'], $app['telegram'], $app['timezone']);
    $handler->handleUpdate($update);
} catch (Throwable $e) {
    error_log('[DoriBot] Webhook error: ' . $e->getMessage());
}

header('Content-Type: application/json; charset=utf-8');
echo '{"ok":true}';
