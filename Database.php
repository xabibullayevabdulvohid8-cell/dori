<?php

declare(strict_types=1);

namespace DoriBot;

use PDO;
use RuntimeException;

/**
 * PDO database connector supporting both zero-config SQLite and MySQL.
 */
final class Database
{
    private static ?PDO $pdo = null;

    public static function connection(string $rootDir): PDO
    {
        if (self::$pdo !== null) {
            return self::$pdo;
        }

        $driver = strtolower(Env::get('DB_DRIVER', 'sqlite'));

        if ($driver === 'mysql') {
            $host = Env::get('DB_HOST', '127.0.0.1');
            $port = Env::get('DB_PORT', '3306');
            $name = Env::get('DB_NAME', 'dori_bot');
            $user = Env::get('DB_USER', 'root');
            $pass = Env::get('DB_PASS', '');

            $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', $host, $port, $name);
            $pdo = new PDO($dsn, $user, $pass, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]);
            self::$pdo = $pdo;
            return self::$pdo;
        }

        if ($driver !== 'sqlite') {
            throw new RuntimeException('Unsupported DB_DRIVER: ' . $driver);
        }

        $relPath = Env::get('SQLITE_PATH', 'storage/dori.sqlite');
        $sqlitePath = str_starts_with($relPath, '/') || preg_match('/^[A-Za-z]:[\\\\\\/]/', $relPath)
            ? $relPath
            : rtrim($rootDir, '\\/') . DIRECTORY_SEPARATOR . ltrim($relPath, '\\/');

        $dir = dirname($sqlitePath);
        if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
            throw new RuntimeException('Failed to create storage directory: ' . $dir);
        }

        $pdo = new PDO('sqlite:' . $sqlitePath, null, null, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
        $pdo->exec('PRAGMA foreign_keys = ON;');
        $pdo->exec('PRAGMA journal_mode = WAL;');
        $pdo->exec('PRAGMA synchronous = NORMAL;');
        $pdo->exec('PRAGMA temp_store = MEMORY;');
        $pdo->exec('PRAGMA cache_size = -16000;');
        $pdo->exec('PRAGMA busy_timeout = 10000;');

        self::ensureSqliteSchema($pdo);
        self::$pdo = $pdo;
        return self::$pdo;
    }

    private static function ensureSqliteSchema(PDO $pdo): void
    {
        $pdo->exec(<<<'SQL'
CREATE TABLE IF NOT EXISTS users (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    telegram_chat_id INTEGER NOT NULL UNIQUE,
    telegram_username TEXT NULL,
    patient_name TEXT NULL,
    first_name TEXT NULL,
    last_name TEXT NULL,
    phone TEXT NULL,
    call_enabled INTEGER NOT NULL DEFAULT 1,
    auth_token TEXT NULL,
    voice_gender TEXT NOT NULL DEFAULT 'auto',
    lang TEXT NOT NULL DEFAULT 'uz',
    timezone TEXT NOT NULL DEFAULT 'Asia/Tashkent',
    is_active INTEGER NOT NULL DEFAULT 1,
    last_seen_at TEXT NULL,
    caregiver_chat_id INTEGER NULL,
    quiet_start TEXT NULL,
    quiet_end TEXT NULL,
    created_at TEXT NOT NULL,
    updated_at TEXT NOT NULL
);

CREATE TABLE IF NOT EXISTS bot_states (
    telegram_chat_id INTEGER PRIMARY KEY,
    step TEXT NOT NULL,
    payload_json TEXT NOT NULL,
    updated_at TEXT NOT NULL
);

CREATE TABLE IF NOT EXISTS medications (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id INTEGER NOT NULL,
    title TEXT NOT NULL,
    dose_text TEXT NULL,
    weekdays_csv TEXT NOT NULL,
    stock_count INTEGER NULL,
    course_days INTEGER NULL,
    end_date TEXT NULL,
    is_active INTEGER NOT NULL DEFAULT 1,
    created_at TEXT NOT NULL,
    updated_at TEXT NOT NULL,
    FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
);

CREATE INDEX IF NOT EXISTS idx_medications_user_active ON medications (user_id, is_active);

CREATE TABLE IF NOT EXISTS medication_times (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    medication_id INTEGER NOT NULL,
    time_local TEXT NOT NULL,
    FOREIGN KEY (medication_id) REFERENCES medications (id) ON DELETE CASCADE
);

CREATE INDEX IF NOT EXISTS idx_med_times_med ON medication_times (medication_id);
CREATE INDEX IF NOT EXISTS idx_med_times_time ON medication_times (time_local);
CREATE INDEX IF NOT EXISTS idx_med_times_time_med ON medication_times (time_local, medication_id);

CREATE TABLE IF NOT EXISTS reminder_logs (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id INTEGER NOT NULL,
    scheduled_date TEXT NOT NULL,
    scheduled_time TEXT NOT NULL,
    scheduled_at_utc TEXT NOT NULL,
    medications_snapshot TEXT NOT NULL,
    status TEXT NOT NULL DEFAULT 'sent',
    attempt_no INTEGER NOT NULL DEFAULT 1,
    snooze_count INTEGER NOT NULL DEFAULT 0,
    next_retry_at_utc TEXT NULL,
    telegram_message_id INTEGER NULL,
    confirmed_at_utc TEXT NULL,
    created_at_utc TEXT NOT NULL,
    updated_at_utc TEXT NOT NULL,
    UNIQUE (user_id, scheduled_date, scheduled_time),
    FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
);

CREATE INDEX IF NOT EXISTS idx_reminder_retry ON reminder_logs (status, next_retry_at_utc);
CREATE INDEX IF NOT EXISTS idx_reminder_date_status ON reminder_logs (scheduled_date, status);
CREATE INDEX IF NOT EXISTS idx_reminder_user_date ON reminder_logs (user_id, scheduled_date, status);
CREATE INDEX IF NOT EXISTS idx_reminder_logs_created ON reminder_logs (created_at_utc);
CREATE INDEX IF NOT EXISTS idx_users_active ON users (is_active);

CREATE TABLE IF NOT EXISTS call_logs (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id INTEGER NOT NULL,
    reminder_log_id INTEGER NULL,
    phone TEXT NULL,
    script_text TEXT NOT NULL,
    provider TEXT NOT NULL DEFAULT 'preview',
    provider_call_sid TEXT NULL,
    status TEXT NOT NULL DEFAULT 'completed',
    attempt_no INTEGER NOT NULL DEFAULT 1,
    next_retry_at_utc TEXT NULL,
    audio_url TEXT NULL,
    error_text TEXT NULL,
    duration_sec INTEGER NOT NULL DEFAULT 0,
    created_at_utc TEXT NOT NULL,
    updated_at_utc TEXT NULL,
    FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
);

CREATE INDEX IF NOT EXISTS idx_call_logs_user ON call_logs (user_id);
CREATE INDEX IF NOT EXISTS idx_call_logs_status_retry ON call_logs (status, next_retry_at_utc);

CREATE TABLE IF NOT EXISTS bot_meta (
    meta_key TEXT PRIMARY KEY,
    meta_value TEXT NOT NULL
);
SQL);

        // Lightweight migrations for existing SQLite databases
        $cols = $pdo->query('PRAGMA table_info(users)')->fetchAll();
        $colNames = array_column($cols, 'name');
        $migrations = [
            'lang' => "ALTER TABLE users ADD COLUMN lang TEXT NOT NULL DEFAULT 'uz'",
            'first_name' => 'ALTER TABLE users ADD COLUMN first_name TEXT NULL',
            'last_name' => 'ALTER TABLE users ADD COLUMN last_name TEXT NULL',
            'phone' => 'ALTER TABLE users ADD COLUMN phone TEXT NULL',
            'call_enabled' => 'ALTER TABLE users ADD COLUMN call_enabled INTEGER NOT NULL DEFAULT 1',
            'auth_token' => 'ALTER TABLE users ADD COLUMN auth_token TEXT NULL',
            'voice_gender' => "ALTER TABLE users ADD COLUMN voice_gender TEXT NOT NULL DEFAULT 'auto'",
            'last_seen_at' => 'ALTER TABLE users ADD COLUMN last_seen_at TEXT NULL',
            'caregiver_chat_id' => 'ALTER TABLE users ADD COLUMN caregiver_chat_id INTEGER NULL',
            'quiet_start' => 'ALTER TABLE users ADD COLUMN quiet_start TEXT NULL',
            'quiet_end' => 'ALTER TABLE users ADD COLUMN quiet_end TEXT NULL',
        ];
        foreach ($migrations as $name => $sql) {
            if (!in_array($name, $colNames, true)) {
                $pdo->exec($sql);
            }
        }
        $pdo->exec('CREATE UNIQUE INDEX IF NOT EXISTS idx_users_auth_token ON users (auth_token)');

        $medCols = array_column($pdo->query('PRAGMA table_info(medications)')->fetchAll(), 'name');
        if (!in_array('stock_count', $medCols, true)) {
            $pdo->exec('ALTER TABLE medications ADD COLUMN stock_count INTEGER NULL');
        }
        if (!in_array('course_days', $medCols, true)) {
            $pdo->exec('ALTER TABLE medications ADD COLUMN course_days INTEGER NULL');
        }
        if (!in_array('end_date', $medCols, true)) {
            $pdo->exec('ALTER TABLE medications ADD COLUMN end_date TEXT NULL');
        }

        $callCols = array_column($pdo->query('PRAGMA table_info(call_logs)')->fetchAll(), 'name');
        $callMigrations = [
            'provider_call_sid' => 'ALTER TABLE call_logs ADD COLUMN provider_call_sid TEXT NULL',
            'attempt_no' => 'ALTER TABLE call_logs ADD COLUMN attempt_no INTEGER NOT NULL DEFAULT 1',
            'next_retry_at_utc' => 'ALTER TABLE call_logs ADD COLUMN next_retry_at_utc TEXT NULL',
            'audio_url' => 'ALTER TABLE call_logs ADD COLUMN audio_url TEXT NULL',
            'error_text' => 'ALTER TABLE call_logs ADD COLUMN error_text TEXT NULL',
            'updated_at_utc' => 'ALTER TABLE call_logs ADD COLUMN updated_at_utc TEXT NULL',
        ];
        foreach ($callMigrations as $name => $sql) {
            if (!in_array($name, $callCols, true)) {
                $pdo->exec($sql);
            }
        }
        $pdo->exec('CREATE INDEX IF NOT EXISTS idx_call_logs_status_retry ON call_logs (status, next_retry_at_utc)');
    }
}
