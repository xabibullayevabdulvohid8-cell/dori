<?php

declare(strict_types=1);

namespace DoriBot;

use PDO;
use Throwable;

/**
 * Checks due medications per user timezone and dispatches personalized Telegram reminders.
 */
final class ReminderScheduler
{
    private VoiceCallService $voiceService;

    public function __construct(
        private readonly PDO $pdo,
        private readonly TelegramClient $telegram,
        ?VoiceCallService $voiceService = null
    ) {
        $this->voiceService = $voiceService ?? new VoiceCallService($pdo);
    }

    /**
     * @return array{sent: int, retried: int, missed: int}
     */
    private int $lastCourseCheck = 0;

    public function runOnce(): array
    {
        if ((time() - $this->lastCourseCheck) >= 60) {
            $this->expireFinishedCourses();
            $this->lastCourseCheck = time();
        }
        $sent = $this->dispatchDueReminders();
        $retryStats = $this->dispatchRetries();

        return [
            'sent' => $sent,
            'retried' => $retryStats['retried'],
            'missed' => $retryStats['missed'],
        ];
    }

    /**
     * Automatically pauses active medications whose course end_date has passed and notifies the user once.
     */
    private function expireFinishedCourses(): void
    {
        $stmt = $this->pdo->query(
            "SELECT m.id, m.title, m.end_date, u.telegram_chat_id, u.patient_name, u.timezone, u.lang
             FROM medications m
             INNER JOIN users u ON u.id = m.user_id
             WHERE m.is_active = 1 AND m.end_date IS NOT NULL AND m.end_date <> ''"
        );
        $rows = $stmt ? $stmt->fetchAll() : [];
        if ($rows === []) {
            return;
        }

        $upd = $this->pdo->prepare('UPDATE medications SET is_active = 0, updated_at = :now WHERE id = :id');
        $nowUtc = Support::nowUtc();
        foreach ($rows as $row) {
            $todayLocal = Support::userLocalNow((string) $row['timezone'])->format('Y-m-d');
            if ((string) $row['end_date'] >= $todayLocal) {
                continue;
            }
            $upd->execute([':now' => $nowUtc, ':id' => (int) $row['id']]);
            $lang = (string) ($row['lang'] ?? 'uz');
            $title = Support::escape((string) $row['title']);
            $msg = match ($lang) {
                'ru' => "🎉 <b>Курс завершён!</b>\n\nПриём <b>{$title}</b> закончился ({$row['end_date']}) и был автоматически поставлен на паузу.",
                'en' => "🎉 <b>Course completed!</b>\n\n<b>{$title}</b> finished on {$row['end_date']} and has been automatically paused.",
                default => "🎉 <b>Kurs yakunlandi!</b>\n\n<b>{$title}</b> dorisining kursi ({$row['end_date']}) tugadi va avtomatik to‘xtatildi. Sog‘ bo‘ling!",
            };
            try {
                $this->telegram->sendMessage((int) $row['telegram_chat_id'], $msg);
            } catch (Throwable $e) {
                error_log('[DoriBot] Course finish notice error: ' . $e->getMessage());
            }
        }
    }

    private function dispatchDueReminders(): int
    {
        // First find distinct active timezones and filter directly by current HH:MM in SQL
        $tzRows = $this->pdo->query(
            "SELECT DISTINCT timezone FROM users
             WHERE is_active = 1 AND patient_name IS NOT NULL AND patient_name <> ''"
        );
        $timezones = $tzRows ? array_column($tzRows->fetchAll(), 'timezone') : [];
        if ($timezones === []) {
            return 0;
        }

        $nowTimes = [];
        foreach ($timezones as $tz) {
            $localNow = Support::userLocalNow((string) $tz);
            $hm = $localNow->format('H:i');
            $prevHm = $localNow->modify('-1 minute')->format('H:i');
            $nowTimes[$hm] = $hm;
            $nowTimes[$prevHm] = $prevHm; // 2-minute catch-up window across brief restarts
        }
        $placeholders = implode(',', array_fill(0, count($nowTimes), '?'));
        $stmt = $this->pdo->prepare(
            "SELECT u.id AS user_id, u.telegram_chat_id, u.patient_name, u.lang, u.voice_gender, u.timezone,
                    m.id AS med_id, m.title, m.dose_text, m.weekdays_csv, mt.time_local
             FROM users u
             INNER JOIN medications m ON m.user_id = u.id
             INNER JOIN medication_times mt ON mt.medication_id = m.id
             WHERE u.is_active = 1
               AND u.patient_name IS NOT NULL
               AND u.patient_name <> ''
               AND m.is_active = 1
               AND mt.time_local IN ({$placeholders})
             ORDER BY u.id ASC, m.id ASC"
        );
        $stmt->execute(array_values($nowTimes));

        $rows = $stmt->fetchAll();
        if ($rows === []) {
            return 0;
        }

        // Group due items per user for their current (or 1-min catch-up) local HH:MM
        $dueByUser = [];
        foreach ($rows as $row) {
            $tz = (string) $row['timezone'];
            $localNow = Support::userLocalNow($tz);
            $localPrev = $localNow->modify('-1 minute');
            $rowTime = (string) $row['time_local'];
            $matchedSlot = null;
            if ($rowTime === $localNow->format('H:i')) {
                $matchedSlot = $localNow;
            } elseif ($rowTime === $localPrev->format('H:i')) {
                $matchedSlot = $localPrev;
            }
            if ($matchedSlot === null) {
                continue;
            }

            $slotWeekday = (int) $matchedSlot->format('N');
            $slotHm = $matchedSlot->format('H:i');
            $slotDate = $matchedSlot->format('Y-m-d');

            $days = Support::normalizeWeekdays(explode(',', (string) $row['weekdays_csv']));
            if (!in_array($slotWeekday, $days, true)) {
                continue;
            }

            $userId = (int) $row['user_id'];
            $bundleKey = $userId . '|' . $slotDate . '|' . $slotHm;
            if (!isset($dueByUser[$bundleKey])) {
                $dueByUser[$bundleKey] = [
                    'user_id' => $userId,
                    'chat_id' => (int) $row['telegram_chat_id'],
                    'patient_name' => (string) $row['patient_name'],
                    'lang' => (string) ($row['lang'] ?? 'uz'),
                    'voice_gender' => (string) ($row['voice_gender'] ?? 'auto'),
                    'date' => $slotDate,
                    'time' => $slotHm,
                    'items' => [],
                ];
            }
            $dueByUser[$bundleKey]['items'][] = [
                'med_id' => (int) $row['med_id'],
                'title' => (string) $row['title'],
                'dose_text' => $row['dose_text'],
            ];
        }

        if ($dueByUser === []) {
            return 0;
        }

        $retry1Min = Env::getInt('REMINDER_RETRY_1_MIN', 5);
        $maxAttempts = Env::getInt('REMINDER_MAX_ATTEMPTS', 3);
        $nowUtc = Support::nowUtc();
        $nextRetryUtc = $maxAttempts > 1 ? gmdate('Y-m-d H:i:s', time() + ($retry1Min * 60)) : null;

        $checkStmt = $this->pdo->prepare(
            'SELECT id FROM reminder_logs WHERE user_id = :uid AND scheduled_date = :d AND scheduled_time = :t'
        );
        $insStmt = $this->pdo->prepare(
            'INSERT INTO reminder_logs (
                user_id, scheduled_date, scheduled_time, scheduled_at_utc,
                medications_snapshot, status, attempt_no, snooze_count,
                next_retry_at_utc, created_at_utc, updated_at_utc
             ) VALUES (
                :uid, :d, :t, :sched_utc,
                :snapshot, :status, 1, 0,
                :next_retry, :created, :updated
             )'
        );
        $updMsgStmt = $this->pdo->prepare(
            'UPDATE reminder_logs SET telegram_message_id = :mid WHERE id = :id'
        );

        $sentCount = 0;
        foreach ($dueByUser as $bundle) {
            $checkStmt->execute([
                ':uid' => $bundle['user_id'],
                ':d' => $bundle['date'],
                ':t' => $bundle['time'],
            ]);
            if ($checkStmt->fetchColumn()) {
                continue;
            }

            $snapshot = json_encode($bundle['items'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '[]';

            try {
                $insStmt->execute([
                    ':uid' => $bundle['user_id'],
                    ':d' => $bundle['date'],
                    ':t' => $bundle['time'],
                    ':sched_utc' => $nowUtc,
                    ':snapshot' => $snapshot,
                    ':status' => 'sent',
                    ':next_retry' => $nextRetryUtc,
                    ':created' => $nowUtc,
                    ':updated' => $nowUtc,
                ]);
            } catch (Throwable) {
                // Unique slot already claimed by another worker
                continue;
            }

            $logId = (int) $this->pdo->lastInsertId();
            $lang = (string) ($bundle['lang'] ?? 'uz');
            $text = Support::buildReminderMessage($bundle['patient_name'], $bundle['items'], 1, false, $lang);

            try {
                $res = $this->telegram->sendMessage(
                    $bundle['chat_id'],
                    $text,
                    Support::reminderKeyboard($logId, $lang)
                );
                $msgId = (int) ($res['result']['message_id'] ?? 0);
                if ($msgId > 0) {
                    $updMsgStmt->execute([':mid' => $msgId, ':id' => $logId]);
                }
                $this->trySendVoiceReminder($bundle['chat_id'], $bundle['patient_name'], $bundle['items'], $lang, (string) ($bundle['voice_gender'] ?? 'auto'));
                $sentCount++;
            } catch (Throwable $e) {
                $errMsg = $e->getMessage();
                error_log('[DoriBot] Failed to send reminder #' . $logId . ': ' . $errMsg);
                if (str_contains($errMsg, '(403)') || stripos($errMsg, 'bot was blocked') !== false || stripos($errMsg, 'user is deactivated') !== false) {
                    // User blocked/deactivated the bot — stop retrying and don't falsely alert caregiver
                    $this->pdo->prepare('UPDATE reminder_logs SET status = :st, next_retry_at_utc = NULL, updated_at_utc = :now WHERE id = :id')
                        ->execute([':st' => 'missed', ':now' => Support::nowUtc(), ':id' => $logId]);
                    $this->pdo->prepare('UPDATE users SET is_active = 0, updated_at = :now WHERE id = :uid')
                        ->execute([':now' => Support::nowUtc(), ':uid' => $bundle['user_id']]);
                } else {
                    // Transient network/API failure — retry quickly in 1 minute
                    $this->pdo->prepare('UPDATE reminder_logs SET attempt_no = 0, next_retry_at_utc = :nr, updated_at_utc = :now WHERE id = :id')
                        ->execute([':nr' => gmdate('Y-m-d H:i:s', time() + 60), ':now' => Support::nowUtc(), ':id' => $logId]);
                }
            }
        }

        return $sentCount;
    }

    /**
     * Best-effort neural AI voice message accompanying a reminder (never blocks or fails text delivery).
     *
     * @param array<int, array{title: string, dose_text?: string|null}> $items
     */
    private function trySendVoiceReminder(int $chatId, string $patientName, array $items, string $lang, string $preferredGender): void
    {
        try {
            $resolvedLang = in_array($lang, ['uz', 'ru', 'en'], true) ? $lang : 'uz';
            $gender = in_array($preferredGender, ['male', 'female'], true)
                ? $preferredGender
                : $this->voiceService->detectGenderFromName($patientName);
            $script = $this->voiceService->buildCallScript($patientName, $items, $resolvedLang);
            $audio = $this->voiceService->synthesizeNeuralAudio($script, $resolvedLang, $gender);
            if ($audio !== null && is_file($audio['path'])) {
                $title = $resolvedLang === 'ru' ? 'Напоминание о лекарстве' : ($resolvedLang === 'en' ? 'Medicine reminder' : 'Dori eslatmasi');
                $this->telegram->sendAudio($chatId, $audio['path'], '', $title, 'Dori Vaqti AI');
            }
        } catch (Throwable $e) {
            error_log('[DoriBot] Voice reminder skipped: ' . $e->getMessage());
        }
    }

    /**
     * @return array{retried: int, missed: int}
     */
    private function dispatchRetries(): array
    {
        $nowUtc = Support::nowUtc();
        $stmt = $this->pdo->prepare(
            "SELECT rl.*, u.telegram_chat_id, u.patient_name, u.lang, u.timezone, u.quiet_start, u.quiet_end, u.caregiver_chat_id
             FROM reminder_logs rl
             INNER JOIN users u ON u.id = rl.user_id
             WHERE rl.status IN ('sent', 'snoozed')
               AND rl.next_retry_at_utc IS NOT NULL
               AND rl.next_retry_at_utc <= :now_utc
               AND u.is_active = 1"
        );
        $stmt->execute([':now_utc' => $nowUtc]);
        $dueLogs = $stmt->fetchAll();

        $retry2Min = Env::getInt('REMINDER_RETRY_2_MIN', 10);
        $maxAttempts = Env::getInt('REMINDER_MAX_ATTEMPTS', 3);

        $updStmt = $this->pdo->prepare(
            'UPDATE reminder_logs
             SET status = :status, attempt_no = :attempt, next_retry_at_utc = :next_retry,
                 telegram_message_id = COALESCE(:mid, telegram_message_id), updated_at_utc = :now
             WHERE id = :id'
        );

        $retried = 0;
        $missed = 0;

        foreach ($dueLogs as $log) {
            $logId = (int) $log['id'];
            $chatId = (int) $log['telegram_chat_id'];
            $patientName = (string) ($log['patient_name'] ?? 'foydalanuvchi');
            $lang = (string) ($log['lang'] ?? 'uz');
            $items = json_decode((string) $log['medications_snapshot'], true);
            $items = is_array($items) ? $items : [];

            $wasSnoozed = $log['status'] === 'snoozed';
            $nextAttempt = $wasSnoozed ? (int) $log['attempt_no'] : ((int) $log['attempt_no'] + 1);

            // Respect user quiet hours for retry nudges (do not wake them up at night)
            $userHm = Support::userLocalNow((string) ($log['timezone'] ?? 'Asia/Tashkent'))->format('H:i');
            if (!$wasSnoozed && TelegramAuth::isInQuietHours($userHm, $log['quiet_start'] ?? null, $log['quiet_end'] ?? null)) {
                $deferUtc = gmdate('Y-m-d H:i:s', time() + (30 * 60));
                $updStmt->execute([
                    ':status' => 'sent',
                    ':attempt' => (int) $log['attempt_no'],
                    ':next_retry' => $deferUtc,
                    ':mid' => null,
                    ':now' => $nowUtc,
                    ':id' => $logId,
                ]);
                continue;
            }

            if (!$wasSnoozed && $nextAttempt > $maxAttempts) {
                $medTitles = implode(', ', array_map(static fn (array $m): string => Support::escape((string) ($m['title'] ?? '')), $items));
                $missedMsg = match ($lang) {
                    'ru' => sprintf(
                        "⚠️ <b>%s</b>, не получен ответ на напоминание в <b>%s</b> (%s).",
                        Support::escape($patientName),
                        Support::escape((string) $log['scheduled_time']),
                        $medTitles
                    ),
                    'en' => sprintf(
                        "⚠️ <b>%s</b>, no response received for your <b>%s</b> reminder (%s).",
                        Support::escape($patientName),
                        Support::escape((string) $log['scheduled_time']),
                        $medTitles
                    ),
                    default => sprintf(
                        "⚠️ <b>%s</b>, soat <b>%s</b> dagi dori eslatmasiga (%s) javob berilmadi.",
                        Support::escape($patientName),
                        Support::escape((string) $log['scheduled_time']),
                        $medTitles
                    ),
                };
                try {
                    $this->telegram->sendMessage($chatId, $missedMsg);
                } catch (Throwable $e) {
                    $errMsg = $e->getMessage();
                    error_log('[DoriBot] Failed missed notice #' . $logId . ': ' . $errMsg);
                    if (str_contains($errMsg, '(403)') || stripos($errMsg, 'bot was blocked') !== false) {
                        $this->pdo->prepare('UPDATE users SET is_active = 0, updated_at = :now WHERE id = :uid')
                            ->execute([':now' => Support::nowUtc(), ':uid' => (int) $log['user_id']]);
                        $updStmt->execute([
                            ':status' => 'missed',
                            ':attempt' => $log['attempt_no'],
                            ':next_retry' => null,
                            ':mid' => null,
                            ':now' => $nowUtc,
                            ':id' => $logId,
                        ]);
                        $missed++;
                        continue;
                    }
                }

                // Notify optional caregiver / family member if configured
                $caregiverId = !empty($log['caregiver_chat_id']) ? (int) $log['caregiver_chat_id'] : 0;
                if ($caregiverId > 0 && $caregiverId !== $chatId) {
                    $cgMsg = match ($lang) {
                        'ru' => sprintf(
                            "👨‍👩‍👧 <b>Предупреждение о близком!</b>\n\n<b>%s</b> не ответил(а) 3 раза на напоминание в <b>%s</b> (%s). Пожалуйста, свяжитесь и проверьте.",
                            Support::escape($patientName),
                            Support::escape((string) $log['scheduled_time']),
                            $medTitles
                        ),
                        'en' => sprintf(
                            "👨‍👩‍👧 <b>Family Alert!</b>\n\n<b>%s</b> did not respond 3 times to the <b>%s</b> reminder (%s). Please check in on them.",
                            Support::escape($patientName),
                            Support::escape((string) $log['scheduled_time']),
                            $medTitles
                        ),
                        default => sprintf(
                            "👨‍👩‍👧 <b>Yaqiningiz haqida ogohlantirish!</b>\n\n<b>%s</b> soat <b>%s</b> dagi dori eslatmasiga (%s) 3 marta javob bermadi. Iltimos, bog‘lanib tekshirib ko‘ring.",
                            Support::escape($patientName),
                            Support::escape((string) $log['scheduled_time']),
                            $medTitles
                        ),
                    };
                    try {
                        $this->telegram->sendMessage($caregiverId, $cgMsg);
                    } catch (Throwable $e) {
                        error_log('[DoriBot] Caregiver notify error: ' . $e->getMessage());
                    }
                }

                $updStmt->execute([
                    ':status' => 'missed',
                    ':attempt' => $log['attempt_no'],
                    ':next_retry' => null,
                    ':mid' => null,
                    ':now' => $nowUtc,
                    ':id' => $logId,
                ]);
                $missed++;
                continue;
            }

            $text = Support::buildReminderMessage($patientName, $items, $wasSnoozed ? 2 : $nextAttempt, false, $lang);
            $newMsgId = null;

            try {
                $res = $this->telegram->sendMessage(
                    $chatId,
                    $text,
                    Support::reminderKeyboard($logId, $lang)
                );
                $sentId = (int) ($res['result']['message_id'] ?? 0);
                if ($sentId > 0) {
                    $newMsgId = $sentId;
                }
                $retried++;
            } catch (Throwable $e) {
                error_log('[DoriBot] Failed retry #' . $logId . ': ' . $e->getMessage());
            }

            $nextRetryUtc = gmdate('Y-m-d H:i:s', time() + ($retry2Min * 60));
            $updStmt->execute([
                ':status' => 'sent',
                ':attempt' => $nextAttempt,
                ':next_retry' => $nextRetryUtc,
                ':mid' => $newMsgId,
                ':now' => $nowUtc,
                ':id' => $logId,
            ]);
        }

        return ['retried' => $retried, 'missed' => $missed];
    }
}
