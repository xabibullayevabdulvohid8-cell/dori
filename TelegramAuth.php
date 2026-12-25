<?php

declare(strict_types=1);

namespace DoriBot;

/**
 * Cryptographic verifier for Telegram Mini App (WebApp) initData.
 * Guarantees each user can strictly access ONLY their own records (zero user mixing).
 */
final class TelegramAuth
{
    /**
     * Validates Telegram WebApp initData using HMAC-SHA256 per official Telegram docs:
     * secret_key = HMAC_SHA256("WebAppData", bot_token)
     * check_hash = HMAC_SHA256(data_check_string, secret_key)
     *
     * @return array{chat_id: int, username: ?string, first_name: ?string, last_name: ?string, auth_date: int}|null
     */
    public static function verifyInitData(string $initData, string $botToken, int $maxAgeSec = 86400): ?array
    {
        $raw = trim($initData);
        $token = trim($botToken);
        if ($raw === '' || $token === '') {
            return null;
        }

        parse_str($raw, $params);
        if (!is_array($params) || empty($params['hash']) || !is_string($params['hash'])) {
            return null;
        }

        $receivedHash = $params['hash'];
        unset($params['hash']);
        ksort($params);

        $checkLines = [];
        foreach ($params as $key => $val) {
            if (is_array($val)) {
                continue;
            }
            $checkLines[] = $key . '=' . $val;
        }
        $dataCheckString = implode("\n", $checkLines);

        $secretKey = hash_hmac('sha256', $token, 'WebAppData', true);
        $computedHash = hash_hmac('sha256', $dataCheckString, $secretKey);

        if (!hash_equals($computedHash, $receivedHash)) {
            return null;
        }

        $authDate = (int) ($params['auth_date'] ?? 0);
        if ($authDate <= 0 || ($maxAgeSec > 0 && abs(time() - $authDate) > $maxAgeSec)) {
            return null;
        }

        $userJson = isset($params['user']) && is_string($params['user']) ? $params['user'] : '';
        $user = json_decode($userJson, true);
        if (!is_array($user) || empty($user['id'])) {
            return null;
        }

        $chatId = (int) $user['id'];
        if ($chatId <= 0) {
            return null;
        }

        return [
            'chat_id' => $chatId,
            'username' => isset($user['username']) && $user['username'] !== '' ? (string) $user['username'] : null,
            'first_name' => isset($user['first_name']) && $user['first_name'] !== '' ? (string) $user['first_name'] : null,
            'last_name' => isset($user['last_name']) && $user['last_name'] !== '' ? (string) $user['last_name'] : null,
            'auth_date' => $authDate,
        ];
    }

    /**
     * Checks whether a given HH:MM falls inside quiet hours (supports overnight ranges like 23:00 -> 07:00).
     */
    public static function isInQuietHours(string $nowHm, ?string $quietStart, ?string $quietEnd): bool
    {
        if (empty($quietStart) || empty($quietEnd)) {
            return false;
        }
        if (!preg_match('/^\d{2}:\d{2}$/', $quietStart) || !preg_match('/^\d{2}:\d{2}$/', $quietEnd)) {
            return false;
        }
        if ($quietStart === $quietEnd) {
            return false;
        }
        if ($quietStart < $quietEnd) {
            return $nowHm >= $quietStart && $nowHm < $quietEnd;
        }
        // Overnight window (e.g. 23:00 - 07:00)
        return $nowHm >= $quietStart || $nowHm < $quietEnd;
    }
}
