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
        $sipHost = trim(Env::get('SIP_GATEWAY_URL', ''));
        $ttsKey = trim(Env::get('UZBEKVOICE_API_KEY', ''));
        if ($sipHost !== '' && $ttsKey !== '') {
            return 'sip_uzbekvoice';
        }
        return 'preview_tts';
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
        $status = $provider === 'preview_tts' ? 'simulated' : 'queued';

        $preferredGender = (string) ($user['voice_gender'] ?? 'auto');
        $resolvedGender = in_array($preferredGender, ['male', 'female'], true)
            ? $preferredGender
            : $this->detectGenderFromName($fullName);

        $audio = $this->synthesizeNeuralAudio($script, $lang, $resolvedGender);
        $audioUrl = $audio !== null ? ('api.php?route=tts/audio&id=' . $audio['hash']) : null;
        $voiceName = $audio['voice'] ?? null;
        if ($audio !== null && $provider === 'preview_tts') {
            $provider = 'neural_tts';
        }

        $stmt = $this->pdo->prepare(
            'INSERT INTO call_logs (user_id, reminder_log_id, phone, script_text, provider, status, duration_sec, created_at_utc)
             VALUES (:uid, :rlid, :phone, :script, :provider, :status, :dur, :now)'
        );
        $stmt->execute([
            ':uid' => (int) $user['id'],
            ':rlid' => $reminderLogId,
            ':phone' => $phone,
            ':script' => $script,
            ':provider' => $provider,
            ':status' => $status,
            ':dur' => max(0, $durationSec),
            ':now' => Support::nowUtc(),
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
