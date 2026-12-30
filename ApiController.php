<?php

declare(strict_types=1);

namespace DoriBot;

use PDO;
use Throwable;

/**
 * Shared JSON REST API for the React.js Admin Panel and Flutter Mobile App.
 */
final class ApiController
{
    public function __construct(
        private readonly PDO $pdo,
        private readonly TelegramClient $telegram,
        private readonly string $defaultTimezone = 'Asia/Tashkent'
    ) {
    }

    public function handle(): void
    {
        $this->sendCorsHeaders();

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'OPTIONS') {
            http_response_code(204);
            return;
        }

        $route = trim((string) ($_GET['route'] ?? ''), '/');
        if ($route === '') {
            $uriPath = parse_url((string) ($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH) ?: '';
            $route = trim(preg_replace('#^.*/api\.php/?#', '', $uriPath) ?? '', '/');
        }

        $method = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
        $input = $this->readJsonBody();

        try {
            if (str_starts_with($route, 'admin/') && $route !== 'admin/login' && $route !== 'admin/session') {
                $this->enforceAdminAuthIfConfigured();
            }

            $result = match (true) {
                $route === 'admin/login' && $method === 'POST' => $this->adminLogin($input),
                $route === 'admin/session' && $method === 'GET' => ['ok' => true, 'is_admin' => $this->isValidAdminRequest()],
                $route === 'health' && ($method === 'GET' || $method === 'HEAD') => [
                    'status' => 'ok',
                    'bot' => '@dori_time_bot',
                    'timezone' => $this->defaultTimezone,
                    'server_time' => Support::userLocalNow($this->defaultTimezone)->format('Y-m-d H:i:s'),
                ],

                // Admin endpoints
                $route === 'admin/overview' && $method === 'GET' => $this->adminOverview(),
                $route === 'admin/users' && $method === 'GET' => ['users' => $this->adminUsers()],
                $route === 'admin/users/toggle' && $method === 'POST' => $this->toggleUser($input),
                $route === 'admin/users/delete' && $method === 'POST' => $this->deleteUser($input),
                $route === 'admin/users/delete-inactive' && $method === 'POST' => $this->deleteInactiveUsers(),
                $route === 'admin/users/update' && $method === 'POST' => $this->updateUserProfile($input),
                $route === 'admin/medications' && $method === 'GET' => ['medications' => $this->adminMedications()],
                $route === 'admin/medications' && $method === 'POST' => $this->createMedication($input),
                $route === 'admin/medications/toggle' && $method === 'POST' => $this->toggleMedication($input),
                $route === 'admin/medications/stock' && $method === 'POST' => $this->updateMedicationStock($input),
                $route === 'admin/medications/delete' && $method === 'POST' => $this->deleteMedication($input),
                $route === 'admin/logs' && $method === 'GET' => ['logs' => $this->adminLogs((string) ($_GET['status'] ?? ''))],
                $route === 'admin/scheduler/run' && $method === 'POST' => $this->runSchedulerNow(),

                // Mobile / Patient endpoints (strictly isolated via Authorization: Bearer <auth_token>)
                $route === 'patient/dashboard' && $method === 'GET' => $this->patientDashboard($this->resolveOptionalPatientId()),
                $route === 'patient/register' && $method === 'POST' => $this->registerPatient($input),
                $route === 'patient/language' && $method === 'POST' => $this->updateUserLanguage($input),
                $route === 'patient/profile' && $method === 'POST' => $this->updateUserProfile($input),
                $route === 'patient/medications' && $method === 'POST' => $this->createMedication($input, true),
                $route === 'patient/medications/toggle' && $method === 'POST' => $this->toggleMedication($input, true),
                $route === 'patient/medications/stock' && $method === 'POST' => $this->updateMedicationStock($input, true),
                $route === 'patient/medications/delete' && $method === 'POST' => $this->deleteMedication($input, true),
                $route === 'patient/ack' && $method === 'POST' => $this->ackReminder($input, true),
                $route === 'patient/test-reminder' && $method === 'POST' => $this->sendTestReminder($input, true),
                $route === 'patient/ai-call' && $method === 'POST' => $this->triggerAiCall($input),
                $route === 'patient/voice-parse' && $method === 'POST' => $this->parseVoiceRecipe($input),
                $route === 'tts/audio' && $method === 'GET' => $this->streamTtsAudio((string) ($_GET['id'] ?? '')),
                $route === 'voice/twiml' => $this->voiceTwimlEndpoint(),
                $route === 'voice/dtmf' => $this->voiceDtmfEndpoint(),
                $route === 'voice/status' => $this->voiceStatusEndpoint($input),
                $route === 'admin/calls' && $method === 'GET' => ['ok' => true, 'calls' => $this->adminCalls()],

                // Telegram Mini App endpoints (strictly isolated via HMAC-SHA256 verified X-Telegram-Init-Data)
                $route === 'miniapp/dashboard' && $method === 'GET' => $this->miniappDashboard(),
                $route === 'miniapp/medications' && $method === 'POST' => $this->miniappCreateMedication($input),
                $route === 'miniapp/medications/update' && $method === 'POST' => $this->miniappUpdateMedication($input),
                $route === 'miniapp/medications/toggle' && $method === 'POST' => $this->miniappToggleMedication($input),
                $route === 'miniapp/medications/stock' && $method === 'POST' => $this->miniappUpdateStock($input),
                $route === 'miniapp/medications/delete' && $method === 'POST' => $this->miniappDeleteMedication($input),
                $route === 'miniapp/settings' && $method === 'POST' => $this->miniappUpdateSettings($input),
                $route === 'miniapp/ack' && $method === 'POST' => $this->miniappAckReminder($input),

                default => $this->notFound($route),
            };

            $this->jsonResponse($result, 200);
        } catch (ApiHttpException $e) {
            $this->jsonResponse(['ok' => false, 'error' => $e->getMessage()], $e->getStatusCode());
        } catch (Throwable $e) {
            $this->jsonResponse(['ok' => false, 'error' => $e->getMessage()], 500);
        }
    }

    private function voiceTwimlEndpoint(): array
    {
        $callId = (int) ($_GET['call_id'] ?? 0);
        $sig = (string) ($_GET['sig'] ?? '');
        $vs = new VoiceCallService($this->pdo);
        if (!$vs->verifyCallSignature($callId, $sig)) {
            http_response_code(403);
            exit('Forbidden');
        }
        header('Content-Type: text/xml; charset=utf-8');
        echo $vs->buildTwiml($callId, $sig);
        exit;
    }

    private function voiceDtmfEndpoint(): array
    {
        $callId = (int) ($_GET['call_id'] ?? 0);
        $sig = (string) ($_GET['sig'] ?? '');
        $vs = new VoiceCallService($this->pdo);
        if (!$vs->verifyCallSignature($callId, $sig)) {
            http_response_code(403);
            exit('Forbidden');
        }
        $digit = trim((string) ($_POST['Digits'] ?? $_GET['Digits'] ?? ''));
        header('Content-Type: text/xml; charset=utf-8');
        echo $vs->handleDtmf($callId, $digit);
        exit;
    }

    /**
     * @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    private function voiceStatusEndpoint(array $input): array
    {
        $callId = (int) ($_GET['call_id'] ?? ($input['call_id'] ?? 0));
        $sig = (string) ($_GET['sig'] ?? '');
        $vs = new VoiceCallService($this->pdo);
        if (!$vs->verifyCallSignature($callId, $sig)) {
            throw new ApiHttpException('Forbidden', 403);
        }
        $status = (string) ($_POST['CallStatus'] ?? $input['data']['event_type'] ?? $input['status'] ?? '');
        $duration = (int) ($_POST['CallDuration'] ?? $input['duration_sec'] ?? 0);
        $err = (string) ($_POST['ErrorMessage'] ?? $input['error'] ?? '');
        $vs->handleStatusCallback($callId, $status, $duration, $err);
        return ['ok' => true];
    }

    /**
     * @return array<string, mixed>
     */
    private function adminOverview(): array
    {
        $localNow = Support::userLocalNow($this->defaultTimezone);
        $todayDate = $localNow->format('Y-m-d');
        $todayWeekday = (int) $localNow->format('N');

        $totalUsers = (int) $this->pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
        $activeUsers = (int) $this->pdo->query('SELECT COUNT(*) FROM users WHERE is_active = 1')->fetchColumn();
        $totalMeds = (int) $this->pdo->query('SELECT COUNT(*) FROM medications')->fetchColumn();
        $activeMeds = (int) $this->pdo->query('SELECT COUNT(*) FROM medications WHERE is_active = 1')->fetchColumn();

        // Today's scheduled slots across all active users
        $medRows = $this->pdo->query(
            'SELECT m.id, m.weekdays_csv, mt.time_local
             FROM medications m
             INNER JOIN users u ON u.id = m.user_id
             INNER JOIN medication_times mt ON mt.medication_id = m.id
             WHERE u.is_active = 1 AND m.is_active = 1'
        )->fetchAll();

        $todayScheduled = 0;
        foreach ($medRows as $r) {
            $days = Support::normalizeWeekdays(explode(',', (string) $r['weekdays_csv']));
            if (in_array($todayWeekday, $days, true)) {
                $todayScheduled++;
            }
        }

        // Today + 7-day breakdown in ONE single grouped SQL query (eliminates 7 extra queries)
        $sinceDate = $localNow->modify('-6 days')->format('Y-m-d');
        $rangeStmt = $this->pdo->prepare(
            'SELECT scheduled_date, status, COUNT(*) AS cnt
             FROM reminder_logs
             WHERE scheduled_date >= :since
             GROUP BY scheduled_date, status'
        );
        $rangeStmt->execute([':since' => $sinceDate]);

        $byDate = [];
        foreach ($rangeStmt->fetchAll() as $row) {
            $d = (string) $row['scheduled_date'];
            $st = (string) $row['status'];
            $byDate[$d][$st] = (int) $row['cnt'];
        }

        $todayCounts = ['taken' => 0, 'sent' => 0, 'snoozed' => 0, 'skipped' => 0, 'missed' => 0];
        $todayTotalLogs = 0;
        foreach (($byDate[$todayDate] ?? []) as $st => $cnt) {
            $todayTotalLogs += $cnt;
            if (array_key_exists($st, $todayCounts)) {
                $todayCounts[$st] = $cnt;
            }
        }

        $labels = Support::weekdayLabels('uz');
        $weekly = [];
        for ($i = 6; $i >= 0; $i--) {
            $dObj = $localNow->modify("-{$i} days");
            $dStr = $dObj->format('Y-m-d');
            $dayMap = $byDate[$dStr] ?? [];
            $dTotal = array_sum($dayMap);
            $dTaken = (int) ($dayMap['taken'] ?? 0);
            $weekly[] = [
                'date' => $dStr,
                'label' => $labels[(int) $dObj->format('N')],
                'taken' => $dTaken,
                'total' => $dTotal,
                'rate' => $dTotal > 0 ? (int) round(($dTaken / $dTotal) * 100) : 0,
            ];
        }

        $denominator = max($todayScheduled, $todayTotalLogs);
        $adherenceRate = $denominator > 0
            ? (int) round(($todayCounts['taken'] / $denominator) * 100)
            : 0;

        $medications = $this->adminMedications();
        $lowStockCount = 0;
        foreach ($medications as $med) {
            if (!empty($med['is_active']) && !empty($med['is_low_stock'])) {
                $lowStockCount++;
            }
        }

        $users = $this->adminUsers();
        $usingUsers = 0;
        $inactiveUsers = 0;
        foreach ($users as $u) {
            if (!empty($u['is_using'])) {
                $usingUsers++;
            } else {
                $inactiveUsers++;
            }
        }

        return [
            'ok' => true,
            'kpis' => [
                'total_users' => $totalUsers,
                'active_users' => $activeUsers,
                'using_users' => $usingUsers,
                'inactive_users' => $inactiveUsers,
                'total_medications' => $totalMeds,
                'active_medications' => $activeMeds,
                'low_stock_count' => $lowStockCount,
                'today_scheduled' => $todayScheduled,
                'today_logs_total' => $todayTotalLogs,
                'today_taken' => $todayCounts['taken'],
                'today_pending' => $todayCounts['sent'] + $todayCounts['snoozed'],
                'today_missed' => $todayCounts['missed'] + $todayCounts['skipped'],
                'adherence_rate' => $adherenceRate,
            ],
            'weekly_chart' => $weekly,
            'recent_logs' => array_slice($this->adminLogs(''), 0, 8),
            'recent_calls' => array_slice($this->adminCalls(), 0, 12),
            'users' => $users,
            'medications' => $medications,
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function adminUsers(): array
    {
        $rows = $this->pdo->query('SELECT * FROM users ORDER BY id DESC')->fetchAll();

        $medCounts = [];
        foreach ($this->pdo->query('SELECT user_id, COUNT(*) AS cnt FROM medications WHERE is_active = 1 GROUP BY user_id')->fetchAll() as $mc) {
            $medCounts[(int) $mc['user_id']] = (int) $mc['cnt'];
        }

        $logStats = [];
        foreach ($this->pdo->query("SELECT user_id, COUNT(*) AS total_cnt, SUM(CASE WHEN status = 'taken' THEN 1 ELSE 0 END) AS taken_cnt, MAX(updated_at_utc) AS last_log_at FROM reminder_logs GROUP BY user_id")->fetchAll() as $ls) {
            $logStats[(int) $ls['user_id']] = [
                'total' => (int) $ls['total_cnt'],
                'taken' => (int) ($ls['taken_cnt'] ?? 0),
                'last_log_at' => !empty($ls['last_log_at']) ? (string) $ls['last_log_at'] : null,
            ];
        }

        $nowTs = time();
        foreach ($rows as &$r) {
            $uid = (int) $r['id'];
            unset($r['auth_token']);
            $r['id'] = $uid;
            $r['telegram_chat_id'] = (int) $r['telegram_chat_id'];
            $isActive = (int) $r['is_active'] === 1;
            $activeMeds = $medCounts[$uid] ?? 0;
            $r['is_active'] = $isActive;
            $r['active_meds_count'] = $activeMeds;
            $r['taken_count'] = $logStats[$uid]['taken'] ?? 0;
            $r['total_logs_count'] = $logStats[$uid]['total'] ?? 0;

            $timestamps = array_filter([
                !empty($r['last_seen_at']) ? (string) $r['last_seen_at'] : null,
                !empty($logStats[$uid]['last_log_at']) ? (string) $logStats[$uid]['last_log_at'] : null,
                !empty($r['updated_at']) ? (string) $r['updated_at'] : null,
                !empty($r['created_at']) ? (string) $r['created_at'] : null,
            ]);
            $lastActivity = null;
            $lastTs = 0;
            foreach ($timestamps as $tsStr) {
                $parsedTs = strtotime($tsStr . ' UTC') ?: strtotime($tsStr) ?: 0;
                if ($parsedTs >= $lastTs) {
                    $lastTs = $parsedTs;
                    $lastActivity = $tsStr;
                }
            }
            $daysInactive = $lastTs > 0 ? max(0, (int) floor(($nowTs - $lastTs) / 86400)) : 999;

            // Active user ("Foydalanyapti") = not paused AND (has active medicines OR was active within last 7 days)
            $isUsing = $isActive && ($activeMeds > 0 || $daysInactive <= 7);
            if (!$isActive) {
                $reason = 'To‘xtatilgan';
            } elseif ($activeMeds === 0 && $daysInactive > 7) {
                $reason = $daysInactive . ' kun kirmagan';
            } elseif ($activeMeds === 0) {
                $reason = 'Dorisi yo‘q';
            } else {
                $reason = 'Faol';
            }

            $r['last_activity_at'] = $lastActivity;
            $r['days_inactive'] = $daysInactive;
            $r['is_using'] = $isUsing;
            $r['status_reason'] = $reason;
        }
        unset($r);

        return $rows;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function adminMedications(): array
    {
        $sql = <<<'SQL'
SELECT m.*, u.patient_name, u.telegram_username, u.telegram_chat_id, u.lang
FROM medications m
INNER JOIN users u ON u.id = m.user_id
ORDER BY m.id DESC
SQL;
        $rows = $this->pdo->query($sql)->fetchAll();

        // Single query for all medication times (eliminates N+1)
        $timesByMed = [];
        foreach ($this->pdo->query('SELECT medication_id, time_local FROM medication_times ORDER BY time_local ASC')->fetchAll() as $tr) {
            $timesByMed[(int) $tr['medication_id']][] = (string) $tr['time_local'];
        }

        foreach ($rows as &$row) {
            $mid = (int) $row['id'];
            $times = $timesByMed[$mid] ?? [];
            $days = Support::normalizeWeekdays(explode(',', (string) $row['weekdays_csv']));
            $stock = $row['stock_count'] !== null ? (int) $row['stock_count'] : null;
            $est = Support::stockEstimate($stock, $days, $times);

            $row['id'] = $mid;
            $row['user_id'] = (int) $row['user_id'];
            $row['is_active'] = (int) $row['is_active'] === 1;
            $row['times'] = $times;
            $row['weekdays'] = $days;
            $row['weekdays_label'] = Support::formatWeekdays((string) $row['weekdays_csv'], (string) ($row['lang'] ?? 'uz'));
            $row['stock_count'] = $stock;
            $row['days_left'] = $est['days_left'];
            $row['is_low_stock'] = $est['is_low_stock'];
        }
        unset($row);

        return $rows;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function adminLogs(string $statusFilter): array
    {
        $params = [];
        $where = '';
        if ($statusFilter !== '' && in_array($statusFilter, ['sent', 'snoozed', 'taken', 'skipped', 'missed'], true)) {
            $where = 'WHERE rl.status = :st';
            $params[':st'] = $statusFilter;
        }

        $sql = <<<SQL
SELECT rl.*, u.patient_name, u.telegram_username, u.telegram_chat_id
FROM reminder_logs rl
INNER JOIN users u ON u.id = rl.user_id
{$where}
ORDER BY rl.id DESC
LIMIT 60
SQL;
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll();

        foreach ($rows as &$row) {
            $row['id'] = (int) $row['id'];
            $row['user_id'] = (int) $row['user_id'];
            $row['attempt_no'] = (int) $row['attempt_no'];
            $row['snooze_count'] = (int) $row['snooze_count'];
            $items = json_decode((string) $row['medications_snapshot'], true);
            $row['medications'] = is_array($items) ? $items : [];
        }
        unset($row);

        return $rows;
    }

    /**
     * @return array<string, mixed>
     */
    private function patientDashboard(int $userId): array
    {
        // Strictly NEVER leak another user's profile when unauthenticated ($userId <= 0)
        if ($userId <= 0) {
            return [
                'ok' => true,
                'user' => null,
                'medications' => [],
                'today_slots' => [],
                'weekly_chart' => [],
                'adherence_rate' => 0,
            ];
        }
        $stmt = $this->pdo->prepare('SELECT * FROM users WHERE id = :id');
        $stmt->execute([':id' => $userId]);
        $user = $stmt->fetch();

        if (!$user) {
            return [
                'ok' => true,
                'user' => null,
                'medications' => [],
                'today_slots' => [],
                'weekly_chart' => [],
                'adherence_rate' => 0,
            ];
        }
        $this->touchUserLastSeen((int) $user['id']);

        $uid = (int) $user['id'];
        $lang = (string) ($user['lang'] ?? 'uz');
        $localNow = Support::userLocalNow((string) $user['timezone']);
        $todayDate = $localNow->format('Y-m-d');
        $todayWeekday = (int) $localNow->format('N');

        $medStmt = $this->pdo->prepare('SELECT * FROM medications WHERE user_id = :uid ORDER BY id DESC');
        $medStmt->execute([':uid' => $uid]);
        $meds = $medStmt->fetchAll();

        // Single query for all times of this user's medications (eliminates N+1)
        $timeStmt = $this->pdo->prepare(
            'SELECT mt.medication_id, mt.time_local
             FROM medication_times mt
             INNER JOIN medications m ON m.id = mt.medication_id
             WHERE m.user_id = :uid
             ORDER BY mt.time_local ASC'
        );
        $timeStmt->execute([':uid' => $uid]);
        $timesByMed = [];
        foreach ($timeStmt->fetchAll() as $tr) {
            $timesByMed[(int) $tr['medication_id']][] = (string) $tr['time_local'];
        }

        $todaySlotsByTime = [];
        foreach ($meds as &$m) {
            $mid = (int) $m['id'];
            $times = $timesByMed[$mid] ?? [];
            $days = Support::normalizeWeekdays(explode(',', (string) $m['weekdays_csv']));
            $stock = $m['stock_count'] !== null ? (int) $m['stock_count'] : null;
            $est = Support::stockEstimate($stock, $days, $times);

            $m['id'] = $mid;
            $m['user_id'] = (int) $m['user_id'];
            $m['is_active'] = (int) $m['is_active'] === 1;
            $m['times'] = $times;
            $m['weekdays'] = $days;
            $m['weekdays_label'] = Support::formatWeekdays((string) $m['weekdays_csv'], $lang);
            $m['stock_count'] = $stock;
            $m['days_left'] = $est['days_left'];
            $m['is_low_stock'] = $est['is_low_stock'];

            if ($m['is_active'] && in_array($todayWeekday, $days, true)) {
                foreach ($times as $t) {
                    $todaySlotsByTime[$t][] = [
                        'title' => (string) $m['title'],
                        'dose_text' => (string) ($m['dose_text'] ?? ''),
                    ];
                }
            }
        }
        unset($m);

        ksort($todaySlotsByTime);
        $logStmt = $this->pdo->prepare('SELECT id, scheduled_time, status FROM reminder_logs WHERE user_id = :uid AND scheduled_date = :d');
        $logStmt->execute([':uid' => $uid, ':d' => $todayDate]);
        $logMap = [];
        foreach ($logStmt->fetchAll() as $l) {
            $logMap[(string) $l['scheduled_time']] = [
                'log_id' => (int) $l['id'],
                'status' => (string) $l['status'],
            ];
        }

        $todaySlots = [];
        $takenToday = 0;
        foreach ($todaySlotsByTime as $time => $items) {
            $info = $logMap[$time] ?? ['log_id' => null, 'status' => 'pending'];
            if ($info['status'] === 'taken') {
                $takenToday++;
            }
            $todaySlots[] = [
                'time' => $time,
                'status' => $info['status'],
                'log_id' => $info['log_id'],
                'medications' => $items,
            ];
        }

        // Single query for 7-day history (eliminates 7 extra queries)
        $sinceDate = $localNow->modify('-6 days')->format('Y-m-d');
        $dStmt = $this->pdo->prepare(
            'SELECT scheduled_date, status, COUNT(*) AS cnt
             FROM reminder_logs
             WHERE user_id = :uid AND scheduled_date >= :since
             GROUP BY scheduled_date, status'
        );
        $dStmt->execute([':uid' => $uid, ':since' => $sinceDate]);
        $byDate = [];
        foreach ($dStmt->fetchAll() as $r) {
            $byDate[(string) $r['scheduled_date']][(string) $r['status']] = (int) $r['cnt'];
        }

        $labels = Support::weekdayLabels($lang);
        $weekly = [];
        $sumTotal = 0;
        $sumTaken = 0;
        for ($i = 6; $i >= 0; $i--) {
            $dObj = $localNow->modify("-{$i} days");
            $dStr = $dObj->format('Y-m-d');
            $dayMap = $byDate[$dStr] ?? [];
            $dTotal = array_sum($dayMap);
            $dTaken = (int) ($dayMap['taken'] ?? 0);
            $sumTotal += $dTotal;
            $sumTaken += $dTaken;
            $weekly[] = [
                'date' => $dStr,
                'label' => $labels[(int) $dObj->format('N')],
                'taken' => $dTaken,
                'total' => $dTotal,
                'rate' => $dTotal > 0 ? (int) round(($dTaken / $dTotal) * 100) : 0,
            ];
        }

        $user['id'] = (int) $user['id'];
        $user['telegram_chat_id'] = (int) $user['telegram_chat_id'];
        $user['is_active'] = (int) $user['is_active'] === 1;
        unset($user['auth_token']);

        return [
            'ok' => true,
            'user' => $user,
            'medications' => $meds,
            'today_slots' => $todaySlots,
            'today_taken' => $takenToday,
            'today_total' => count($todaySlots),
            'adherence_rate' => $sumTotal > 0 ? (int) round(($sumTaken / $sumTotal) * 100) : 100,
            'weekly_chart' => $weekly,
        ];
    }

    /**
     * @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    private function toggleUser(array $input): array
    {
        $userId = (int) ($input['user_id'] ?? 0);
        if ($userId <= 0) {
            throw new ApiHttpException('user_id required', 422);
        }
        $stmt = $this->pdo->prepare('SELECT is_active FROM users WHERE id = :id');
        $stmt->execute([':id' => $userId]);
        $cur = $stmt->fetchColumn();
        if ($cur === false) {
            throw new ApiHttpException('User not found', 404);
        }
        $next = ((int) $cur === 1) ? 0 : 1;
        $upd = $this->pdo->prepare('UPDATE users SET is_active = :a, updated_at = :now WHERE id = :id');
        $upd->execute([':a' => $next, ':now' => Support::nowUtc(), ':id' => $userId]);

        return ['ok' => true, 'is_active' => $next === 1];
    }

    /**
     * Permanently deletes a single user and cascades medications/logs/calls/bot state.
     *
     * @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    private function deleteUser(array $input): array
    {
        $userId = (int) ($input['user_id'] ?? 0);
        if ($userId <= 0) {
            throw new ApiHttpException('user_id required', 422);
        }

        $stmt = $this->pdo->prepare('SELECT telegram_chat_id FROM users WHERE id = :id');
        $stmt->execute([':id' => $userId]);
        $chatId = $stmt->fetchColumn();
        if ($chatId === false) {
            throw new ApiHttpException('Foydalanuvchi topilmadi', 404);
        }

        $this->pdo->prepare('DELETE FROM bot_states WHERE telegram_chat_id = :cid')->execute([':cid' => (int) $chatId]);
        $this->pdo->prepare('DELETE FROM users WHERE id = :id')->execute([':id' => $userId]);

        return ['ok' => true, 'deleted_user_id' => $userId];
    }

    /**
     * Bulk-deletes all non-using / inactive users (paused or inactive 7+ days with no active meds).
     *
     * @return array<string, mixed>
     */
    private function deleteInactiveUsers(): array
    {
        $users = $this->adminUsers();
        $toDelete = array_filter($users, static fn (array $u): bool => empty($u['is_using']));
        if ($toDelete === []) {
            return ['ok' => true, 'deleted_count' => 0];
        }

        $delState = $this->pdo->prepare('DELETE FROM bot_states WHERE telegram_chat_id = :cid');
        $delUser = $this->pdo->prepare('DELETE FROM users WHERE id = :id');
        $count = 0;

        $this->pdo->beginTransaction();
        try {
            foreach ($toDelete as $u) {
                $delState->execute([':cid' => (int) $u['telegram_chat_id']]);
                $delUser->execute([':id' => (int) $u['id']]);
                $count++;
            }
            $this->pdo->commit();
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }

        return ['ok' => true, 'deleted_count' => $count];
    }

    private function touchUserLastSeen(int $userId): void
    {
        if ($userId <= 0) {
            return;
        }
        try {
            $stmt = $this->pdo->prepare('UPDATE users SET last_seen_at = :now WHERE id = :id');
            $stmt->execute([':now' => Support::nowUtc(), ':id' => $userId]);
        } catch (Throwable) {
            // Non-fatal
        }
    }

    /**
     * @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    private function registerPatient(array $input): array
    {
        $firstName = trim((string) ($input['first_name'] ?? ''));
        $lastName = trim((string) ($input['last_name'] ?? ''));
        $phone = trim((string) ($input['phone'] ?? ''));
        $rawLang = (string) ($input['lang'] ?? 'uz');
        $lang = in_array($rawLang, ['uz', 'ru', 'en'], true) ? $rawLang : 'uz';
        $rawGender = (string) ($input['voice_gender'] ?? 'auto');
        $voiceGender = in_array($rawGender, ['auto', 'male', 'female'], true) ? $rawGender : 'auto';
        $userId = (int) ($input['user_id'] ?? 0);

        if ($firstName === '' || $lastName === '') {
            throw new ApiHttpException('Ism va familiya kiritilishi shart', 422);
        }

        $fullName = trim($firstName . ' ' . $lastName);
        $now = Support::nowUtc();

        $authToken = null;
        if ($userId > 0) {
            // Strictly require valid Bearer auth_token to update an existing profile (prevents account takeover & token theft!)
            $authUid = $this->resolveBearerUserId();
            if ($authUid === null) {
                throw new ApiHttpException('Profilni o‘zgartirish uchun autentifikatsiya talab qilinadi.', 401);
            }
            $userId = $authUid; // Always locked strictly to token owner
            $upd = $this->pdo->prepare(
                'UPDATE users SET first_name = :fn, last_name = :ln, patient_name = :pn, phone = :ph, lang = :lang, voice_gender = :vg, updated_at = :now WHERE id = :id'
            );
            $upd->execute([
                ':fn' => $firstName,
                ':ln' => $lastName,
                ':pn' => $fullName,
                ':ph' => $phone !== '' ? $phone : null,
                ':lang' => $lang,
                ':vg' => $voiceGender,
                ':now' => $now,
                ':id' => $userId,
            ]);
            $tokStmt = $this->pdo->prepare('SELECT auth_token FROM users WHERE id = :id');
            $tokStmt->execute([':id' => $userId]);
            $existingTok = $tokStmt->fetchColumn();
            if (is_string($existingTok) && $existingTok !== '') {
                $authToken = $existingTok;
            } else {
                $authToken = bin2hex(random_bytes(32));
                $this->pdo->prepare('UPDATE users SET auth_token = :t WHERE id = :id')->execute([':t' => $authToken, ':id' => $userId]);
            }
        } else {
            // Mobile-only synthetic negative chat_id + cryptographically random auth_token
            $syntheticChatId = -1 * (int) (hrtime(true) % 900000000 + 1000000);
            $authToken = bin2hex(random_bytes(32));
            $ins = $this->pdo->prepare(
                'INSERT INTO users (telegram_chat_id, telegram_username, patient_name, first_name, last_name, phone, auth_token, voice_gender, lang, timezone, is_active, created_at, updated_at)
                 VALUES (:cid, NULL, :pn, :fn, :ln, :ph, :tok, :vg, :lang, :tz, 1, :created, :updated)'
            );
            $ins->execute([
                ':cid' => $syntheticChatId,
                ':pn' => $fullName,
                ':fn' => $firstName,
                ':ln' => $lastName,
                ':ph' => $phone !== '' ? $phone : null,
                ':tok' => $authToken,
                ':vg' => $voiceGender,
                ':lang' => $lang,
                ':tz' => $this->defaultTimezone,
                ':created' => $now,
                ':updated' => $now,
            ]);
            $userId = (int) $this->pdo->lastInsertId();
        }

        $stmt = $this->pdo->prepare('SELECT * FROM users WHERE id = :id');
        $stmt->execute([':id' => $userId]);
        $user = $stmt->fetch();
        if ($user) {
            $user['id'] = (int) $user['id'];
            $user['telegram_chat_id'] = (int) $user['telegram_chat_id'];
            $user['is_active'] = (int) $user['is_active'] === 1;
            unset($user['auth_token']);
        }

        return ['ok' => true, 'user' => $user, 'auth_token' => $authToken];
    }

    /**
     * @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    private function triggerAiCall(array $input): array
    {
        $userId = $this->resolveEffectivePatientId((int) ($input['user_id'] ?? 0), false);
        $stmt = $this->pdo->prepare('SELECT * FROM users WHERE id = :id');
        $stmt->execute([':id' => $userId]);
        $user = $stmt->fetch();

        if (!$user) {
            throw new ApiHttpException('Foydalanuvchi topilmadi', 404);
        }

        $mStmt = $this->pdo->prepare(
            'SELECT title, dose_text FROM medications WHERE user_id = :uid AND is_active = 1 ORDER BY id DESC LIMIT 3'
        );
        $mStmt->execute([':uid' => (int) $user['id']]);
        $items = $mStmt->fetchAll();
        if ($items === []) {
            $items = [['title' => 'Kardiomagnil (namuna)', 'dose_text' => '1 ta tabletka, ovqatdan keyin']];
        }

        if (isset($input['lang']) && in_array((string) $input['lang'], ['uz', 'ru', 'en'], true)) {
            $user['lang'] = (string) $input['lang'];
        }
        if (isset($input['voice_gender']) && in_array((string) $input['voice_gender'], ['auto', 'male', 'female'], true)) {
            $user['voice_gender'] = (string) $input['voice_gender'];
        }
        if (isset($input['patient_name']) && trim((string) $input['patient_name']) !== '') {
            $user['patient_name'] = trim((string) $input['patient_name']);
        }

        $voiceService = new VoiceCallService($this->pdo);
        $call = $voiceService->triggerCall($user, $items);

        return [
            'ok' => true,
            'call' => $call,
            'patient_name' => (string) ($user['patient_name'] ?? ''),
            'medications' => $items,
        ];
    }

    /**
     * Parses spoken Uzbek/Russian/English recipe text into structured medication fields.
     *
     * @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    private function parseVoiceRecipe(array $input): array
    {
        $text = trim((string) ($input['text'] ?? ''));
        $rawLang = (string) ($input['lang'] ?? 'uz');
        $fallbackLang = in_array($rawLang, ['uz', 'ru', 'en'], true) ? $rawLang : 'uz';
        if ($text === '') {
            throw new ApiHttpException('Matn yoki ovozli retsept bo‘sh', 422);
        }

        $parser = new AiRecipeParser();
        $parsed = $parser->parse($text, $fallbackLang, false);
        $rawMeds = is_array($parsed['medications'] ?? null) ? $parsed['medications'] : [];

        $medications = [];
        foreach ($rawMeds as $med) {
            if (!is_array($med) || empty($med['title'])) {
                continue;
            }
            $days = Support::normalizeWeekdays(is_array($med['weekdays'] ?? null) ? $med['weekdays'] : [1, 2, 3, 4, 5, 6, 7]);
            if ($days === []) {
                $days = [1, 2, 3, 4, 5, 6, 7];
            }
            $times = is_array($med['times'] ?? null) && $med['times'] !== [] ? $med['times'] : ['09:00'];
            $stock = isset($med['stock_count']) && $med['stock_count'] !== null ? (int) $med['stock_count'] : null;

            $medications[] = [
                'title' => (string) $med['title'],
                'corrected_from' => $med['corrected_from'] ?? null,
                'suggestions' => is_array($med['suggestions'] ?? null) ? $med['suggestions'] : [],
                'dose_text' => (string) ($med['dose_text'] ?? ''),
                'weekdays' => $days,
                'weekdays_label' => Support::formatWeekdays(implode(',', $days), $fallbackLang),
                'times' => $times,
                'stock_count' => $stock,
            ];
        }

        if ($medications === []) {
            throw new ApiHttpException('Dori nomi aniqlanmadi. Namuna: "Seshanba Kardiomagnil 09:00, chorshanba Paratsetamol 20:00"', 422);
        }

        // Sort schedule items by earliest weekday
        usort($medications, static fn (array $a, array $b): int => ($a['weekdays'][0] ?? 8) <=> ($b['weekdays'][0] ?? 8));

        return [
            'ok' => true,
            'provider' => $parsed['provider'],
            'language' => $parsed['language'],
            'medication' => $medications[0],
            'medications' => $medications,
        ];
    }

    private function streamTtsAudio(string $hash): never
    {
        if (!preg_match('/^[a-f0-9]{32}$/', $hash)) {
            http_response_code(400);
            header('Content-Type: application/json; charset=utf-8');
            echo '{"ok":false,"error":"Invalid audio id"}';
            exit;
        }
        $path = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'tts' . DIRECTORY_SEPARATOR . $hash . '.mp3';
        if (!is_file($path)) {
            http_response_code(404);
            header('Content-Type: application/json; charset=utf-8');
            echo '{"ok":false,"error":"Audio not found"}';
            exit;
        }
        header('Content-Type: audio/mpeg');
        header('Content-Length: ' . filesize($path));
        header('Cache-Control: public, max-age=86400');
        readfile($path);
        exit;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function adminCalls(): array
    {
        $rows = $this->pdo->query(
            'SELECT cl.*, u.patient_name
             FROM call_logs cl
             INNER JOIN users u ON u.id = cl.user_id
             ORDER BY cl.id DESC
             LIMIT 40'
        )->fetchAll();
        foreach ($rows as &$r) {
            $r['id'] = (int) $r['id'];
            $r['user_id'] = (int) $r['user_id'];
            $r['duration_sec'] = (int) $r['duration_sec'];
        }
        unset($r);
        return $rows;
    }

    /**
     * @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    private function updateUserLanguage(array $input): array
    {
        $userId = $this->resolveEffectivePatientId((int) ($input['user_id'] ?? 0), false);
        $rawLang = (string) ($input['lang'] ?? 'uz');
        $lang = in_array($rawLang, ['uz', 'ru', 'en'], true) ? $rawLang : 'uz';

        $upd = $this->pdo->prepare('UPDATE users SET lang = :l, updated_at = :now WHERE id = :id');
        $upd->execute([':l' => $lang, ':now' => Support::nowUtc(), ':id' => $userId]);

        return ['ok' => true, 'user_id' => $userId, 'lang' => $lang];
    }

    /**
     * @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    private function updateUserProfile(array $input): array
    {
        $userId = $this->resolveEffectivePatientId((int) ($input['user_id'] ?? 0), false);
        if ($userId <= 0) {
            throw new ApiHttpException('user_id required', 422);
        }
        $name = trim((string) ($input['patient_name'] ?? ''));
        $rawLang = (string) ($input['lang'] ?? 'uz');
        $lang = in_array($rawLang, ['uz', 'ru', 'en'], true) ? $rawLang : 'uz';
        $tz = trim((string) ($input['timezone'] ?? $this->defaultTimezone));
        if ($name === '') {
            throw new ApiHttpException('patient_name required', 422);
        }

        $upd = $this->pdo->prepare('UPDATE users SET patient_name = :n, lang = :l, timezone = :tz, updated_at = :now WHERE id = :id');
        $upd->execute([
            ':n' => $name,
            ':l' => $lang,
            ':tz' => $tz !== '' ? $tz : $this->defaultTimezone,
            ':now' => Support::nowUtc(),
            ':id' => $userId,
        ]);

        return ['ok' => true];
    }

    /**
     * @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    private function resolveBearerUserId(): ?int
    {
        $header = (string) ($_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '');
        if ($header === '' || !preg_match('/^Bearer\s+([a-f0-9]{32,128})$/i', trim($header), $m)) {
            return null;
        }
        $token = $m[1];
        $stmt = $this->pdo->prepare('SELECT id FROM users WHERE auth_token = :tok LIMIT 1');
        $stmt->execute([':tok' => $token]);
        $uid = $stmt->fetchColumn();
        if ($uid === false) {
            throw new ApiHttpException('Invalid or expired auth token', 401);
        }
        return (int) $uid;
    }

    /**
     * Returns authenticated patient ID if a valid Bearer token is present, otherwise 0
     * (NEVER trusts client-supplied user_id without auth).
     */
    private function resolveOptionalPatientId(): int
    {
        $authUid = $this->resolveBearerUserId();
        return $authUid ?? 0;
    }

    private function resolveEffectivePatientId(int $requestedUserId, bool $allowFallback): int
    {
        $authUid = $this->resolveBearerUserId();
        if ($authUid !== null) {
            return $authUid; // Always strictly locked to the authenticated owner
        }
        // Admin with a valid admin token may operate on a requested user_id
        if ($requestedUserId > 0 && $this->isValidAdminRequest() && (trim(Env::get('ADMIN_API_TOKEN', '')) !== '' || trim(Env::get('ADMIN_PASSWORD', '')) !== '')) {
            return $requestedUserId;
        }
        throw new ApiHttpException('Authentication required', 401);
    }

    private function createMedication(array $input, bool $isPatientRoute = false): array
    {
        $userId = $isPatientRoute
            ? $this->resolveEffectivePatientId((int) ($input['user_id'] ?? 0), false)
            : (int) ($input['user_id'] ?? 0);
        $title = trim((string) ($input['title'] ?? ''));
        $dose = trim((string) ($input['dose_text'] ?? ''));
        $days = Support::normalizeWeekdays(is_array($input['weekdays'] ?? null) ? $input['weekdays'] : [1, 2, 3, 4, 5, 6, 7]);
        $times = is_array($input['times'] ?? null)
            ? Support::parseTimesInput(implode(' ', $input['times']))
            : Support::parseTimesInput((string) ($input['times_text'] ?? ''));

        if ($userId <= 0 || $title === '' || $times === []) {
            throw new ApiHttpException('user_id, title, and at least one time (HH:MM) are required', 422);
        }
        if ($days === []) {
            $days = [1, 2, 3, 4, 5, 6, 7];
        }

        $rawStock = $input['stock_count'] ?? null;
        $stockCount = ($rawStock !== null && $rawStock !== '' && is_numeric($rawStock))
            ? max(0, (int) $rawStock)
            : null;

        $now = Support::nowUtc();
        $this->pdo->beginTransaction();
        try {
            $stmt = $this->pdo->prepare(
                'INSERT INTO medications (user_id, title, dose_text, weekdays_csv, stock_count, is_active, created_at, updated_at)
                 VALUES (:uid, :title, :dose, :days, :stock, 1, :created, :updated)'
            );
            $stmt->execute([
                ':uid' => $userId,
                ':title' => $title,
                ':dose' => $dose !== '' ? $dose : null,
                ':days' => implode(',', $days),
                ':stock' => $stockCount,
                ':created' => $now,
                ':updated' => $now,
            ]);
            $medId = (int) $this->pdo->lastInsertId();

            $tStmt = $this->pdo->prepare('INSERT INTO medication_times (medication_id, time_local) VALUES (:mid, :t)');
            foreach ($times as $t) {
                $tStmt->execute([':mid' => $medId, ':t' => $t]);
            }
            $this->pdo->commit();
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }

        return ['ok' => true, 'medication_id' => $medId];
    }

    /**
     * @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    private function toggleMedication(array $input, bool $enforceOwner = false): array
    {
        $medId = (int) ($input['medication_id'] ?? 0);
        if ($medId <= 0) {
            throw new ApiHttpException('medication_id required', 422);
        }
        $authUid = $enforceOwner ? $this->resolveEffectivePatientId((int) ($input['user_id'] ?? 0), false) : null;
        if ($authUid !== null) {
            $stmt = $this->pdo->prepare('SELECT is_active FROM medications WHERE id = :id AND user_id = :uid');
            $stmt->execute([':id' => $medId, ':uid' => $authUid]);
        } else {
            $stmt = $this->pdo->prepare('SELECT is_active FROM medications WHERE id = :id');
            $stmt->execute([':id' => $medId]);
        }
        $cur = $stmt->fetchColumn();
        if ($cur === false) {
            throw new ApiHttpException('Medication not found', 404);
        }
        $next = ((int) $cur === 1) ? 0 : 1;
        if ($authUid !== null) {
            $upd = $this->pdo->prepare('UPDATE medications SET is_active = :a, updated_at = :now WHERE id = :id AND user_id = :uid');
            $upd->execute([':a' => $next, ':now' => Support::nowUtc(), ':id' => $medId, ':uid' => $authUid]);
        } else {
            $upd = $this->pdo->prepare('UPDATE medications SET is_active = :a, updated_at = :now WHERE id = :id');
            $upd->execute([':a' => $next, ':now' => Support::nowUtc(), ':id' => $medId]);
        }

        return ['ok' => true, 'is_active' => $next === 1];
    }

    /**
     * @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    private function updateMedicationStock(array $input, bool $enforceOwner = false): array
    {
        $medId = (int) ($input['medication_id'] ?? 0);
        $rawStock = $input['stock_count'] ?? null;
        if ($medId <= 0) {
            throw new ApiHttpException('medication_id required', 422);
        }
        $stockCount = ($rawStock !== null && $rawStock !== '' && is_numeric($rawStock))
            ? max(0, (int) $rawStock)
            : null;
        $authUid = $enforceOwner ? $this->resolveEffectivePatientId((int) ($input['user_id'] ?? 0), false) : null;
        if ($authUid !== null) {
            $upd = $this->pdo->prepare('UPDATE medications SET stock_count = :sc, updated_at = :now WHERE id = :id AND user_id = :uid');
            $upd->execute([':sc' => $stockCount, ':now' => Support::nowUtc(), ':id' => $medId, ':uid' => $authUid]);
            if ($upd->rowCount() === 0) {
                throw new ApiHttpException('Medication not found', 404);
            }
        } else {
            $upd = $this->pdo->prepare('UPDATE medications SET stock_count = :sc, updated_at = :now WHERE id = :id');
            $upd->execute([':sc' => $stockCount, ':now' => Support::nowUtc(), ':id' => $medId]);
        }

        return ['ok' => true, 'stock_count' => $stockCount];
    }

    /**
     * @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    private function deleteMedication(array $input, bool $enforceOwner = false): array
    {
        $medId = (int) ($input['medication_id'] ?? 0);
        if ($medId <= 0) {
            throw new ApiHttpException('medication_id required', 422);
        }
        $authUid = $enforceOwner ? $this->resolveEffectivePatientId((int) ($input['user_id'] ?? 0), false) : null;
        if ($authUid !== null) {
            $stmt = $this->pdo->prepare('DELETE FROM medications WHERE id = :id AND user_id = :uid');
            $stmt->execute([':id' => $medId, ':uid' => $authUid]);
            if ($stmt->rowCount() === 0) {
                throw new ApiHttpException('Medication not found', 404);
            }
        } else {
            $stmt = $this->pdo->prepare('DELETE FROM medications WHERE id = :id');
            $stmt->execute([':id' => $medId]);
        }
        return ['ok' => true];
    }

    /**
     * @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    private function ackReminder(array $input, bool $enforceOwner = false): array
    {
        $logId = (int) ($input['log_id'] ?? 0);
        $action = (string) ($input['action'] ?? 'taken');
        if ($logId <= 0 || !in_array($action, ['taken', 'skipped', 'snoozed'], true)) {
            throw new ApiHttpException('Valid log_id and action required', 422);
        }

        $now = Support::nowUtc();
        $nextRetry = $action === 'snoozed' ? gmdate('Y-m-d H:i:s', time() + 600) : null;
        $confirmed = $action === 'snoozed' ? null : $now;

        $authUid = $enforceOwner ? $this->resolveEffectivePatientId((int) ($input['user_id'] ?? 0), false) : null;
        if ($authUid !== null) {
            $logStmt = $this->pdo->prepare('SELECT user_id, status, medications_snapshot FROM reminder_logs WHERE id = :id AND user_id = :uid');
            $logStmt->execute([':id' => $logId, ':uid' => $authUid]);
        } else {
            $logStmt = $this->pdo->prepare('SELECT user_id, status, medications_snapshot FROM reminder_logs WHERE id = :id');
            $logStmt->execute([':id' => $logId]);
        }
        $existingLog = $logStmt->fetch();
        if (!$existingLog) {
            throw new ApiHttpException('Reminder log not found', 404);
        }

        $upd = $this->pdo->prepare(
            "UPDATE reminder_logs SET status = :st, next_retry_at_utc = :nr, confirmed_at_utc = :ca, updated_at_utc = :u
             WHERE id = :id AND user_id = :uid AND status <> 'taken'"
        );
        $upd->execute([
            ':st' => $action,
            ':nr' => $nextRetry,
            ':ca' => $confirmed,
            ':u' => $now,
            ':id' => $logId,
            ':uid' => (int) $existingLog['user_id'],
        ]);

        $lowAlerts = [];
        if ($action === 'taken' && $upd->rowCount() > 0) {
            $snapshot = json_decode((string) $existingLog['medications_snapshot'], true);
            $lowAlerts = Support::decrementStockFromSnapshot(
                $this->pdo,
                (int) $existingLog['user_id'],
                is_array($snapshot) ? $snapshot : []
            );
        }

        return ['ok' => true, 'status' => $action, 'low_stock_alerts' => $lowAlerts];
    }

    /**
     * @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    private function sendTestReminder(array $input, bool $enforceOwner = false): array
    {
        $userId = $enforceOwner
            ? $this->resolveEffectivePatientId((int) ($input['user_id'] ?? 0), false)
            : (int) ($input['user_id'] ?? 0);
        $stmt = $this->pdo->prepare('SELECT * FROM users WHERE id = :id');
        $stmt->execute([':id' => $userId]);
        $user = $stmt->fetch();
        if (!$user) {
            throw new ApiHttpException('User not found', 404);
        }

        $mStmt = $this->pdo->prepare('SELECT title, dose_text FROM medications WHERE user_id = :uid AND is_active = 1 LIMIT 2');
        $mStmt->execute([':uid' => $userId]);
        $items = $mStmt->fetchAll();
        if ($items === []) {
            $items = [['title' => 'Kardiomagnil (namuna)', 'dose_text' => '1 ta tabletka, ovqatdan keyin']];
        }

        $lang = (string) ($user['lang'] ?? 'uz');
        $msg = Support::buildReminderMessage((string) ($user['patient_name'] ?? 'foydalanuvchi'), $items, 1, true, $lang);
        $this->telegram->sendMessage((int) $user['telegram_chat_id'], $msg, Support::reminderKeyboard('test', $lang));

        return ['ok' => true, 'sent_to' => (int) $user['telegram_chat_id']];
    }

    /**
     * @return array<string, mixed>
     */
    private function runSchedulerNow(): array
    {
        $scheduler = new ReminderScheduler($this->pdo, $this->telegram);
        $stats = $scheduler->runOnce();
        return ['ok' => true, 'stats' => $stats];
    }

    /**
     * @return never
     */
    private function notFound(string $route): never
    {
        throw new ApiHttpException('Unknown API route: ' . $route, 404);
    }

    /**
     * @return array<string, mixed>
     */
    private function readJsonBody(): array
    {
        $raw = file_get_contents('php://input');
        if (!is_string($raw) || trim($raw) === '') {
            return $_POST;
        }
        $decoded = json_decode($raw, true);
        return is_array($decoded) ? $decoded : [];
    }

    /**
     * Authenticates the site owner using ADMIN_PASSWORD (or ADMIN_API_TOKEN) from .env
     * and returns a signed HMAC session token valid for 30 days.
     *
     * @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    private function adminLogin(array $input): array
    {
        $password = (string) ($input['password'] ?? '');
        $envPass = trim(Env::get('ADMIN_PASSWORD', ''));
        $envToken = trim(Env::get('ADMIN_API_TOKEN', ''));
        if ($envPass === '' && $envToken === '') {
            throw new ApiHttpException('Admin paroli .env da sozlanmagan', 503);
        }

        $ok = ($envPass !== '' && hash_equals($envPass, $password))
            || ($envToken !== '' && hash_equals($envToken, $password));
        if (!$ok) {
            throw new ApiHttpException('Parol noto‘g‘ri', 401);
        }

        $secret = $this->adminSigningSecret();
        $exp = time() + (30 * 86400);
        $sig = hash_hmac('sha256', 'admin|' . $exp, $secret);
        return [
            'ok' => true,
            'token' => $exp . '.' . $sig,
            'expires_at' => gmdate('Y-m-d H:i:s', $exp),
        ];
    }

    private function adminSigningSecret(): string
    {
        return hash('sha256', trim(Env::get('ADMIN_API_TOKEN', '')) . '|' . trim(Env::get('ADMIN_PASSWORD', '')) . '|' . trim(Env::get('TELEGRAM_BOT_TOKEN', '')));
    }

    private function isValidAdminRequest(): bool
    {
        $envToken = trim(Env::get('ADMIN_API_TOKEN', ''));
        $envPass = trim(Env::get('ADMIN_PASSWORD', ''));
        if ($envToken === '' && $envPass === '') {
            return true;
        }

        $provided = trim((string) ($_SERVER['HTTP_X_ADMIN_TOKEN'] ?? ''));
        if ($provided === '') {
            $auth = (string) ($_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '');
            if (preg_match('/^Bearer\s+(.+)$/i', trim($auth), $m)) {
                $provided = trim($m[1]);
            }
        }
        if ($provided === '') {
            return false;
        }
        if ($envToken !== '' && hash_equals($envToken, $provided)) {
            return true;
        }
        if (str_contains($provided, '.')) {
            [$expStr, $sig] = explode('.', $provided, 2);
            $exp = (int) $expStr;
            if ($exp > time()) {
                $expected = hash_hmac('sha256', 'admin|' . $exp, $this->adminSigningSecret());
                if (hash_equals($expected, $sig)) {
                    return true;
                }
            }
        }
        return false;
    }

    private function enforceAdminAuthIfConfigured(): void
    {
        if (!$this->isValidAdminRequest()) {
            throw new ApiHttpException('Admin authorization required', 401);
        }
    }

    /**
     * Resolves and auto-provisions the authenticated Telegram Mini App user strictly from HMAC-verified initData.
     * Client-supplied user_id is NEVER accepted.
     *
     * @return array<string, mixed>
     */
    private function requireMiniappUser(): array
    {
        $initData = trim((string) ($_SERVER['HTTP_X_TELEGRAM_INIT_DATA'] ?? ''));
        if ($initData === '') {
            throw new ApiHttpException('Faqat Telegram bot ichidan oching (initData topilmadi).', 401);
        }

        $verified = TelegramAuth::verifyInitData($initData, Env::get('TELEGRAM_BOT_TOKEN', ''));
        if ($verified === null) {
            throw new ApiHttpException('Telegram autentifikatsiyasi yaroqsiz yoki muddati o‘tgan.', 401);
        }

        $chatId = $verified['chat_id'];
        $stmt = $this->pdo->prepare('SELECT * FROM users WHERE telegram_chat_id = :cid');
        $stmt->execute([':cid' => $chatId]);
        $user = $stmt->fetch();
        $now = Support::nowUtc();

        if (!$user) {
            $fullName = trim(((string) ($verified['first_name'] ?? '')) . ' ' . ((string) ($verified['last_name'] ?? '')));
            $ins = $this->pdo->prepare(
                'INSERT INTO users (telegram_chat_id, telegram_username, patient_name, first_name, last_name, timezone, is_active, last_seen_at, created_at, updated_at)
                 VALUES (:cid, :uname, :pname, :fn, :ln, :tz, 1, :seen, :created, :updated)'
            );
            $ins->execute([
                ':cid' => $chatId,
                ':uname' => $verified['username'],
                ':pname' => $fullName !== '' ? $fullName : null,
                ':fn' => $verified['first_name'],
                ':ln' => $verified['last_name'],
                ':tz' => $this->defaultTimezone,
                ':seen' => $now,
                ':created' => $now,
                ':updated' => $now,
            ]);
            $stmt->execute([':cid' => $chatId]);
            return (array) $stmt->fetch();
        }

        $this->touchUserLastSeen((int) $user['id']);
        return $user;
    }

    /**
     * @return array<string, mixed>
     */
    private function miniappDashboard(): array
    {
        $user = $this->requireMiniappUser();
        $uid = (int) $user['id'];
        $data = $this->patientDashboard($uid);
        if (isset($data['user']) && is_array($data['user'])) {
            $data['user']['caregiver_chat_id'] = !empty($user['caregiver_chat_id']) ? (int) $user['caregiver_chat_id'] : null;
            $data['user']['quiet_start'] = !empty($user['quiet_start']) ? (string) $user['quiet_start'] : null;
            $data['user']['quiet_end'] = !empty($user['quiet_end']) ? (string) $user['quiet_end'] : null;
        }
        return $data;
    }

    /**
     * @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    private function miniappCreateMedication(array $input): array
    {
        $user = $this->requireMiniappUser();
        $uid = (int) $user['id'];

        $title = trim((string) ($input['title'] ?? ''));
        if ($title === '' || mb_strlen($title, 'UTF-8') > 180) {
            throw new ApiHttpException('Dori nomi kiritilishi shart.', 422);
        }
        $dose = trim((string) ($input['dose_text'] ?? ''));
        $days = Support::normalizeWeekdays(is_array($input['weekdays'] ?? null) ? $input['weekdays'] : [1, 2, 3, 4, 5, 6, 7]);
        if ($days === []) {
            $days = [1, 2, 3, 4, 5, 6, 7];
        }
        $rawTimes = $input['times'] ?? ['09:00'];
        $times = [];
        if (is_array($rawTimes)) {
            foreach ($rawTimes as $t) {
                foreach (Support::parseTimesInput((string) $t) as $valid) {
                    $times[$valid] = $valid;
                }
            }
        } else {
            foreach (Support::parseTimesInput((string) $rawTimes) as $valid) {
                $times[$valid] = $valid;
            }
        }
        $timesList = array_values($times);
        sort($timesList);
        if ($timesList === []) {
            throw new ApiHttpException('Kamida 1 ta vaqt kiriting (masalan: 09:00).', 422);
        }

        $stockCount = isset($input['stock_count']) && $input['stock_count'] !== '' && $input['stock_count'] !== null
            ? max(0, (int) $input['stock_count'])
            : null;
        $courseDays = isset($input['course_days']) && $input['course_days'] !== '' && (int) $input['course_days'] > 0
            ? min(3650, (int) $input['course_days'])
            : null;
        $endDate = $courseDays !== null
            ? Support::userLocalNow((string) ($user['timezone'] ?? $this->defaultTimezone))->modify('+' . ($courseDays - 1) . ' days')->format('Y-m-d')
            : null;

        $now = Support::nowUtc();
        $this->pdo->beginTransaction();
        try {
            $stmt = $this->pdo->prepare(
                'INSERT INTO medications (user_id, title, dose_text, weekdays_csv, stock_count, course_days, end_date, is_active, created_at, updated_at)
                 VALUES (:uid, :title, :dose, :days, :stock, :cdays, :edate, 1, :created, :updated)'
            );
            $stmt->execute([
                ':uid' => $uid,
                ':title' => $title,
                ':dose' => $dose !== '' ? $dose : null,
                ':days' => implode(',', $days),
                ':stock' => $stockCount,
                ':cdays' => $courseDays,
                ':edate' => $endDate,
                ':created' => $now,
                ':updated' => $now,
            ]);
            $medId = (int) $this->pdo->lastInsertId();
            $tStmt = $this->pdo->prepare('INSERT INTO medication_times (medication_id, time_local) VALUES (:mid, :t)');
            foreach ($timesList as $t) {
                $tStmt->execute([':mid' => $medId, ':t' => $t]);
            }
            $this->pdo->commit();
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }

        return ['ok' => true, 'medication_id' => $medId];
    }

    /**
     * @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    private function miniappUpdateMedication(array $input): array
    {
        $user = $this->requireMiniappUser();
        $uid = (int) $user['id'];
        $medId = (int) ($input['medication_id'] ?? 0);
        if ($medId <= 0) {
            throw new ApiHttpException('Dori topilmadi', 404);
        }
        $chk = $this->pdo->prepare('SELECT id FROM medications WHERE id = :id AND user_id = :uid');
        $chk->execute([':id' => $medId, ':uid' => $uid]);
        if (!$chk->fetchColumn()) {
            throw new ApiHttpException('Dori topilmadi', 404);
        }

        $title = trim((string) ($input['title'] ?? ''));
        if ($title === '' || mb_strlen($title, 'UTF-8') > 180) {
            throw new ApiHttpException('Dori nomi kiritilishi shart.', 422);
        }
        $dose = trim((string) ($input['dose_text'] ?? ''));
        $days = Support::normalizeWeekdays(is_array($input['weekdays'] ?? null) ? $input['weekdays'] : [1, 2, 3, 4, 5, 6, 7]);
        if ($days === []) {
            $days = [1, 2, 3, 4, 5, 6, 7];
        }
        $rawTimes = $input['times'] ?? [];
        $times = [];
        if (is_array($rawTimes)) {
            foreach ($rawTimes as $t) {
                foreach (Support::parseTimesInput((string) $t) as $valid) {
                    $times[$valid] = $valid;
                }
            }
        } else {
            foreach (Support::parseTimesInput((string) $rawTimes) as $valid) {
                $times[$valid] = $valid;
            }
        }
        $timesList = array_values($times);
        sort($timesList);
        if ($timesList === []) {
            throw new ApiHttpException('Kamida 1 ta vaqt kiriting (masalan: 09:00).', 422);
        }

        $stockCount = isset($input['stock_count']) && $input['stock_count'] !== '' && $input['stock_count'] !== null
            ? max(0, (int) $input['stock_count'])
            : null;
        $courseDays = isset($input['course_days']) && $input['course_days'] !== '' && $input['course_days'] !== null && (int) $input['course_days'] > 0
            ? min(3650, (int) $input['course_days'])
            : null;
        $endDate = $courseDays !== null
            ? Support::userLocalNow((string) ($user['timezone'] ?? $this->defaultTimezone))->modify('+' . ($courseDays - 1) . ' days')->format('Y-m-d')
            : null;

        $this->pdo->beginTransaction();
        try {
            $this->pdo->prepare(
                'UPDATE medications SET title = :title, dose_text = :dose, weekdays_csv = :days, stock_count = :stock, course_days = :cdays, end_date = :edate, updated_at = :now
                 WHERE id = :id AND user_id = :uid'
            )->execute([
                ':title' => $title,
                ':dose' => $dose !== '' ? $dose : null,
                ':days' => implode(',', $days),
                ':stock' => $stockCount,
                ':cdays' => $courseDays,
                ':edate' => $endDate,
                ':now' => Support::nowUtc(),
                ':id' => $medId,
                ':uid' => $uid,
            ]);
            $this->pdo->prepare('DELETE FROM medication_times WHERE medication_id = :mid')->execute([':mid' => $medId]);
            $tStmt = $this->pdo->prepare('INSERT INTO medication_times (medication_id, time_local) VALUES (:mid, :t)');
            foreach ($timesList as $t) {
                $tStmt->execute([':mid' => $medId, ':t' => $t]);
            }
            $this->pdo->commit();
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }

        return ['ok' => true, 'medication_id' => $medId];
    }

    /**
     * @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    private function miniappToggleMedication(array $input): array
    {
        $user = $this->requireMiniappUser();
        $medId = (int) ($input['medication_id'] ?? 0);
        $stmt = $this->pdo->prepare('SELECT is_active FROM medications WHERE id = :id AND user_id = :uid');
        $stmt->execute([':id' => $medId, ':uid' => (int) $user['id']]);
        $cur = $stmt->fetchColumn();
        if ($cur === false) {
            throw new ApiHttpException('Dori topilmadi', 404);
        }
        $next = ((int) $cur === 1) ? 0 : 1;
        $this->pdo->prepare('UPDATE medications SET is_active = :a, updated_at = :now WHERE id = :id AND user_id = :uid')
            ->execute([':a' => $next, ':now' => Support::nowUtc(), ':id' => $medId, ':uid' => (int) $user['id']]);
        return ['ok' => true, 'is_active' => $next === 1];
    }

    /**
     * @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    private function miniappUpdateStock(array $input): array
    {
        $user = $this->requireMiniappUser();
        $medId = (int) ($input['medication_id'] ?? 0);
        $stockCount = max(0, (int) ($input['stock_count'] ?? 0));
        $stmt = $this->pdo->prepare('SELECT id FROM medications WHERE id = :id AND user_id = :uid');
        $stmt->execute([':id' => $medId, ':uid' => (int) $user['id']]);
        if (!$stmt->fetchColumn()) {
            throw new ApiHttpException('Dori topilmadi', 404);
        }
        $this->pdo->prepare('UPDATE medications SET stock_count = :sc, updated_at = :now WHERE id = :id AND user_id = :uid')
            ->execute([':sc' => $stockCount, ':now' => Support::nowUtc(), ':id' => $medId, ':uid' => (int) $user['id']]);
        return ['ok' => true, 'stock_count' => $stockCount];
    }

    /**
     * @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    private function miniappDeleteMedication(array $input): array
    {
        $user = $this->requireMiniappUser();
        $medId = (int) ($input['medication_id'] ?? 0);
        $stmt = $this->pdo->prepare('DELETE FROM medications WHERE id = :id AND user_id = :uid');
        $stmt->execute([':id' => $medId, ':uid' => (int) $user['id']]);
        if ($stmt->rowCount() === 0) {
            throw new ApiHttpException('Dori topilmadi', 404);
        }
        return ['ok' => true];
    }

    /**
     * @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    private function miniappUpdateSettings(array $input): array
    {
        $user = $this->requireMiniappUser();
        $uid = (int) $user['id'];

        $patientName = array_key_exists('patient_name', $input)
            ? mb_substr(trim((string) $input['patient_name']), 0, 100, 'UTF-8')
            : (string) ($user['patient_name'] ?? '');
        $rawLang = (string) ($input['lang'] ?? $user['lang'] ?? 'uz');
        $lang = in_array($rawLang, ['uz', 'ru', 'en'], true) ? $rawLang : 'uz';
        $rawGender = (string) ($input['voice_gender'] ?? $user['voice_gender'] ?? 'auto');
        $gender = in_array($rawGender, ['auto', 'male', 'female'], true) ? $rawGender : 'auto';

        $qsRaw = trim((string) ($input['quiet_start'] ?? ''));
        $qeRaw = trim((string) ($input['quiet_end'] ?? ''));
        $quietStart = null;
        $quietEnd = null;
        if ($qsRaw !== '') {
            $parsedQs = Support::parseTimesInput($qsRaw);
            if ($parsedQs === []) {
                throw new ApiHttpException('Jim soat boshlanishini HH:MM formatda kiriting (masalan: 23:00).', 422);
            }
            $quietStart = $parsedQs[0];
        }
        if ($qeRaw !== '') {
            $parsedQe = Support::parseTimesInput($qeRaw);
            if ($parsedQe === []) {
                throw new ApiHttpException('Jim soat tugashini HH:MM formatda kiriting (masalan: 07:00).', 422);
            }
            $quietEnd = $parsedQe[0];
        }
        if (($quietStart === null) !== ($quietEnd === null)) {
            $quietStart = null;
            $quietEnd = null;
        }

        $cgRaw = trim((string) ($input['caregiver_chat_id'] ?? ''));
        $caregiver = null;
        if ($cgRaw !== '') {
            if (!preg_match('/^\d{5,15}$/', $cgRaw)) {
                throw new ApiHttpException('Yaqin inson Telegram ID raqami noto‘g‘ri (5–15 ta raqam).', 422);
            }
            $caregiver = (int) $cgRaw;
        }

        $this->pdo->prepare(
            'UPDATE users SET patient_name = :pname, lang = :lang, voice_gender = :vg, quiet_start = :qs, quiet_end = :qe, caregiver_chat_id = :cg, updated_at = :now WHERE id = :id'
        )->execute([
            ':pname' => $patientName !== '' ? $patientName : null,
            ':lang' => $lang,
            ':vg' => $gender,
            ':qs' => $quietStart,
            ':qe' => $quietEnd,
            ':cg' => $caregiver,
            ':now' => Support::nowUtc(),
            ':id' => $uid,
        ]);

        return ['ok' => true, 'lang' => $lang, 'voice_gender' => $gender, 'quiet_start' => $quietStart, 'quiet_end' => $quietEnd, 'caregiver_chat_id' => $caregiver];
    }

    /**
     * @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    private function miniappAckReminder(array $input): array
    {
        $user = $this->requireMiniappUser();
        $logId = (int) ($input['log_id'] ?? 0);
        $action = (string) ($input['action'] ?? 'taken');
        if (!in_array($action, ['taken', 'skip'], true)) {
            throw new ApiHttpException('Invalid action', 422);
        }

        $stmt = $this->pdo->prepare('SELECT * FROM reminder_logs WHERE id = :id AND user_id = :uid');
        $stmt->execute([':id' => $logId, ':uid' => (int) $user['id']]);
        $log = $stmt->fetch();
        if (!$log) {
            throw new ApiHttpException('Eslatma topilmadi', 404);
        }

        $wasTaken = ((string) ($log['status'] ?? '')) === 'taken';
        $status = $action === 'taken' ? 'taken' : 'skipped';
        $now = Support::nowUtc();
        $this->pdo->prepare(
            'UPDATE reminder_logs SET status = :st, next_retry_at_utc = NULL, confirmed_at_utc = :confirmed, updated_at_utc = :updated WHERE id = :id AND user_id = :uid'
        )->execute([':st' => $status, ':confirmed' => $now, ':updated' => $now, ':id' => $logId, ':uid' => (int) $user['id']]);

        // Prevent double stock decrement if user taps "Ichdim" twice
        if ($status === 'taken' && !$wasTaken) {
            $snap = json_decode((string) $log['medications_snapshot'], true);
            Support::decrementStockFromSnapshot($this->pdo, (int) $user['id'], is_array($snap) ? $snap : []);
        }

        return ['ok' => true, 'status' => $status];
    }

    private function sendCorsHeaders(): void
    {
        $allowedOrigin = trim(Env::get('CORS_ALLOWED_ORIGIN', '*'));
        header('Access-Control-Allow-Origin: ' . ($allowedOrigin !== '' ? $allowedOrigin : '*'));
        header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
        header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Admin-Token, X-Telegram-Init-Data');
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: SAMEORIGIN');
        header('Content-Type: application/json; charset=utf-8');
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function jsonResponse(array $payload, int $status): void
    {
        http_response_code($status);
        if (strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')) === 'HEAD') {
            return;
        }
        echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
}

final class ApiHttpException extends \RuntimeException
{
    public function __construct(string $message, private readonly int $statusCode = 400)
    {
        parent::__construct($message);
    }

    public function getStatusCode(): int
    {
        return $this->statusCode;
    }
}
