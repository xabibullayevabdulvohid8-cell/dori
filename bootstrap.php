<?php

declare(strict_types=1);

use DoriBot\Database;
use DoriBot\Env;
use DoriBot\TelegramClient;

$rootDir = dirname(__DIR__);

require_once __DIR__ . '/Env.php';
require_once __DIR__ . '/Database.php';
require_once __DIR__ . '/Support.php';
require_once __DIR__ . '/TelegramAuth.php';
require_once __DIR__ . '/TelegramClient.php';
require_once __DIR__ . '/SpeechToTextService.php';
require_once __DIR__ . '/MedicineDictionary.php';
require_once __DIR__ . '/AiRecipeParser.php';
require_once __DIR__ . '/BotAssistant.php';
require_once __DIR__ . '/VoiceCallService.php';
require_once __DIR__ . '/BotHandler.php';
require_once __DIR__ . '/ReminderScheduler.php';

Env::load($rootDir . DIRECTORY_SEPARATOR . '.env');

$timezone = Env::get('APP_TIMEZONE', 'Asia/Tashkent');
date_default_timezone_set($timezone);

$pdo = Database::connection($rootDir);
$telegram = new TelegramClient(Env::get('TELEGRAM_BOT_TOKEN', ''));

return [
    'rootDir' => $rootDir,
    'timezone' => $timezone,
    'pdo' => $pdo,
    'telegram' => $telegram,
];
