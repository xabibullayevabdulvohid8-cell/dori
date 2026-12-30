<?php

declare(strict_types=1);

use DoriBot\BotHandler;
use DoriBot\ReminderScheduler;

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI only');
}

$app = require __DIR__ . '/src/bootstrap.php';

// Single-instance guard so two polling workers can never fight over getUpdates (409 Conflict)
$lockPath = __DIR__ . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'bot.lock';
$lockFp = @fopen($lockPath, 'c+');
if ($lockFp === false || !flock($lockFp, LOCK_EX | LOCK_NB)) {
    echo "[DoriBot] Allaqachon ishlab turibdi (dublikat to‘xtatildi).\n";
    exit(42);
}
fwrite($lockFp, (string) getmypid());
fflush($lockFp);

/** @var PDO $pdo */
$pdo = $app['pdo'];
/** @var DoriBot\TelegramClient $telegram */
$telegram = $app['telegram'];
/** @var string $timezone */
$timezone = $app['timezone'];

$handler = new BotHandler($pdo, $telegram, $timezone);
$scheduler = new ReminderScheduler($pdo, $telegram);

// Ensure polling works even if a webhook was previously configured
try {
    $telegram->deleteWebhook(false);
    $telegram->setMyCommands([
        ['command' => 'start', 'description' => 'Botni boshlash'],
        ['command' => 'add', 'description' => 'Yangi dori qo‘shish'],
        ['command' => 'list', 'description' => 'Dorilarim ro‘yxati'],
        ['command' => 'report', 'description' => 'Bugungi jadval va hisobot'],
        ['command' => 'test', 'description' => 'Test eslatma (ovozli)'],
        ['command' => 'settings', 'description' => 'Til, ovoz, jim soat va yaqin inson'],
        ['command' => 'lang', 'description' => 'Tilni tanlash (UZ / RU / EN)'],
        ['command' => 'name', 'description' => 'Ismni o‘zgartirish'],
        ['command' => 'cancel', 'description' => 'Joriy amalni bekor qilish'],
    ]);
    $miniAppUrl = trim(\DoriBot\Env::get('MINIAPP_URL', ''));
    // Always prefer the instant zero-black-screen GitHub Pages loader over the raw Render wake URL
    if ($miniAppUrl === '' || $miniAppUrl === 'https://dori-907b.onrender.com/miniapp.php') {
        $miniAppUrl = 'https://xabibullayevabdulvohid8-cell.github.io/dori/';
    }
    if (str_starts_with($miniAppUrl, 'https://')) {
        $telegram->request('setChatMenuButton', [
            'menu_button' => [
                'type' => 'web_app',
                'text' => '📱 Ilova',
                'web_app' => ['url' => $miniAppUrl],
            ],
        ]);
    }
} catch (Throwable $e) {
    error_log('[DoriBot] Startup warning: ' . $e->getMessage());
}

$inlineScheduler = !in_array('--no-scheduler', $argv ?? [], true)
    && \DoriBot\Env::get('DISABLE_INLINE_SCHEDULER', '0') !== '1';
$offset = getStoredOffset($pdo);
$lastSchedulerTick = 0;
$lastSchedulerMinute = '';
$consecutiveErrors = 0;

echo "[DoriBot] Ishga tushdi (@dori_time_bot)" . ($inlineScheduler ? '' : ' [fast polling mode]') . ". To‘xtatish uchun Ctrl+C bosing.\n";

while (true) {
    try {
        // Handle incoming user messages/taps FIRST for minimum latency
        $updates = $telegram->getUpdates($offset, 5);
        $consecutiveErrors = 0;
        $dirtyOffset = false;
        foreach ($updates as $update) {
            $updateId = (int) ($update['update_id'] ?? 0);
            try {
                $handler->handleUpdate($update);
            } catch (Throwable $e) {
                error_log('[DoriBot] Update #' . $updateId . ' error: ' . $e->getMessage());
            }
            if ($updateId >= $offset) {
                $offset = $updateId + 1;
                $dirtyOffset = true;
            }
        }
        if ($dirtyOffset) {
            storeOffset($pdo, $offset);
        }

        // Run inline scheduler only when no dedicated scheduler.php --loop worker is running
        if ($inlineScheduler) {
            $curMinute = gmdate('Y-m-d H:i');
            if ($curMinute !== $lastSchedulerMinute || (time() - $lastSchedulerTick) >= 20) {
                $stats = $scheduler->runOnce();
                $lastSchedulerTick = time();
                $lastSchedulerMinute = $curMinute;
                if (($stats['sent'] + $stats['retried'] + $stats['missed']) > 0) {
                    echo sprintf(
                        "[%s] Eslatmalar: yuborildi=%d, qayta=%d, javobsiz=%d\n",
                        date('Y-m-d H:i:s'),
                        $stats['sent'],
                        $stats['retried'],
                        $stats['missed']
                    );
                }
            }
        }
    } catch (Throwable $e) {
        $consecutiveErrors++;
        error_log('[DoriBot] Loop error: ' . $e->getMessage());
        $delayUs = min(2000000, 350000 * $consecutiveErrors);
        usleep($delayUs);
    }
}

function getStoredOffset(PDO $pdo): int
{
    $stmt = $pdo->prepare('SELECT meta_value FROM bot_meta WHERE meta_key = :k');
    $stmt->execute([':k' => 'last_update_id']);
    $val = $stmt->fetchColumn();
    return $val !== false ? (int) $val : 0;
}

function storeOffset(PDO $pdo, int $offset): void
{
    $driver = (string) $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
    if ($driver === 'mysql') {
        $stmt = $pdo->prepare(
            'INSERT INTO bot_meta (meta_key, meta_value) VALUES (:k, :v)
             ON DUPLICATE KEY UPDATE meta_value = VALUES(meta_value)'
        );
    } else {
        $stmt = $pdo->prepare(
            'INSERT INTO bot_meta (meta_key, meta_value) VALUES (:k, :v)
             ON CONFLICT(meta_key) DO UPDATE SET meta_value = excluded.meta_value'
        );
    }
    $stmt->execute([':k' => 'last_update_id', ':v' => (string) $offset]);
}
