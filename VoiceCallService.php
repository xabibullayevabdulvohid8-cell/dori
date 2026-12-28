<?php

declare(strict_types=1);

namespace DoriBot;

use PDO;

/**
 * Generates personalized Uzbek/Russian AI reminder call scripts and logs calls.
 * Ready to plug into Uzbekvoice.ai TTS / Azure Speech + Asterisk SIP trunk via .env.
 */
final class VoiceCallService
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    /**
     * @param array<int, array{title: string, dose_text?: string|null}> $items
     */
    public function buildCallScript(string $fullName, array $items, string $lang = 'uz'): string
    {
        $name = trim($fullName) !== '' ? trim($fullName) : ($lang === 'ru' ? 'пользователь' : ($lang === 'en' ? 'friend' : 'foydalanuvchi'));

        $titles = [];
        foreach ($items as $item) {
            $title = trim((string) ($item['title'] ?? ''));
            if ($title !== '') {
                $titles[] = $title;
            }
        }

        $medList = $titles !== []
            ? implode(', ', $titles)
            : ($lang === 'ru' ? 'лекарство' : ($lang === 'en' ? 'medicine' : 'dori'));

        if ($lang === 'ru') {
            return sprintf('%s, примите лекарство %s.', $name, $medList);
        }

        if ($lang === 'en') {
            return sprintf('%s, please take %s.', $name, $medList);
        }

        return sprintf('%s, %s dorisini ichib oling.', $name, $medList);
    }

    /**
     * Automatically detects male vs female voice from an Uzbek / Russian / English name.
     */
    public function detectGenderFromName(string $fullName): string
    {
        $clean = mb_strtolower(trim($fullName), 'UTF-8');
        $clean = str_replace(['‘', '’', 'ʻ', 'ʼ', '`'], "'", $clean);
        if ($clean === '') {
            return 'female';
        }

        $tokens = preg_split('/[\s,.-]+/u', $clean) ?: [];
        $first = $tokens[0] ?? '';

        // Kinship / explicit honorifics always win
        $maleMarkers = ['aka', 'ota', 'ada', 'dada', 'bobo', 'amaki', 'tog\'a', 'togʻa', 'og\'il', 'o\'g\'il', 'janob', 'mr'];
        $femaleMarkers = ['opa', 'ona', 'oyi', 'oyijon', 'ayajon', 'buvi', 'xola', 'amma', 'singil', 'qiz', 'xonim', 'mrs', 'ms'];
        foreach ($tokens as $tok) {
            if (in_array($tok, $femaleMarkers, true)) {
                return 'female';
            }
            if (in_array($tok, $maleMarkers, true)) {
                return 'male';
            }
        }

        // Common Uzbek, Russian & English female first names
        $femaleNames = [
            'madina', 'malika', 'dilnoza', 'zilola', 'sevara', 'shahnoza', 'shaxnoza', 'nigora', 'gulnora',
            'feruza', 'nargiza', 'laylo', 'lola', 'aziza', 'noila', 'kamola', 'mohira', 'dildora', 'barno',
            'umida', 'dilfuza', 'nodira', 'gulchehra', 'saodat', 'ra\'no', 'rano', 'zulfiya', 'munisa',
            'rayhon', 'diyora', 'sabina', 'zarina', 'farida', 'karima', 'halima', 'salima', 'fotima',
            'zaynab', 'oysha', 'aisha', 'ruxshona', 'marjona', 'sevinch', 'muslima', 'soliha', 'roziya',
            'asaliya', 'nozima', 'shohsanam', 'dilrabo', 'mohinur', 'gulbahor', 'mahliyo', 'shirin',
            'nafisa', 'yulduz', 'zuhra', 'ozoda', 'iroda', 'mashhura', 'zebo', 'sitora', 'jamila',
            'anna', 'maria', 'elena', 'olga', 'nataliya', 'natalia', 'irina', 'tatiana', 'svetlana',
            'ekaterina', 'yuliya', 'julia', 'marina', 'alina', 'daria', 'darya', 'anastasia', 'victoria',
            'анна', 'мария', 'елена', 'ольга', 'наталья', 'ирина', 'татьяна', 'светлана', 'екатерина',
            'юлия', 'марина', 'алина', 'дарья', 'анастасия', 'виктория', 'мадина', 'малика', 'дилноза',
            'зилола', 'севара', 'нигора', 'гульнора', 'феруза', 'наргиза', 'азиза', 'камола', 'умида',
            'sarah', 'emma', 'olivia', 'sophia', 'emily', 'mia', 'ava', 'lisa', 'mary', 'kate',
        ];
        if (in_array($first, $femaleNames, true)) {
            return 'female';
        }

        // Common Uzbek, Russian & English male first names
        $maleNames = [
            'abdulvohid', 'abdulloh', 'abdulla', 'abdurahmon', 'abduaziz', 'abdulaziz', 'abdumalik',
            'karim', 'bobur', 'sardor', 'jasur', 'alisher', 'aziz', 'bekzod', 'dilshod', 'rustam',
            'farruh', 'farrukh', 'shavkat', 'ulugbek', 'ulug\'bek', 'mirzo', 'sanjar', 'temur', 'timur',
            'otabek', 'nodir', 'jahongir', 'shohrux', 'shoxrux', 'shohjahon', 'davron', 'kamol', 'jamshid',
            'eldor', 'islom', 'muhammad', 'ahmad', 'umar', 'ali', 'hasan', 'husan', 'yusuf', 'ibrohim',
            'ismoil', 'bilol', 'asror', 'anvar', 'akmal', 'akbar', 'shuxrat', 'shuhrat', 'botir', 'bahodir',
            'bahrom', 'baxtiyor', 'baxt', 'doston', 'diyor', 'javohir', 'komil', 'mansur', 'murod',
            'nabi', 'nurbek', 'olim', 'ravshan', 'siroj', 'sohib', 'tohir', 'tolib', 'umid', 'valijon',
            'xurshid', 'khurshid', 'zafar', 'ziyo', 'umidjon', 'bekmurod', 'shahboz', 'sherzod', 'sherali',
            'azizbek', 'sarvar', 'samandar', 'sukhrob', 'suhrob', 'mirjalol', 'muzaffar', 'laziz', 'otkir',
            'ivan', 'alexey', 'aleksey', 'dmitry', 'dmitriy', 'sergey', 'andrey', 'maxim', 'maksim',
            'alexander', 'aleksandr', 'mikhail', 'nikita', 'artem', 'oleg', 'pavel', 'victor', 'viktor',
            'иван', 'алексей', 'дмитрий', 'сергей', 'андрей', 'максим', 'александр', 'михаил', 'никита',
            'артем', 'олег', 'павел', 'виктор', 'сардор', 'алишер', 'азиз', 'бобур', 'рустам', 'жасур',
            'john', 'mike', 'michael', 'david', 'james', 'alex', 'daniel', 'mark', 'tom', 'jack',
        ];
        if (in_array($first, $maleNames, true)) {
            return 'male';
        }

        // Common Uzbek male/female name prefixes & suffixes
        if (preg_match('/^(abdu|mir|shoh|shox|bek|xo\'?ja)/u', $first)) {
            return 'male';
        }
        if (preg_match('/(bek|jon|boy|ali|ullo|ulloh|murod|sho|shoh|xodja|xoja|qul|din|mir|xon)$/u', $first)
            && !preg_match('/(oy|gul|niso|bonu|bibi|bika|zira|noza|loza|dora|nora|zoda|xol|xona)$/u', $first)) {
            return 'male';
        }
        if (preg_match('/(oy|gul|niso|bonu|bibi|bika|noza|dora|nora|iya|ina|ela|ana|ova|eva)$/u', $first)) {
            return 'female';
        }

        // Default to female warm Uzbek voice if ambiguous
        return 'female';
    }

    /**
     * Synthesizes fluent, calm Uzbek / Russian / English speech in male or female neural voice.
     *
     * @return array{hash: string, path: string, voice: string, gender: string}|null
     */
    public function synthesizeNeuralAudio(
        string $text,
        string $lang = 'uz',
        string $gender = 'female',
        ?string $storageDir = null,
        bool $allowGenerate = true
    ): ?array {
        $root = $storageDir ?? (dirname(__DIR__) . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'tts');
        if (!is_dir($root) && !mkdir($root, 0775, true) && !is_dir($root)) {
            return null;
        }

        // Normalize curly Uzbek apostrophes so Neural TTS pronounces o'/g' accurately
        $cleanText = str_replace(['‘', '’', 'ʻ', 'ʼ', '`'], "'", trim($text));
        $isMale = ($gender === 'male');

        $voice = match ($lang) {
            'ru' => $isMale
                ? Env::get('TTS_VOICE_RU_MALE', 'ru-RU-DmitryNeural')
                : Env::get('TTS_VOICE_RU_FEMALE', Env::get('TTS_VOICE_RU', 'ru-RU-SvetlanaNeural')),
            'en' => $isMale
                ? Env::get('TTS_VOICE_EN_MALE', 'en-US-GuyNeural')
                : Env::get('TTS_VOICE_EN_FEMALE', Env::get('TTS_VOICE_EN', 'en-US-JennyNeural')),
            default => $isMale
                ? Env::get('TTS_VOICE_UZ_MALE', 'uz-UZ-SardorNeural')
                : Env::get('TTS_VOICE_UZ_FEMALE', Env::get('TTS_VOICE_UZ', 'uz-UZ-MadinaNeural')),
        };

        // Calm, clear, fluent conversational speed
        $rate = match ($lang) {
            'ru' => Env::get('TTS_RATE_RU', '-3%'),
            'en' => Env::get('TTS_RATE_EN', '-3%'),
            default => Env::get('TTS_RATE_UZ', '-4%'),
        };

        $hash = md5($voice . '|' . $rate . '|' . $cleanText);
        $mp3Path = $root . DIRECTORY_SEPARATOR . $hash . '.mp3';

        if (is_file($mp3Path) && filesize($mp3Path) > 512) {
            return ['hash' => $hash, 'path' => $mp3Path, 'voice' => $voice, 'gender' => $isMale ? 'male' : 'female', 'cached' => true];
        }

        if (!$allowGenerate) {
            return null;
        }

        $pythonBin = $this->findPythonBinary();
        if ($pythonBin === null) {
            return null;
        }

        $helperScript = __DIR__ . DIRECTORY_SEPARATOR . 'tts_helper.py';
        if (!is_file($helperScript)) {
            return null;
        }

        // Write UTF-8 text to a temp file so Windows cmd.exe never mangles Uzbek/Russian characters
        $txtFile = $root . DIRECTORY_SEPARATOR . $hash . '.txt';
        file_put_contents($txtFile, $cleanText);

        // Use proc_open with array argv when possible (bypasses cmd.exe % expansion completely)
        $cmd = [
            $pythonBin,
            $helperScript,
            $voice,
            $rate,
            $txtFile,
            $mp3Path,
        ];

        $descriptors = [
            0 => ['pipe', 'r'],
            1 => ['pipe', 'w'],
            2 => ['pipe', 'w'],
        ];
        $proc = @proc_open($cmd, $descriptors, $pipes);
        $exitCode = -1;
        $errOut = '';

        if (is_resource($proc)) {
            fclose($pipes[0]);
            stream_set_blocking($pipes[1], false);
            stream_set_blocking($pipes[2], false);
            $deadline = microtime(true) + 8.0; // Hard 8s cap so TTS can never freeze bot.php
            $timedOut = false;
            while (true) {
                $status = proc_get_status($proc);
                $errOut .= (string) stream_get_contents($pipes[2]);
                stream_get_contents($pipes[1]);
                if (!$status['running']) {
                    $exitCode = (int) $status['exitcode'];
                    break;
                }
                if (microtime(true) >= $deadline) {
                    $timedOut = true;
                    @proc_terminate($proc);
                    break;
                }
                usleep(50000);
            }
            fclose($pipes[1]);
            fclose($pipes[2]);
            $closedCode = proc_close($proc);
            if ($exitCode < 0 && !$timedOut) {
                $exitCode = $closedCode;
            }
            if ($timedOut) {
                $errOut .= ' (TTS timed out after 8s)';
                $exitCode = 124;
            }
        }

        if (is_file($txtFile)) {
            @unlink($txtFile);
        }

        if ($exitCode !== 0 || !is_file($mp3Path) || filesize($mp3Path) < 512) {
            error_log('[DoriBot] Neural TTS failed (' . $exitCode . '): ' . trim($errOut));
            if (is_file($mp3Path)) {
                @unlink($mp3Path);
            }
            return null;
        }

        // Lightly prune old TTS cache files (~1% of generations) so disk never fills up under many users
        if (random_int(1, 100) === 1) {
            $this->pruneTtsCache($root);
        }

        return ['hash' => $hash, 'path' => $mp3Path, 'voice' => $voice, 'gender' => $isMale ? 'male' : 'female', 'cached' => false];
    }

    private function pruneTtsCache(string $dir, int $maxAgeSec = 604800, int $maxFiles = 300): void
    {
        $files = @glob($dir . DIRECTORY_SEPARATOR . '*.mp3') ?: [];
        if ($files === []) {
            return;
        }
        $now = time();
        $kept = [];
        foreach ($files as $file) {
            $mtime = @filemtime($file) ?: 0;
            if (($now - $mtime) > $maxAgeSec) {
                @unlink($file);
            } else {
                $kept[$file] = $mtime;
            }
        }
        if (count($kept) > $maxFiles) {
            asort($kept);
            $removeCount = count($kept) - $maxFiles;
            foreach (array_slice(array_keys($kept), 0, $removeCount) as $oldFile) {
                @unlink($oldFile);
            }
        }
    }

    private function findPythonBinary(): ?string
    {
        $envPy = trim(Env::get('PYTHON_BIN', ''));
        if ($envPy !== '' && is_file($envPy)) {
            return $envPy;
        }

        $candidates = [
            'C:\\Users\\Abdulvohid\\AppData\\Local\\Programs\\Python\\Python314\\python.exe',
            'C:\\Python314\\python.exe',
            'C:\\Python313\\python.exe',
            'C:\\Python312\\python.exe',
            '/opt/venv/bin/python',
            '/usr/bin/python3',
            '/usr/local/bin/python3',
        ];
        foreach ($candidates as $path) {
            if (is_file($path)) {
                return $path;
            }
        }

        return 'python3';
    }

    public function getActiveProvider(): string
    {
        $forced = strtolower(trim(Env::get('VOICE_PROVIDER', 'auto')));
        $hasTwilio = trim(Env::get('TWILIO_ACCOUNT_SID', '')) !== ''
            && trim(Env::get('TWILIO_AUTH_TOKEN', '')) !== ''
            && trim(Env::get('TWILIO_FROM_NUMBER', '')) !== '';
        $hasTelnyx = trim(Env::get('TELNYX_API_KEY', '')) !== ''
            && trim(Env::get('TELNYX_CONNECTION_ID', '')) !== ''
            && trim(Env::get('TELNYX_FROM_NUMBER', '')) !== '';
        $hasSip = trim(Env::get('SIP_GATEWAY_URL', '')) !== '';

        if ($forced === 'twilio' && $hasTwilio) {
            return 'twilio';
        }
        if ($forced === 'telnyx' && $hasTelnyx) {
            return 'telnyx';
        }
        if ($forced === 'sip_gateway' && $hasSip) {
            return 'sip_gateway';
        }
        if ($forced === 'dry_run') {
            return 'dry_run';
        }

        if ($hasTwilio) {
            return 'twilio';
        }
        if ($hasTelnyx) {
            return 'telnyx';
        }
        if ($hasSip) {
            return 'sip_gateway';
        }
        return 'dry_run';
    }

    public function signCallId(int $callId): string
    {
        $secret = trim(Env::get('VOICE_WEBHOOK_SECRET', ''));
        if ($secret === '' || $secret === 'change_this_voice_webhook_secret') {
            $secret = trim(Env::get('TELEGRAM_BOT_TOKEN', 'dori_voice_secret'));
        }
        return hash_hmac('sha256', 'call:' . $callId, $secret);
    }

    public function verifyCallSignature(int $callId, string $sig): bool
    {
        if ($callId <= 0 || $sig === '') {
            return false;
        }
        return hash_equals($this->signCallId($callId), $sig);
    }

    public function publicBaseUrl(): string
    {
        $url = rtrim(trim(Env::get('APP_PUBLIC_URL', '')), '/');
        if ($url !== '' && str_starts_with($url, 'http')) {
            return $url;
        }
        $miniApp = trim(Env::get('MINIAPP_URL', ''));
        if ($miniApp !== '' && str_starts_with($miniApp, 'https://')) {
            $parsed = parse_url($miniApp);
            if (is_array($parsed) && !empty($parsed['scheme']) && !empty($parsed['host'])) {
                return $parsed['scheme'] . '://' . $parsed['host'] . (!empty($parsed['port']) ? ':' . $parsed['port'] : '');
            }
        }
        return 'https://dori-907b.onrender.com';
    }

    /**
     * Ultra-fast non-blocking enqueue (< 0.5 ms). Safe to call from scheduler bursts for 100+ users.
     *
     * @param array<string, mixed> $user
     * @param array<int, array{title: string, dose_text?: string|null}> $items
     */
    public function queueCall(array $user, array $items, ?int $reminderLogId = null, int $delaySec = 0): ?int
    {
        $phone = preg_replace('/[^\d+]/', '', (string) ($user['phone'] ?? '')) ?? '';
        if (!preg_match('/^\+?\d{9,15}$/', $phone)) {
            return null;
        }
        if (!str_starts_with($phone, '+')) {
            $phone = strlen($phone) === 9 ? ('+998' . $phone) : ('+' . $phone);
        }

        // Prevent duplicate queued/dialing calls for the exact same reminder slot
        if ($reminderLogId !== null && $reminderLogId > 0) {
            $chk = $this->pdo->prepare(
                "SELECT id FROM call_logs WHERE reminder_log_id = :rlid AND status IN ('queued', 'dialing', 'answered', 'completed') LIMIT 1"
            );
            $chk->execute([':rlid' => $reminderLogId]);
            if ($chk->fetchColumn()) {
                return null;
            }
        }

        $rawLang = (string) ($user['lang'] ?? 'uz');
        $lang = in_array($rawLang, ['uz', 'ru', 'en'], true) ? $rawLang : 'uz';
        $fullName = trim((string) ($user['patient_name'] ?? ''));
        $script = $this->buildCallScript($fullName, $items, $lang);
        $provider = $this->getActiveProvider();
        $now = Support::nowUtc();
        $nextRetry = $delaySec > 0 ? gmdate('Y-m-d H:i:s', time() + $delaySec) : $now;

        $stmt = $this->pdo->prepare(
            'INSERT INTO call_logs (user_id, reminder_log_id, phone, script_text, provider, status, attempt_no, next_retry_at_utc, duration_sec, created_at_utc, updated_at_utc)
             VALUES (:uid, :rlid, :phone, :script, :provider, :status, 1, :next, 0, :created, :updated)'
        );
        $stmt->execute([
            ':uid' => (int) ($user['id'] ?? $user['user_id'] ?? 0),
            ':rlid' => $reminderLogId,
            ':phone' => $phone,
            ':script' => $script,
            ':provider' => $provider,
            ':status' => 'queued',
            ':next' => $nextRetry,
            ':created' => $now,
            ':updated' => $now,
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    /**
     * Atomically claims queued/retry-due calls and dispatches them concurrently via curl_multi.
     *
     * @return array{dialed: int, simulated: int, failed: int}
     */
    public function dispatchQueuedCallsParallel(int $batchSize = 20): array
    {
        $batchSize = max(1, min(50, $batchSize));
        $now = Support::nowUtc();
        $provider = $this->getActiveProvider();

        $sel = $this->pdo->prepare(
            "SELECT cl.*, u.patient_name, u.lang, u.voice_gender, u.timezone, u.quiet_start, u.quiet_end
             FROM call_logs cl
             INNER JOIN users u ON u.id = cl.user_id
             WHERE cl.status = 'queued'
               AND (cl.next_retry_at_utc IS NULL OR cl.next_retry_at_utc <= :now)
             ORDER BY cl.id ASC
             LIMIT :lim"
        );
        $sel->bindValue(':now', $now);
        $sel->bindValue(':lim', $batchSize, PDO::PARAM_INT);
        $sel->execute();
        $rows = $sel->fetchAll();

        if ($rows === []) {
            return ['dialed' => 0, 'simulated' => 0, 'failed' => 0];
        }

        $claim = $this->pdo->prepare(
            "UPDATE call_logs SET status = 'dialing', provider = :prov, updated_at_utc = :now WHERE id = :id AND status = 'queued'"
        );
        $updRes = $this->pdo->prepare(
            'UPDATE call_logs SET status = :st, provider_call_sid = :sid, audio_url = :aurl, error_text = :err, next_retry_at_utc = :nr, updated_at_utc = :now WHERE id = :id'
        );

        $claimed = [];
        foreach ($rows as $row) {
            $id = (int) $row['id'];
            $claim->execute([':prov' => $provider, ':now' => $now, ':id' => $id]);
            if ($claim->rowCount() > 0) {
                $claimed[$id] = $row;
            }
        }
        if ($claimed === []) {
            return ['dialed' => 0, 'simulated' => 0, 'failed' => 0];
        }

        $baseUrl = $this->publicBaseUrl();
        $freshTtsBudget = count($claimed) > 10 ? 0 : 4;
        $freshUsed = 0;
        $audioUrls = [];

        foreach ($claimed as $id => $row) {
            $lang = in_array((string) ($row['lang'] ?? 'uz'), ['uz', 'ru', 'en'], true) ? (string) $row['lang'] : 'uz';
            $pref = (string) ($row['voice_gender'] ?? 'auto');
            $gender = in_array($pref, ['male', 'female'], true) ? $pref : $this->detectGenderFromName((string) ($row['patient_name'] ?? ''));
            $allowFresh = $freshUsed < $freshTtsBudget;
            $audio = $this->synthesizeNeuralAudio((string) $row['script_text'], $lang, $gender, null, $allowFresh);
            if ($audio !== null) {
                $audioUrls[$id] = $baseUrl . '/api.php?route=tts/audio&id=' . $audio['hash'];
                if (empty($audio['cached'])) {
                    $freshUsed++;
                }
            } else {
                $audioUrls[$id] = null;
            }
        }

        // Safe simulation mode when no paid telephony provider is configured yet
        if ($provider === 'dry_run') {
            foreach ($claimed as $id => $row) {
                $updRes->execute([
                    ':st' => 'simulated',
                    ':sid' => 'DRY-' . $id,
                    ':aurl' => $audioUrls[$id],
                    ':err' => null,
                    ':nr' => null,
                    ':now' => Support::nowUtc(),
                    ':id' => $id,
                ]);
            }
            return ['dialed' => 0, 'simulated' => count($claimed), 'failed' => 0];
        }

        // Parallel outbound dispatch via curl_multi
        $mh = curl_multi_init();
        $handles = [];
        foreach ($claimed as $id => $row) {
            $sig = $this->signCallId($id);
            $twimlUrl = $baseUrl . '/api.php?route=voice/twiml&call_id=' . $id . '&sig=' . $sig;
            $statusUrl = $baseUrl . '/api.php?route=voice/status&call_id=' . $id . '&sig=' . $sig;
            $ch = $this->buildOutboundCallHandle($provider, (string) $row['phone'], $id, (string) $row['script_text'], $audioUrls[$id], $twimlUrl, $statusUrl);
            if ($ch === null) {
                $updRes->execute([
                    ':st' => 'failed',
                    ':sid' => null,
                    ':aurl' => $audioUrls[$id],
                    ':err' => 'Invalid provider config',
                    ':nr' => null,
                    ':now' => Support::nowUtc(),
                    ':id' => $id,
                ]);
                continue;
            }
            curl_multi_add_handle($mh, $ch);
            $handles[$id] = $ch;
        }

        $active = null;
        do {
            $st = curl_multi_exec($mh, $active);
            if ($active) {
                curl_multi_select($mh, 0.25);
            }
        } while ($active && $st === CURLM_OK);

        $dialed = 0;
        $failed = 0;
        foreach ($handles as $id => $ch) {
            $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $errno = curl_errno($ch);
            $errStr = curl_error($ch);
            $raw = (string) curl_multi_getcontent($ch);
            curl_multi_remove_handle($mh, $ch);
            curl_close($ch);

            if ($errno === 0 && $httpCode >= 200 && $httpCode < 300) {
                $dec = json_decode($raw, true);
                $sid = is_array($dec)
                    ? (string) ($dec['sid'] ?? $dec['data']['call_control_id'] ?? $dec['call_id'] ?? $dec['id'] ?? '')
                    : '';
                $updRes->execute([
                    ':st' => 'ringing',
                    ':sid' => $sid !== '' ? mb_substr($sid, 0, 120) : null,
                    ':aurl' => $audioUrls[$id],
                    ':err' => null,
                    ':nr' => null,
                    ':now' => Support::nowUtc(),
                    ':id' => $id,
                ]);
                $dialed++;
            } else {
                $msg = $errno !== 0 ? ('cURL: ' . $errStr) : ('HTTP ' . $httpCode . ': ' . mb_substr($raw, 0, 180));
                $attempt = (int) ($claimed[$id]['attempt_no'] ?? 1);
                $retry = $attempt < 3 ? gmdate('Y-m-d H:i:s', time() + 300) : null;
                $updRes->execute([
                    ':st' => $retry !== null ? 'queued' : 'failed',
                    ':sid' => null,
                    ':aurl' => $audioUrls[$id],
                    ':err' => mb_substr($msg, 0, 250),
                    ':nr' => $retry,
                    ':now' => Support::nowUtc(),
                    ':id' => $id,
                ]);
                if ($retry !== null) {
                    $this->pdo->prepare('UPDATE call_logs SET attempt_no = attempt_no + 1 WHERE id = :id')->execute([':id' => $id]);
                }
                $failed++;
            }
        }
        curl_multi_close($mh);

        return ['dialed' => $dialed, 'simulated' => 0, 'failed' => $failed];
    }

    /**
     * @return \CurlHandle|null
     */
    private function buildOutboundCallHandle(
        string $provider,
        string $toPhone,
        int $callId,
        string $script,
        ?string $audioUrl,
        string $twimlUrl,
        string $statusUrl
    ) {
        if ($provider === 'twilio') {
            $sid = trim(Env::get('TWILIO_ACCOUNT_SID', ''));
            $token = trim(Env::get('TWILIO_AUTH_TOKEN', ''));
            $from = trim(Env::get('TWILIO_FROM_NUMBER', ''));
            if ($sid === '' || $token === '' || $from === '') {
                return null;
            }
            $ch = curl_init("https://api.twilio.com/2010-04-01/Accounts/{$sid}/Calls.json");
            if ($ch === false) {
                return null;
            }
            curl_setopt_array($ch, [
                CURLOPT_POST => true,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_USERPWD => $sid . ':' . $token,
                CURLOPT_POSTFIELDS => http_build_query([
                    'To' => $toPhone,
                    'From' => $from,
                    'Url' => $twimlUrl,
                    'Method' => 'POST',
                    'StatusCallback' => $statusUrl,
                    'StatusCallbackMethod' => 'POST',
                    'StatusCallbackEvent' => 'initiated ringing answered completed',
                    'Timeout' => 25,
                ]),
                CURLOPT_CONNECTTIMEOUT => 5,
                CURLOPT_TIMEOUT => 12,
            ]);
            return $ch;
        }

        if ($provider === 'telnyx') {
            $apiKey = trim(Env::get('TELNYX_API_KEY', ''));
            $connId = trim(Env::get('TELNYX_CONNECTION_ID', ''));
            $from = trim(Env::get('TELNYX_FROM_NUMBER', ''));
            if ($apiKey === '' || $connId === '' || $from === '') {
                return null;
            }
            $ch = curl_init('https://api.telnyx.com/v2/calls');
            if ($ch === false) {
                return null;
            }
            $body = json_encode([
                'connection_id' => $connId,
                'to' => $toPhone,
                'from' => $from,
                'webhook_url' => $statusUrl,
                'client_state' => base64_encode(json_encode(['call_id' => $callId, 'audio_url' => $audioUrl, 'script' => $script]) ?: '{}'),
                'timeout_secs' => 25,
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            curl_setopt_array($ch, [
                CURLOPT_POST => true,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . $apiKey, 'Content-Type: application/json'],
                CURLOPT_POSTFIELDS => $body ?: '{}',
                CURLOPT_CONNECTTIMEOUT => 5,
                CURLOPT_TIMEOUT => 12,
            ]);
            return $ch;
        }

        if ($provider === 'sip_gateway') {
            $gwUrl = trim(Env::get('SIP_GATEWAY_URL', ''));
            $apiKey = trim(Env::get('SIP_API_KEY', ''));
            if ($gwUrl === '') {
                return null;
            }
            $ch = curl_init($gwUrl);
            if ($ch === false) {
                return null;
            }
            $headers = ['Content-Type: application/json'];
            if ($apiKey !== '') {
                $headers[] = 'Authorization: Bearer ' . $apiKey;
            }
            $body = json_encode([
                'call_id' => $callId,
                'to' => $toPhone,
                'script' => $script,
                'audio_url' => $audioUrl,
                'twiml_url' => $twimlUrl,
                'callback_url' => $statusUrl,
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            curl_setopt_array($ch, [
                CURLOPT_POST => true,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_HTTPHEADER => $headers,
                CURLOPT_POSTFIELDS => $body ?: '{}',
                CURLOPT_CONNECTTIMEOUT => 5,
                CURLOPT_TIMEOUT => 12,
            ]);
            return $ch;
        }

        return null;
    }

    public function buildTwiml(int $callId, string $sig): string
    {
        $stmt = $this->pdo->prepare('SELECT cl.*, u.lang FROM call_logs cl LEFT JOIN users u ON u.id = cl.user_id WHERE cl.id = :id');
        $stmt->execute([':id' => $callId]);
        $call = $stmt->fetch();
        if (!$call) {
            return '<?xml version="1.0" encoding="UTF-8"?><Response><Hangup/></Response>';
        }

        $lang = (string) ($call['lang'] ?? 'uz');
        $baseUrl = $this->publicBaseUrl();
        $dtmfUrl = htmlspecialchars($baseUrl . '/api.php?route=voice/dtmf&call_id=' . $callId . '&sig=' . $sig, ENT_XML1 | ENT_QUOTES, 'UTF-8');
        $scriptXml = htmlspecialchars((string) $call['script_text'], ENT_XML1 | ENT_QUOTES, 'UTF-8');
        $audioUrl = trim((string) ($call['audio_url'] ?? ''));

        $mediaXml = $audioUrl !== ''
            ? '<Play>' . htmlspecialchars($audioUrl, ENT_XML1 | ENT_QUOTES, 'UTF-8') . '</Play>'
            : sprintf(
                '<Say language="%s">%s</Say>',
                $lang === 'ru' ? 'ru-RU' : ($lang === 'en' ? 'en-US' : 'en-US'),
                $scriptXml
            );

        $promptHint = match ($lang) {
            'ru' => 'Нажмите 1 если выпили лекарство, или 2 чтобы напомнить позже.',
            'en' => 'Press 1 if you took your medicine, or press 2 to snooze 10 minutes.',
            default => 'If you took your medicine press 1, or press 2 for a reminder in 10 minutes.',
        };
        $promptXml = '<Say language="' . ($lang === 'ru' ? 'ru-RU' : 'en-US') . '">' . htmlspecialchars($promptHint, ENT_XML1 | ENT_QUOTES, 'UTF-8') . '</Say>';

        return '<?xml version="1.0" encoding="UTF-8"?>'
            . '<Response>'
            . '<Gather numDigits="1" timeout="6" method="POST" action="' . $dtmfUrl . '">'
            . $mediaXml
            . $promptXml
            . '</Gather>'
            . '<Hangup/>'
            . '</Response>';
    }

    public function handleDtmf(int $callId, string $digit): string
    {
        $stmt = $this->pdo->prepare('SELECT cl.*, u.lang FROM call_logs cl LEFT JOIN users u ON u.id = cl.user_id WHERE cl.id = :id');
        $stmt->execute([':id' => $callId]);
        $call = $stmt->fetch();
        if (!$call) {
            return '<?xml version="1.0" encoding="UTF-8"?><Response><Hangup/></Response>';
        }
        $lang = (string) ($call['lang'] ?? 'uz');
        $now = Support::nowUtc();
        $rlid = !empty($call['reminder_log_id']) ? (int) $call['reminder_log_id'] : 0;

        if ($digit === '1' && $rlid > 0) {
            $upd = $this->pdo->prepare(
                "UPDATE reminder_logs SET status = 'taken', next_retry_at_utc = NULL, confirmed_at_utc = :confirmed, updated_at_utc = :updated
                 WHERE id = :id AND status <> 'taken'"
            );
            $upd->execute([':confirmed' => $now, ':updated' => $now, ':id' => $rlid]);
            if ($upd->rowCount() > 0) {
                $rStmt = $this->pdo->prepare('SELECT user_id, medications_snapshot FROM reminder_logs WHERE id = :id');
                $rStmt->execute([':id' => $rlid]);
                $rl = $rStmt->fetch();
                if ($rl) {
                    $snap = json_decode((string) $rl['medications_snapshot'], true);
                    Support::decrementStockFromSnapshot($this->pdo, (int) $rl['user_id'], is_array($snap) ? $snap : []);
                }
            }
            $this->pdo->prepare("UPDATE call_logs SET status = 'completed', updated_at_utc = :now WHERE id = :id")
                ->execute([':now' => $now, ':id' => $callId]);
            $msg = $lang === 'ru' ? 'Отлично! Отмечено как принято. Будьте здоровы!' : 'Great! Marked as taken. Stay healthy!';
        } elseif ($digit === '2' && $rlid > 0) {
            $next = gmdate('Y-m-d H:i:s', time() + 600);
            $this->pdo->prepare(
                "UPDATE reminder_logs SET status = 'snoozed', snooze_count = snooze_count + 1, next_retry_at_utc = :nr, updated_at_utc = :now
                 WHERE id = :id AND status <> 'taken'"
            )->execute([':nr' => $next, ':now' => $now, ':id' => $rlid]);
            $msg = $lang === 'ru' ? 'Хорошо, напомню через 10 минут.' : 'Okay, I will remind you again in 10 minutes.';
        } else {
            $msg = $lang === 'ru' ? 'Спасибо, до свидания.' : 'Thank you, stay well.';
        }

        return '<?xml version="1.0" encoding="UTF-8"?><Response><Say language="'
            . ($lang === 'ru' ? 'ru-RU' : 'en-US') . '">'
            . htmlspecialchars($msg, ENT_XML1 | ENT_QUOTES, 'UTF-8')
            . '</Say><Hangup/></Response>';
    }

    public function handleStatusCallback(int $callId, string $providerStatus, int $durationSec = 0, string $error = ''): void
    {
        $stmt = $this->pdo->prepare(
            'SELECT cl.*, u.timezone, u.quiet_start, u.quiet_end FROM call_logs cl INNER JOIN users u ON u.id = cl.user_id WHERE cl.id = :id'
        );
        $stmt->execute([':id' => $callId]);
        $call = $stmt->fetch();
        if (!$call) {
            return;
        }

        $st = strtolower(trim($providerStatus));
        $normalized = match ($st) {
            'queued', 'initiated' => 'queued',
            'ringing' => 'ringing',
            'in-progress', 'answered', 'call.answered' => 'answered',
            'completed', 'call.hangup' => 'completed',
            'busy' => 'busy',
            'no-answer', 'no_answer' => 'no_answer',
            'canceled', 'cancelled' => 'canceled',
            'failed' => 'failed',
            default => mb_substr($st, 0, 24),
        };

        $now = Support::nowUtc();
        $attempt = (int) ($call['attempt_no'] ?? 1);
        $retryDue = null;

        // Auto-retry busy / no-answer / failed calls up to 3 times (unless in quiet hours)
        if (in_array($normalized, ['busy', 'no_answer', 'failed'], true) && $attempt < 3) {
            $localHm = Support::userLocalNow((string) ($call['timezone'] ?? 'Asia/Tashkent'))->format('H:i');
            if (!TelegramAuth::isInQuietHours($localHm, $call['quiet_start'] ?? null, $call['quiet_end'] ?? null)) {
                $normalized = 'queued';
                $retryDue = gmdate('Y-m-d H:i:s', time() + 300);
                $attempt++;
            }
        }

        $durVal = max(0, $durationSec);
        $this->pdo->prepare(
            'UPDATE call_logs SET status = :st, attempt_no = :att, next_retry_at_utc = :nr, duration_sec = CASE WHEN :dur1 > 0 THEN :dur2 ELSE duration_sec END, error_text = :err, updated_at_utc = :now WHERE id = :id'
        )->execute([
            ':st' => $normalized,
            ':att' => $attempt,
            ':nr' => $retryDue,
            ':dur1' => $durVal,
            ':dur2' => $durVal,
            ':err' => $error !== '' ? mb_substr($error, 0, 250) : null,
            ':now' => $now,
            ':id' => $callId,
        ]);
    }

    /**
     * Records an AI call attempt (and dispatches to external SIP gateway when configured).
     *
     * @param array<string, mixed> $user
     * @param array<int, array{title: string, dose_text?: string|null}> $items
     * @return array{call_id: int, script: string, provider: string, phone: ?string, lang: string, status: string}
     */
    public function triggerCall(array $user, array $items, ?int $reminderLogId = null, int $durationSec = 12): array
    {
        $rawLang = (string) ($user['lang'] ?? 'uz');
        $lang = in_array($rawLang, ['uz', 'ru', 'en'], true) ? $rawLang : 'uz';
        $fullName = trim((string) ($user['patient_name'] ?? ''));
        if ($fullName === '') {
            $fullName = trim(((string) ($user['first_name'] ?? '')) . ' ' . ((string) ($user['last_name'] ?? '')));
        }

        $script = $this->buildCallScript($fullName, $items, $lang);
        $provider = $this->getActiveProvider();
        $phone = !empty($user['phone']) ? (string) $user['phone'] : null;
        $status = $provider === 'dry_run' ? 'simulated' : 'queued';

        $preferredGender = (string) ($user['voice_gender'] ?? 'auto');
        $resolvedGender = in_array($preferredGender, ['male', 'female'], true)
            ? $preferredGender
            : $this->detectGenderFromName($fullName);

        $audio = $this->synthesizeNeuralAudio($script, $lang, $resolvedGender);
        $audioUrl = $audio !== null ? ('api.php?route=tts/audio&id=' . $audio['hash']) : null;
        $voiceName = $audio['voice'] ?? null;
        if ($audio !== null && $provider === 'dry_run') {
            $provider = 'neural_tts';
        }

        $now = Support::nowUtc();
        $stmt = $this->pdo->prepare(
            'INSERT INTO call_logs (user_id, reminder_log_id, phone, script_text, provider, status, attempt_no, next_retry_at_utc, audio_url, duration_sec, created_at_utc, updated_at_utc)
             VALUES (:uid, :rlid, :phone, :script, :provider, :status, 1, :nr, :aurl, :dur, :created, :updated)'
        );
        $stmt->execute([
            ':uid' => (int) $user['id'],
            ':rlid' => $reminderLogId,
            ':phone' => $phone,
            ':script' => $script,
            ':provider' => $provider,
            ':status' => $status,
            ':nr' => $status === 'queued' ? $now : null,
            ':aurl' => $audioUrl !== null ? ($this->publicBaseUrl() . '/' . $audioUrl) : null,
            ':dur' => max(0, $durationSec),
            ':created' => $now,
            ':updated' => $now,
        ]);

        return [
            'call_id' => (int) $this->pdo->lastInsertId(),
            'script' => $script,
            'provider' => $provider,
            'phone' => $phone,
            'lang' => $lang,
            'gender' => $resolvedGender,
            'status' => $status,
            'voice' => $voiceName,
            'audio_url' => $audioUrl,
        ];
    }
}
