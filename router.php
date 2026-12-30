<?php

declare(strict_types=1);

/**
 * Security router for PHP built-in server (`php -S 127.0.0.1:8080 router.php`).
 * Blocks direct HTTP access to secrets, database files, source code, and CLI scripts.
 */
$uriPath = parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH) ?: '/';
$decoded = rawurldecode($uriPath);

$blockedPrefixes = [
    '/.env',
    '/.git',
    '/storage',
    '/src',
    '/database',
    '/bot.php',
    '/scheduler.php',
    '/call_worker.php',
    '/router.php',
    '/README.md',
    '/start_bot.bat',
    '/start_web.bat',
    '/start_bot_hidden.vbs',
    '/deploy',
    '/Dockerfile',
    '/render.yaml',
    '/mobile-app',
];

$lowerPath = strtolower($decoded);
if (str_starts_with($lowerPath, '/.env') || str_starts_with($lowerPath, '/.ht') || str_starts_with($lowerPath, '/.git')) {
    http_response_code(403);
    header('Content-Type: text/plain; charset=utf-8');
    echo '403 Forbidden';
    exit;
}
foreach ($blockedPrefixes as $prefix) {
    if ($lowerPath === strtolower($prefix) || str_starts_with($lowerPath, strtolower($prefix) . '/')) {
        http_response_code(403);
        header('Content-Type: text/plain; charset=utf-8');
        echo '403 Forbidden';
        exit;
    }
}

if (preg_match('/\.(sqlite|sqlite-wal|sqlite-shm|sql|env|log|bat|py|md|yml|yaml|lock)$/i', $decoded)) {
    http_response_code(403);
    header('Content-Type: text/plain; charset=utf-8');
    echo '403 Forbidden';
    exit;
}

// Serve Android APK with proper MIME type & download header (fallback to GitHub Release if missing)
if ($lowerPath === '/dorivaqti.apk' || $lowerPath === '/apk' || $lowerPath === '/download/dorivaqti.apk') {
    $apkFile = __DIR__ . '/DoriVaqti.apk';
    if (is_file($apkFile) && filesize($apkFile) > 102400) {
        header('Content-Type: application/vnd.android.package-archive');
        header('Content-Disposition: attachment; filename="DoriVaqti.apk"');
        header('Content-Length: ' . filesize($apkFile));
        header('Cache-Control: public, max-age=3600');
        readfile($apkFile);
        exit;
    }
    header('Location: https://github.com/xabibullayevabdulvohid8-cell/dori/releases/download/v1.0-apk/DoriVaqti.apk', true, 302);
    exit;
}

$fullPath = __DIR__ . $decoded;
if ($decoded !== '/' && is_file($fullPath)) {
    return false; // Let built-in server serve safe static assets (CSS/JS/images) and api.php/index.php
}

if ($decoded === '/' || $decoded === '') {
    require __DIR__ . '/index.php';
    exit;
}

http_response_code(404);
header('Content-Type: text/plain; charset=utf-8');
echo '404 Not Found';
