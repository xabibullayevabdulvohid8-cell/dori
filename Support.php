<?php

declare(strict_types=1);

namespace DoriBot;

use DateTimeImmutable;
use DateTimeZone;
use Throwable;

/**
 * Shared formatting, time, and Telegram message helpers.
 */
final class Support
{
    public static function escape(string $text): string
    {
        return htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    /**
     * @return array<int, string>
     */
    public static function weekdayLabels(string $lang = 'uz'): array
    {
        if ($lang === 'ru') {
            return [
                1 => 'Пн',
                2 => 'Вт',
                3 => 'Ср',
                4 => 'Чт',
                5 => 'Пт',
                6 => 'Сб',
                7 => 'Вс',
            ];
        }

        if ($lang === 'en') {
            return [
                1 => 'Mon',
                2 => 'Tue',
                3 => 'Wed',
                4 => 'Thu',
                5 => 'Fri',
                6 => 'Sat',
                7 => 'Sun',
            ];
        }

        return [
            1 => 'Dush',
            2 => 'Sesh',
            3 => 'Chor',
            4 => 'Pay',
            5 => 'Jum',
            6 => 'Shan',
            7 => 'Yak',
        ];
    }

    public static function detectLanguage(string $text, string $fallback = 'uz'): string
    {
        $lower = mb_strtolower(trim($text), 'UTF-8');
        if ($lower === '') {
            return $fallback === 'ru' ? 'ru' : 'uz';
        }

        if (preg_match('/[а-яё]/u', $lower) === 1) {
            return 'ru';
        }

        if (preg_match('/[a-z]/u', $lower) === 1) {
            return 'uz';
        }

        return $fallback === 'ru' ? 'ru' : 'uz';
    }

    /**
     * @param array<int, int|string> $days
     * @return array<int, int>
     */
    public static function normalizeWeekdays(array $days): array
    {
        $clean = [];
        foreach ($days as $day) {
            $num = (int) $day;
            if ($num >= 1 && $num <= 7) {
                $clean[$num] = $num;
            }
        }
        ksort($clean);
        return array_values($clean);
    }

    public static function formatWeekdays(string $csv, string $lang = 'uz'): string
    {
        $parts = array_filter(array_map('trim', explode(',', $csv)), static fn (string $v): bool => $v !== '');
        $days = self::normalizeWeekdays($parts);

        if ($days === []) {
            return match ($lang) {
                'ru' => 'Не выбрано',
                'en' => 'Not selected',
                default => 'Tanlanmagan',
            };
        }
        if ($days === [1, 2, 3, 4, 5, 6, 7]) {
            return match ($lang) {
                'ru' => 'Каждый день',
                'en' => 'Every day',
                default => 'Har kuni',
            };
        }
        if ($days === [1, 2, 3, 4, 5]) {
            return match ($lang) {
                'ru' => 'Будни (Пн–Пт)',
                'en' => 'Weekdays (Mon–Fri)',
                default => 'Ish kunlari (Dush–Jum)',
            };
        }
        if ($days === [6, 7]) {
            return match ($lang) {
                'ru' => 'Выходные (Сб–Вс)',
                'en' => 'Weekends (Sat–Sun)',
                default => 'Dam olish kunlari (Shan–Yak)',
            };
        }

        $labels = self::weekdayLabels($lang);
        $names = array_map(static fn (int $d): string => $labels[$d], $days);
        return implode(', ', $names);
    }

    public static function nowUtc(): string
    {
        return gmdate('Y-m-d H:i:s');
    }

    public static function safeTimezone(string $tz): DateTimeZone
    {
        try {
            return new DateTimeZone($tz !== '' ? $tz : 'Asia/Tashkent');
        } catch (Throwable) {
            return new DateTimeZone('Asia/Tashkent');
        }
    }

    public static function userLocalNow(string $timezone): DateTimeImmutable
    {
        return new DateTimeImmutable('now', self::safeTimezone($timezone));
    }

    /**
     * @param array<int, array{title: string, dose_text?: string|null}> $items
     */
    public static function buildReminderMessage(
        string $patientName,
        array $items,
        int $attemptNo = 1,
        bool $isTest = false,
        string $lang = 'uz'
    ): string {
        if ($lang === 'en') {
            $name = self::escape($patientName !== '' ? $patientName : 'friend');
            $header = $isTest
                ? '🔔 <b>Test reminder!</b>'
                : ($attemptNo > 1
                    ? sprintf('⏰ <b>Reminder retry (attempt %d)!</b>', $attemptNo)
                    : '💊 <b>Time to take your medicine!</b>');

            $lines = [
                $header,
                '',
                sprintf('Hello, <b>%s</b>!', $name),
                'Please take your medicine:',
            ];

            foreach ($items as $item) {
                $title = self::escape((string) $item['title']);
                $dose = trim((string) ($item['dose_text'] ?? ''));
                $lines[] = $dose !== ''
                    ? sprintf('• <b>%s</b> — %s', $title, self::escape($dose))
                    : sprintf('• <b>%s</b>', $title);
            }

            $lines[] = '';
            $lines[] = 'After taking it, tap the button below or reply by voice:';

            return implode("\n", $lines);
        }

        if ($lang === 'ru') {
            $name = self::escape($patientName !== '' ? $patientName : 'пользователь');
            $header = $isTest
                ? '🔔 <b>Тестовое напоминание!</b>'
                : ($attemptNo > 1
                    ? sprintf('⏰ <b>Повторное напоминание (попытка %d)!</b>', $attemptNo)
                    : '💊 <b>Время принять лекарство!</b>');

            $lines = [
                $header,
                '',
                sprintf('Здравствуйте, <b>%s</b>!', $name),
                'Пожалуйста, примите лекарство:',
            ];

            foreach ($items as $item) {
                $title = self::escape((string) $item['title']);
                $dose = trim((string) ($item['dose_text'] ?? ''));
                $lines[] = $dose !== ''
                    ? sprintf('• <b>%s</b> — %s', $title, self::escape($dose))
                    : sprintf('• <b>%s</b>', $title);
            }

            $lines[] = '';
            $lines[] = 'После приёма нажмите кнопку ниже или ответьте голосом:';

            return implode("\n", $lines);
        }

        $name = self::escape($patientName !== '' ? $patientName : 'foydalanuvchi');
        $header = $isTest
            ? "🔔 <b>Test eslatma!</b>"
            : ($attemptNo > 1
                ? sprintf("⏰ <b>Qayta eslatma (%d-urinish)!</b>", $attemptNo)
                : "💊 <b>Dori vaqti!</b>");

        $lines = [
            $header,
            '',
            sprintf('Assalomu alaykum, <b>%s</b>!', $name),
            'Siz shu dorini ichib oling:',
        ];

        foreach ($items as $item) {
            $title = self::escape((string) $item['title']);
            $dose = trim((string) ($item['dose_text'] ?? ''));
            if ($dose !== '') {
                $lines[] = sprintf('• <b>%s</b> — %s', $title, self::escape($dose));
            } else {
                $lines[] = sprintf('• <b>%s</b>', $title);
            }
        }

        $lines[] = '';
        $lines[] = 'Ichganingizdan so‘ng pastdagi tugmani bosing (yoki ovozli xabar yuboring):';

        return implode("\n", $lines);
    }

    /**
     * @return array<string, mixed>
     */
    public static function reminderKeyboard(int|string $logRef, string $lang = 'uz'): array
    {
        if ($lang === 'en') {
            return [
                'inline_keyboard' => [
                    [
                        ['text' => '✅ Taken', 'callback_data' => "ack:{$logRef}:taken"],
                    ],
                    [
                        ['text' => '⏰ In 10 min', 'callback_data' => "ack:{$logRef}:snooze"],
                        ['text' => '❌ Skip', 'callback_data' => "ack:{$logRef}:skip"],
                    ],
                ],
            ];
        }

        if ($lang === 'ru') {
            return [
                'inline_keyboard' => [
                    [
                        ['text' => '✅ Выпил(а)', 'callback_data' => "ack:{$logRef}:taken"],
                    ],
                    [
                        ['text' => '⏰ Через 10 мин', 'callback_data' => "ack:{$logRef}:snooze"],
                        ['text' => '❌ Не буду', 'callback_data' => "ack:{$logRef}:skip"],
                    ],
                ],
            ];
        }

        return [
            'inline_keyboard' => [
                [
                    ['text' => '✅ Ichdim', 'callback_data' => "ack:{$logRef}:taken"],
                ],
                [
                    ['text' => '⏰ 10 daq. keyin', 'callback_data' => "ack:{$logRef}:snooze"],
                    ['text' => '❌ Ichmayman', 'callback_data' => "ack:{$logRef}:skip"],
                ],
            ],
        ];
    }

    /**
     * Parses time tokens like "09:00", "9:5", "08:30, 20:30" into normalized "HH:MM" list.
     *
     * @return array<int, string>
     */
    public static function parseTimesInput(string $raw): array
    {
        $tokens = preg_split('/[\s,;]+/', trim($raw)) ?: [];
        $times = [];
        foreach ($tokens as $token) {
            if (preg_match('/^(\d{1,2})[:.](\d{1,2})$/', $token, $m)) {
                $hour = (int) $m[1];
                $min = (int) $m[2];
                if ($hour >= 0 && $hour <= 23 && $min >= 0 && $min <= 59) {
                    $formatted = sprintf('%02d:%02d', $hour, $min);
                    $times[$formatted] = $formatted;
                }
            }
        }
        $list = array_values($times);
        sort($list);
        return $list;
    }

    /**
     * Computes remaining days and low-stock status (<= 5 days left or 0).
     *
     * @param array<int, int> $weekdays
     * @param array<int, string> $times
     * @return array{days_left: ?int, is_low_stock: bool}
     */
    public static function stockEstimate(?int $stockCount, array $weekdays, array $times): array
    {
        if ($stockCount === null) {
            return ['days_left' => null, 'is_low_stock' => false];
        }
        if ($stockCount <= 0) {
            return ['days_left' => 0, 'is_low_stock' => true];
        }
        $perWeek = max(1, count($weekdays)) * max(1, count($times));
        $dailyAvg = $perWeek / 7.0;
        $daysLeft = (int) floor($stockCount / $dailyAvg);
        return [
            'days_left' => $daysLeft,
            'is_low_stock' => $daysLeft <= 5,
        ];
    }

    /**
     * Decrements stock_count for each medication referenced in a reminder snapshot when marked taken.
     *
     * @param array<int, array<string, mixed>> $snapshotItems
     * @return array<int, array{title: string, stock_count: int, days_left: ?int}>
     */
    public static function decrementStockFromSnapshot(\PDO $pdo, int $userId, array $snapshotItems): array
    {
        $lowAlerts = [];
        $now = self::nowUtc();
        $findById = $pdo->prepare('SELECT id, title, stock_count, weekdays_csv FROM medications WHERE id = :id AND user_id = :uid AND stock_count IS NOT NULL');
        $findByTitle = $pdo->prepare('SELECT id, title, stock_count, weekdays_csv FROM medications WHERE user_id = :uid AND title = :title AND stock_count IS NOT NULL ORDER BY id DESC LIMIT 1');
        $updStmt = $pdo->prepare('UPDATE medications SET stock_count = :sc, updated_at = :now WHERE id = :id');
        $tStmt = $pdo->prepare('SELECT time_local FROM medication_times WHERE medication_id = :mid');

        foreach ($snapshotItems as $item) {
            $med = false;
            if (!empty($item['med_id'])) {
                $findById->execute([':id' => (int) $item['med_id'], ':uid' => $userId]);
                $med = $findById->fetch();
            }
            if (!$med && !empty($item['title'])) {
                $findByTitle->execute([':uid' => $userId, ':title' => (string) $item['title']]);
                $med = $findByTitle->fetch();
            }
            if (!$med) {
                continue;
            }

            $newStock = max(0, ((int) $med['stock_count']) - 1);
            $updStmt->execute([':sc' => $newStock, ':now' => $now, ':id' => (int) $med['id']]);

            $tStmt->execute([':mid' => (int) $med['id']]);
            $times = array_column($tStmt->fetchAll(), 'time_local');
            $days = self::normalizeWeekdays(explode(',', (string) $med['weekdays_csv']));
            $est = self::stockEstimate($newStock, $days, $times);

            if ($est['is_low_stock']) {
                $lowAlerts[] = [
                    'title' => (string) $med['title'],
                    'stock_count' => $newStock,
                    'days_left' => $est['days_left'],
                ];
            }
        }

        return $lowAlerts;
    }
}
