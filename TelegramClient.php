<?php

declare(strict_types=1);

namespace DoriBot;

use RuntimeException;

/**
 * Minimal Telegram Bot API client over cURL.
 */
final class TelegramClient
{
    private string $token;
    private string $apiBase;
    /** @var \CurlHandle|null */
    private $apiHandle = null;
    /** @var \CurlMultiHandle|null */
    private $multiHandle = null;
    /** @var \CurlHandle|null */
    private $multiEditHandle = null;
    /** @var \CurlHandle|null */
    private $multiAnswerHandle = null;

    public function __construct(string $botToken)
    {
        $token = trim($botToken);
        if ($token === '' || str_contains($token, 'YOUR_TELEGRAM_BOT_TOKEN')) {
            throw new RuntimeException('TELEGRAM_BOT_TOKEN is not configured in .env');
        }
        $this->token = $token;
        $this->apiBase = 'https://api.telegram.org/bot' . $token . '/';
    }

    public function __destruct()
    {
        if ($this->multiHandle !== null) {
            if ($this->multiEditHandle !== null) {
                curl_multi_remove_handle($this->multiHandle, $this->multiEditHandle);
                curl_close($this->multiEditHandle);
            }
            if ($this->multiAnswerHandle !== null) {
                curl_multi_remove_handle($this->multiHandle, $this->multiAnswerHandle);
                curl_close($this->multiAnswerHandle);
            }
            curl_multi_close($this->multiHandle);
            $this->multiHandle = null;
            $this->multiEditHandle = null;
            $this->multiAnswerHandle = null;
        }
        if ($this->apiHandle !== null) {
            curl_close($this->apiHandle);
            $this->apiHandle = null;
        }
    }

    /**
     * @param array<string, mixed> $params
     * @return array<string, mixed>
     */
    public function request(string $method, array $params = [], int $timeoutSec = 12): array
    {
        $jsonBody = json_encode($params, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($jsonBody === false) {
            throw new RuntimeException('Failed to JSON-encode Telegram request');
        }

        $lastErr = '';
        for ($attempt = 1; $attempt <= 2; $attempt++) {
            $ch = $this->getApiHandle();
            $opts = [
                CURLOPT_URL => $this->apiBase . $method,
                CURLOPT_POST => true,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_HTTPHEADER => ['Content-Type: application/json; charset=utf-8', 'Connection: keep-alive'],
                CURLOPT_POSTFIELDS => $jsonBody,
                CURLOPT_CONNECTTIMEOUT => 4,
                CURLOPT_TIMEOUT => $timeoutSec,
                CURLOPT_ENCODING => '',
                CURLOPT_TCP_KEEPALIVE => 1,
                CURLOPT_TCP_NODELAY => 1,
                CURLOPT_IPRESOLVE => CURL_IPRESOLVE_V4,
                CURLOPT_FORBID_REUSE => false,
            ];
            if (defined('CURL_HTTP_VERSION_2_0')) {
                $opts[CURLOPT_HTTP_VERSION] = CURL_HTTP_VERSION_2_0;
            }
            curl_setopt_array($ch, $opts);

            $raw = curl_exec($ch);
            $errno = curl_errno($ch);
            $error = curl_error($ch);

            if ($raw !== false && $errno === 0) {
                $decoded = json_decode((string) $raw, true);
                if (!is_array($decoded)) {
                    throw new RuntimeException('Invalid JSON response from Telegram: ' . $raw);
                }

                if (empty($decoded['ok'])) {
                    $desc = (string) ($decoded['description'] ?? 'Unknown Telegram API error');
                    $code = (int) ($decoded['error_code'] ?? 0);
                    throw new RuntimeException(sprintf('Telegram API error (%d): %s', $code, $desc));
                }

                return $decoded;
            }

            $lastErr = $error;
            // Reset broken keep-alive socket before retrying transient network errors
            $this->resetApiHandle();
            $retryable = in_array($errno, [
                CURLE_COULDNT_CONNECT,
                CURLE_OPERATION_TIMEDOUT,
                CURLE_RECV_ERROR,
                CURLE_SEND_ERROR,
                CURLE_SSL_CONNECT_ERROR,
                CURLE_GOT_NOTHING,
            ], true);
            if (!$retryable || $attempt === 2) {
                break;
            }
            usleep(150000);
        }

        throw new RuntimeException('Telegram cURL error: ' . $lastErr);
    }

    /**
     * @return \CurlHandle
     */
    private function getApiHandle()
    {
        if ($this->apiHandle === null) {
            $ch = curl_init();
            if ($ch === false) {
                throw new RuntimeException('Failed to initialize cURL');
            }
            $this->apiHandle = $ch;
        }
        return $this->apiHandle;
    }

    private function resetApiHandle(): void
    {
        if ($this->apiHandle !== null) {
            curl_close($this->apiHandle);
            $this->apiHandle = null;
        }
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getUpdates(int $offset, int $timeout = 10): array
    {
        $res = $this->request('getUpdates', [
            'offset' => $offset,
            'limit' => 100,
            'timeout' => $timeout,
            'allowed_updates' => ['message', 'callback_query'],
        ], $timeout + 5);

        return is_array($res['result'] ?? null) ? $res['result'] : [];
    }

    /**
     * @param array<string, mixed>|null $replyMarkup
     * @return array<string, mixed>
     */
    public function sendMessage(int|string $chatId, string $htmlText, ?array $replyMarkup = null): array
    {
        $payload = [
            'chat_id' => $chatId,
            'text' => $htmlText,
            'parse_mode' => 'HTML',
            'disable_web_page_preview' => true,
        ];
        if ($replyMarkup !== null) {
            $payload['reply_markup'] = $replyMarkup;
        }

        return $this->request('sendMessage', $payload);
    }

    /**
     * @param array<string, mixed>|null $replyMarkup
     * @return array<string, mixed>
     */
    public function editMessageText(
        int|string $chatId,
        int $messageId,
        string $htmlText,
        ?array $replyMarkup = null
    ): array {
        $payload = [
            'chat_id' => $chatId,
            'message_id' => $messageId,
            'text' => $htmlText,
            'parse_mode' => 'HTML',
            'disable_web_page_preview' => true,
        ];
        if ($replyMarkup !== null) {
            $payload['reply_markup'] = $replyMarkup;
        }

        try {
            return $this->request('editMessageText', $payload);
        } catch (RuntimeException $e) {
            // Harmless when user taps an already-selected toggle/filter/language button
            if (str_contains($e->getMessage(), 'message is not modified')) {
                return ['ok' => true, 'result' => []];
            }
            throw $e;
        }
    }

    /**
     * Fires editMessageText + answerCallbackQuery IN PARALLEL over persistent HTTP/2 keep-alive handles,
     * cutting perceived button-tap latency nearly in half.
     *
     * @param array<string, mixed>|null $replyMarkup
     */
    public function editAndAnswer(
        int|string $chatId,
        int $messageId,
        string $htmlText,
        ?array $replyMarkup,
        string $callbackQueryId,
        string $answerText = '',
        bool $showAlert = false
    ): void {
        if (!function_exists('curl_multi_init')) {
            $this->editMessageText($chatId, $messageId, $htmlText, $replyMarkup);
            $this->answerCallbackQuery($callbackQueryId, $answerText, $showAlert);
            return;
        }

        $editPayload = [
            'chat_id' => $chatId,
            'message_id' => $messageId,
            'text' => $htmlText,
            'parse_mode' => 'HTML',
            'disable_web_page_preview' => true,
        ];
        if ($replyMarkup !== null) {
            $editPayload['reply_markup'] = $replyMarkup;
        }
        $ansPayload = ['callback_query_id' => $callbackQueryId];
        if ($answerText !== '') {
            $ansPayload['text'] = $answerText;
            $ansPayload['show_alert'] = $showAlert;
        }

        $editJson = json_encode($editPayload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $ansJson = json_encode($ansPayload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($editJson === false || $ansJson === false) {
            return;
        }

        if ($this->multiHandle === null) {
            $this->multiHandle = curl_multi_init();
            $this->multiEditHandle = curl_init();
            $this->multiAnswerHandle = curl_init();
        }
        $mh = $this->multiHandle;
        $hEdit = $this->multiEditHandle;
        $hAns = $this->multiAnswerHandle;
        if ($mh === false || $hEdit === false || $hAns === false) {
            $this->editMessageText($chatId, $messageId, $htmlText, $replyMarkup);
            $this->answerCallbackQuery($callbackQueryId, $answerText, $showAlert);
            return;
        }

        $baseOpts = [
            CURLOPT_POST => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => ['Content-Type: application/json; charset=utf-8', 'Connection: keep-alive'],
            CURLOPT_CONNECTTIMEOUT => 4,
            CURLOPT_ENCODING => '',
            CURLOPT_TCP_KEEPALIVE => 1,
            CURLOPT_TCP_NODELAY => 1,
            CURLOPT_IPRESOLVE => CURL_IPRESOLVE_V4,
            CURLOPT_FORBID_REUSE => false,
        ];
        if (defined('CURL_HTTP_VERSION_2_0')) {
            $baseOpts[CURLOPT_HTTP_VERSION] = CURL_HTTP_VERSION_2_0;
        }

        curl_setopt_array($hEdit, $baseOpts + [
            CURLOPT_URL => $this->apiBase . 'editMessageText',
            CURLOPT_POSTFIELDS => $editJson,
            CURLOPT_TIMEOUT => 10,
        ]);
        curl_setopt_array($hAns, $baseOpts + [
            CURLOPT_URL => $this->apiBase . 'answerCallbackQuery',
            CURLOPT_POSTFIELDS => $ansJson,
            CURLOPT_TIMEOUT => 6,
        ]);

        curl_multi_add_handle($mh, $hEdit);
        curl_multi_add_handle($mh, $hAns);

        $active = null;
        do {
            $status = curl_multi_exec($mh, $active);
            if ($active) {
                curl_multi_select($mh, 0.25);
            }
        } while ($active && $status === CURLM_OK);

        $editErr = curl_errno($hEdit);
        $editRaw = (string) curl_multi_getcontent($hEdit);
        $ansErr = curl_errno($hAns);

        curl_multi_remove_handle($mh, $hEdit);
        curl_multi_remove_handle($mh, $hAns);

        // If either handle failed on network error, reset it and fall back cleanly once to sequential retry
        if ($editErr !== 0) {
            curl_close($hEdit);
            $this->multiEditHandle = curl_init();
            $this->editMessageText($chatId, $messageId, $htmlText, $replyMarkup);
        } else {
            $decoded = json_decode($editRaw, true);
            if (is_array($decoded) && empty($decoded['ok'])) {
                $desc = (string) ($decoded['description'] ?? '');
                if (!str_contains($desc, 'message is not modified')) {
                    error_log('[DoriBot] editAndAnswer edit warning: ' . $desc);
                }
            }
        }
        if ($ansErr !== 0) {
            curl_close($hAns);
            $this->multiAnswerHandle = curl_init();
            $this->answerCallbackQuery($callbackQueryId, $answerText, $showAlert);
        }
    }

    public function answerCallbackQuery(string $callbackQueryId, string $text = '', bool $showAlert = false): void
    {
        $payload = ['callback_query_id' => $callbackQueryId];
        if ($text !== '') {
            $payload['text'] = $text;
            $payload['show_alert'] = $showAlert;
        }
        try {
            $this->request('answerCallbackQuery', $payload, 6);
        } catch (RuntimeException $e) {
            if (!str_contains($e->getMessage(), 'query is too old') && !str_contains($e->getMessage(), 'QUERY_ID_INVALID')) {
                throw $e;
            }
        }
    }

    /**
     * @param array<int, array{command: string, description: string}> $commands
     */
    public function setMyCommands(array $commands): void
    {
        $this->request('setMyCommands', ['commands' => $commands]);
    }

    public function deleteWebhook(bool $dropPendingUpdates = false): void
    {
        $this->request('deleteWebhook', ['drop_pending_updates' => $dropPendingUpdates]);
    }

    public function setWebhook(string $url, string $secretToken = ''): void
    {
        $payload = [
            'url' => $url,
            'allowed_updates' => ['message', 'callback_query'],
        ];
        if ($secretToken !== '') {
            $payload['secret_token'] = $secretToken;
        }
        $this->request('setWebhook', $payload);
    }

    public function sendChatAction(int|string $chatId, string $action = 'typing'): void
    {
        $this->request('sendChatAction', [
            'chat_id' => $chatId,
            'action' => $action,
        ], 4);
    }

    /**
     * Sends many Telegram text messages concurrently via curl_multi in safe rate-limited chunks,
     * so 100+ reminders due at the same minute deliver in seconds instead of blocking sequentially.
     *
     * @param array<int|string, array{chat_id: int|string, text: string, reply_markup?: array<string, mixed>|null}> $jobs
     * @return array<int|string, array{ok: bool, message_id: int, error_code: int, description: string, retry_after: int}>
     */
    public function sendMessagesParallel(array $jobs, int $chunkSize = 15): array
    {
        $results = [];
        if ($jobs === []) {
            return $results;
        }
        $chunkSize = max(1, min(25, $chunkSize));

        if (!function_exists('curl_multi_init') || count($jobs) === 1) {
            foreach ($jobs as $key => $job) {
                try {
                    $res = $this->sendMessage($job['chat_id'], $job['text'], $job['reply_markup'] ?? null);
                    $results[$key] = [
                        'ok' => true,
                        'message_id' => (int) ($res['result']['message_id'] ?? 0),
                        'error_code' => 0,
                        'description' => '',
                        'retry_after' => 0,
                    ];
                } catch (RuntimeException $e) {
                    $code = preg_match('/\((\d{3})\)/', $e->getMessage(), $m) ? (int) $m[1] : 0;
                    $results[$key] = [
                        'ok' => false,
                        'message_id' => 0,
                        'error_code' => $code,
                        'description' => $e->getMessage(),
                        'retry_after' => 0,
                    ];
                }
            }
            return $results;
        }

        $chunks = array_chunk($jobs, $chunkSize, true);
        foreach ($chunks as $chunkIndex => $chunk) {
            $mh = curl_multi_init();
            $handles = [];
            foreach ($chunk as $key => $job) {
                $payload = [
                    'chat_id' => $job['chat_id'],
                    'text' => $job['text'],
                    'parse_mode' => 'HTML',
                    'disable_web_page_preview' => true,
                ];
                if (!empty($job['reply_markup'])) {
                    $payload['reply_markup'] = $job['reply_markup'];
                }
                $json = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                if ($json === false) {
                    $results[$key] = ['ok' => false, 'message_id' => 0, 'error_code' => 0, 'description' => 'JSON encode error', 'retry_after' => 0];
                    continue;
                }
                $ch = curl_init($this->apiBase . 'sendMessage');
                if ($ch === false) {
                    $results[$key] = ['ok' => false, 'message_id' => 0, 'error_code' => 0, 'description' => 'cURL init failed', 'retry_after' => 0];
                    continue;
                }
                $opts = [
                    CURLOPT_POST => true,
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_HTTPHEADER => ['Content-Type: application/json; charset=utf-8'],
                    CURLOPT_POSTFIELDS => $json,
                    CURLOPT_CONNECTTIMEOUT => 4,
                    CURLOPT_TIMEOUT => 10,
                    CURLOPT_ENCODING => '',
                    CURLOPT_TCP_NODELAY => 1,
                    CURLOPT_IPRESOLVE => CURL_IPRESOLVE_V4,
                ];
                if (defined('CURL_HTTP_VERSION_2_0')) {
                    $opts[CURLOPT_HTTP_VERSION] = CURL_HTTP_VERSION_2_0;
                }
                curl_setopt_array($ch, $opts);
                curl_multi_add_handle($mh, $ch);
                $handles[$key] = $ch;
            }

            $active = null;
            do {
                $status = curl_multi_exec($mh, $active);
                if ($active) {
                    curl_multi_select($mh, 0.25);
                }
            } while ($active && $status === CURLM_OK);

            foreach ($handles as $key => $ch) {
                $errno = curl_errno($ch);
                $err = curl_error($ch);
                $raw = (string) curl_multi_getcontent($ch);
                curl_multi_remove_handle($mh, $ch);
                curl_close($ch);

                if ($errno !== 0) {
                    $results[$key] = ['ok' => false, 'message_id' => 0, 'error_code' => 0, 'description' => 'cURL: ' . $err, 'retry_after' => 0];
                    continue;
                }
                $decoded = json_decode($raw, true);
                if (is_array($decoded) && !empty($decoded['ok'])) {
                    $results[$key] = [
                        'ok' => true,
                        'message_id' => (int) ($decoded['result']['message_id'] ?? 0),
                        'error_code' => 0,
                        'description' => '',
                        'retry_after' => 0,
                    ];
                } else {
                    $code = is_array($decoded) ? (int) ($decoded['error_code'] ?? 0) : 0;
                    $desc = is_array($decoded) ? (string) ($decoded['description'] ?? 'Unknown error') : $raw;
                    $retryAfter = is_array($decoded) ? (int) ($decoded['parameters']['retry_after'] ?? 0) : 0;
                    $results[$key] = [
                        'ok' => false,
                        'message_id' => 0,
                        'error_code' => $code,
                        'description' => sprintf('Telegram API error (%d): %s', $code, $desc),
                        'retry_after' => max(0, $retryAfter),
                    ];
                }
            }
            curl_multi_close($mh);

            // Gentle pace between chunks (~25 msg/sec max) so Telegram never throttles us with 429
            if ($chunkIndex < count($chunks) - 1) {
                usleep(550000);
            }
        }

        return $results;
    }

    /**
     * Deletes up to 100 message IDs at once in a chat (Telegram ignores missing IDs and skips messages > 48h old).
     * Hard 4-second wall-clock budget prevents one user's clear-chat from ever freezing other users.
     *
     * @param array<int, int> $messageIds
     */
    public function deleteMessages(int|string $chatId, array $messageIds): void
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $messageIds), static fn (int $id): bool => $id > 0)));
        if ($ids === []) {
            return;
        }
        $deadline = microtime(true) + 4.0;
        // Delete newest messages first so we stop cleanly when reaching Telegram's 48h boundary
        rsort($ids);
        foreach (array_chunk($ids, 100) as $chunk) {
            if (microtime(true) >= $deadline) {
                return;
            }
            try {
                $this->request('deleteMessages', [
                    'chat_id' => $chatId,
                    'message_ids' => $chunk,
                ], 4);
                continue;
            } catch (RuntimeException) {
                // One old (>48h) or already-deleted ID can fail the whole 100-item batch — retry in smaller chunks
            }
            $consecutiveFails = 0;
            foreach (array_chunk($chunk, 10) as $sub) {
                if (microtime(true) >= $deadline) {
                    return;
                }
                try {
                    $this->request('deleteMessages', [
                        'chat_id' => $chatId,
                        'message_ids' => $sub,
                    ], 3);
                    $consecutiveFails = 0;
                    continue;
                } catch (RuntimeException) {
                }
                foreach ($sub as $singleId) {
                    if (microtime(true) >= $deadline) {
                        return;
                    }
                    try {
                        $this->request('deleteMessage', [
                            'chat_id' => $chatId,
                            'message_id' => $singleId,
                        ], 3);
                        $consecutiveFails = 0;
                    } catch (RuntimeException $e) {
                        $msg = $e->getMessage();
                        if (str_contains($msg, "can't be deleted")) {
                            $consecutiveFails++;
                            if ($consecutiveFails >= 8) {
                                return; // Reached Telegram's 48h deletion limit
                            }
                        }
                    }
                }
            }
        }
    }

    /**
     * Uploads a local MP3/OGG audio file to Telegram using sendAudio (separate multipart handle).
     *
     * @param array<string, mixed>|null $replyMarkup
     * @return array<string, mixed>
     */
    public function sendAudio(
        int|string $chatId,
        string $filePath,
        string $caption = '',
        string $title = 'Dori Vaqti',
        string $performer = 'AI Eslatuvchi',
        ?array $replyMarkup = null
    ): array {
        if (!is_file($filePath) || filesize($filePath) === 0) {
            throw new RuntimeException('Audio file missing or empty: ' . $filePath);
        }

        $ch = curl_init($this->apiBase . 'sendAudio');
        if ($ch === false) {
            throw new RuntimeException('Failed to initialize cURL for sendAudio');
        }

        $post = [
            'chat_id' => (string) $chatId,
            'audio' => new \CURLFile($filePath, 'audio/mpeg', basename($filePath)),
            'title' => $title,
            'performer' => $performer,
        ];
        if ($caption !== '') {
            $post['caption'] = $caption;
            $post['parse_mode'] = 'HTML';
        }
        if ($replyMarkup !== null) {
            $post['reply_markup'] = json_encode($replyMarkup, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }

        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POSTFIELDS => $post,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT => 25,
        ]);

        $raw = curl_exec($ch);
        $errno = curl_errno($ch);
        $error = curl_error($ch);
        curl_close($ch);

        if ($raw === false || $errno !== 0) {
            throw new RuntimeException('Telegram sendAudio cURL error: ' . $error);
        }

        $decoded = json_decode((string) $raw, true);
        if (!is_array($decoded) || empty($decoded['ok'])) {
            $desc = is_array($decoded) ? (string) ($decoded['description'] ?? 'Unknown error') : (string) $raw;
            throw new RuntimeException('Telegram sendAudio error: ' . $desc);
        }

        return $decoded;
    }

    /**
     * Fetches Telegram file metadata and downloads it to a local file path.
     */
    public function downloadFileTo(string $fileId, string $targetPath): string
    {
        $res = $this->request('getFile', ['file_id' => $fileId]);
        $filePath = (string) ($res['result']['file_path'] ?? '');
        if ($filePath === '') {
            throw new RuntimeException('Telegram getFile returned empty file_path');
        }

        $url = 'https://api.telegram.org/file/bot' . $this->token . '/' . ltrim($filePath, '/');
        $ch = curl_init($url);
        if ($ch === false) {
            throw new RuntimeException('Failed to initialize cURL for file download');
        }

        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_TIMEOUT => 45,
        ]);

        $bytes = curl_exec($ch);
        $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $errno = curl_errno($ch);
        $error = curl_error($ch);
        curl_close($ch);

        if ($bytes === false || $errno !== 0 || $httpCode >= 400) {
            throw new RuntimeException('Telegram file download failed: ' . ($error !== '' ? $error : 'HTTP ' . $httpCode));
        }

        $dir = dirname($targetPath);
        if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
            throw new RuntimeException('Failed to create temp directory: ' . $dir);
        }

        if (file_put_contents($targetPath, $bytes) === false) {
            throw new RuntimeException('Failed to write downloaded voice file');
        }

        return $targetPath;
    }
}
