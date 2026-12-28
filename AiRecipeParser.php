<?php

declare(strict_types=1);

namespace DoriBot;

use RuntimeException;
use Throwable;

/**
 * Extracts structured medication recipes and reminder intents from Uzbek/Russian speech or text.
 */
final class AiRecipeParser
{
    /**
     * @return array{
     *   language: string,
     *   intent: string,
     *   reminder_action: ?string,
     *   patient_name: ?string,
     *   medications: array<int, array{title: string, dose_text: string, weekdays: array<int, int>, times: array<int, string>}>,
     *   provider: string
     * }
     */
    public function parse(string $transcript, string $fallbackLang = 'uz', bool $hasPendingReminder = false): array
    {
        $clean = trim($transcript);
        $detectedLang = Support::detectLanguage($clean, $fallbackLang);

        // Fast deterministic check for short voice confirmations/SOS (skip when text looks like a medicine schedule)
        $quickAction = $this->detectQuickReminderAction($clean);
        $looksLikeSchedule = preg_match('/\b\d{1,2}[:.]\d{2}\b|\b(?:dush|sesh|seysh|chorsh|paysh|juma|shanb|yaksh|har\s+kuni|soat|ertalab|kechqurun|tabletka|kapsula|dona|ovqatdan|nonushtadan|понед|вторн|сред|четв|пятн|субб|воскр|каждый|утром|вечером|таблетк|штук|после\s+еды|до\s+еды|monday|tuesday|wednesday|thursday|friday|saturday|sunday|daily|every\s+day|tablet|pill)\b/ui', $clean) === 1;
        if ($quickAction !== null && !$looksLikeSchedule && ($hasPendingReminder || mb_strlen($clean, 'UTF-8') <= 35)) {
            return [
                'language' => $detectedLang,
                'intent' => 'reminder_reply',
                'reminder_action' => $quickAction,
                'patient_name' => null,
                'medications' => [],
                'provider' => 'rules',
            ];
        }

        $preferred = strtolower(Env::get('AI_PROVIDER', 'auto'));
        $chain = match ($preferred) {
            'openai' => ['openai', 'gemini'],
            'gemini' => ['gemini', 'openai'],
            default => ['gemini', 'openai'],
        };

        foreach ($chain as $provider) {
            try {
                $rawJson = match ($provider) {
                    'gemini' => $this->geminiKey() !== '' ? $this->callGemini($clean, $detectedLang) : null,
                    'openai' => $this->openAiKey() !== '' ? $this->callOpenAi($clean, $detectedLang) : null,
                    default => null,
                };
                if ($rawJson !== null) {
                    $normalized = $this->normalizeAiResult($rawJson, $detectedLang, $provider);
                    if ($normalized['intent'] !== 'unknown' || $normalized['medications'] !== []) {
                        return $normalized;
                    }
                }
            } catch (Throwable $e) {
                error_log('[DoriBot] AI parser (' . $provider . ') fallback: ' . $e->getMessage());
            }
        }

        return $this->parseLocally($clean, $detectedLang);
    }

    public function hasLlmConfigured(): bool
    {
        return $this->geminiKey() !== '' || $this->openAiKey() !== '';
    }

    public function detectQuickReminderAction(string $text): ?string
    {
        $lower = mb_strtolower(trim($text), 'UTF-8');
        $lower = str_replace(["'", '‘', '’', 'ʻ', 'ʼ'], "'", $lower);

        $sosKeywords = [
            'yordam', 'yomon his qilyapman', 'yomonman', 'kasalman', 'tez yordam', 'mazam yo',
            'помогите', 'плохо', 'скорую', 'мне плохо', 'больно',
        ];
        foreach ($sosKeywords as $kw) {
            if (preg_match('/(?:^|[^\p{L}])' . preg_quote($kw, '/') . '(?:[^\p{L}]|$)/ui', $lower)) {
                return 'sos';
            }
        }

        $skipKeywords = [
            'ichmayman', 'ichmadim', "yo'q", 'tugagan', 'kerakmas',
            'не буду', 'не пил', 'не пила', 'нет', 'закончилось',
        ];
        foreach ($skipKeywords as $kw) {
            if (preg_match('/(?:^|[^\p{L}])' . preg_quote($kw, '/') . '(?:[^\p{L}]|$)/ui', $lower)) {
                return 'skip';
            }
        }

        $snoozeKeywords = [
            'keyinroq', 'keyin', 'hozir emas', 'birozdan', '10 daqiqa',
            'позже', 'потом', 'не сейчас', 'через 10',
        ];
        foreach ($snoozeKeywords as $kw) {
            if (preg_match('/(?:^|[^\p{L}])' . preg_quote($kw, '/') . '(?:[^\p{L}]|$)/ui', $lower)) {
                return 'snooze';
            }
        }

        $takenKeywords = [
            'ichdim', "ichib bo'ldim", "bo'ldi", 'rahmat', 'ha', 'qabul qildim',
            'выпил', 'выпила', 'принял', 'приняла', 'готово', 'да', 'спасибо',
        ];
        foreach ($takenKeywords as $kw) {
            if (preg_match('/(?:^|[^\p{L}])' . preg_quote($kw, '/') . '(?:[^\p{L}]|$)/ui', $lower)) {
                return 'taken';
            }
        }

        return null;
    }

    private function buildSystemPrompt(): string
    {
        return <<<'PROMPT'
You are a structured medication-schedule parser for an Uzbek & Russian medicine reminder Telegram bot ("Dori Vaqti").
Analyze the user's message and return ONLY valid JSON with this exact schema:
{
  "language": "uz" | "ru",
  "intent": "add_medications" | "reminder_reply" | "unknown",
  "reminder_action": "taken" | "snooze" | "skip" | "sos" | null,
  "patient_name": string | null,
  "medications": [
    {
      "title": string,
      "dose_text": string,
      "weekdays": [1..7],
      "times": ["HH:MM"]
    }
  ]
}
Rules:
1. "language": "ru" if the user spoke/wrote in Russian, "uz" if Uzbek.
2. Weekdays use ISO numbers: 1=Mon(Dushanba/Пн), 2=Tue(Seshanba/Вт), 3=Wed(Chorshanba/Ср), 4=Thu(Payshanba/Чт), 5=Fri(Juma/Пт), 6=Sat(Shanba/Сб), 7=Sun(Yakshanba/Вс).
3. If the user says "har kuni" / "каждый день" or does not restrict days, use [1,2,3,4,5,6,7]. If "ish kunlari" / "будни", use [1,2,3,4,5].
4. Convert spoken times to 24-hour "HH:MM": "ertalab 9 da" / "утром в 9" -> "09:00"; "tushda 1 da" / "днем в час" -> "13:00"; "kechqurun 9 da" / "вечером в 9" -> "21:00"; "kechasi 10 da" -> "22:00".
5. Keep "title" and "dose_text" in the user's language (e.g., "1 ta tabletka, ovqatdan keyin" or "1 таблетка после еды").
6. If the user assigns different medicines to different weekdays (e.g., "Seshanba Kardiomagnil, chorshanba Paratsetamol"), return SEPARATE objects in "medications" — one per weekday group.
7. Include "stock_count" (integer or null) if the user mentions total pills/quantity (e.g., "30 dona", "20 штук", "30 pills").
8. Do not give medical advice or alter dosages; extract only what the user stated.
PROMPT;
    }

    /**
     * @return array<string, mixed>
     */
    private function callGemini(string $transcript, string $langHint): array
    {
        $model = Env::get('GEMINI_MODEL', 'gemini-2.5-flash');
        $url = sprintf(
            'https://generativelanguage.googleapis.com/v1beta/models/%s:generateContent?key=%s',
            rawurlencode($model),
            rawurlencode($this->geminiKey())
        );

        $body = json_encode([
            'systemInstruction' => [
                'parts' => [['text' => $this->buildSystemPrompt()]],
            ],
            'contents' => [
                [
                    'parts' => [
                        ['text' => "Language hint: {$langHint}\nUser message: {$transcript}"],
                    ],
                ],
            ],
            'generationConfig' => [
                'temperature' => 0.1,
                'responseMimeType' => 'application/json',
            ],
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        $decoded = $this->postJson($url, [], (string) $body);
        $jsonText = (string) ($decoded['candidates'][0]['content']['parts'][0]['text'] ?? '');
        return $this->decodeJsonObject($jsonText);
    }

    /**
     * @return array<string, mixed>
     */
    private function callOpenAi(string $transcript, string $langHint): array
    {
        $model = Env::get('OPENAI_MODEL', 'gpt-4o-mini');
        $body = json_encode([
            'model' => $model,
            'temperature' => 0.1,
            'response_format' => ['type' => 'json_object'],
            'messages' => [
                ['role' => 'system', 'content' => $this->buildSystemPrompt()],
                ['role' => 'user', 'content' => "Language hint: {$langHint}\nUser message: {$transcript}"],
            ],
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        $decoded = $this->postJson(
            'https://api.openai.com/v1/chat/completions',
            ['Authorization: Bearer ' . $this->openAiKey()],
            (string) $body
        );

        $jsonText = (string) ($decoded['choices'][0]['message']['content'] ?? '');
        return $this->decodeJsonObject($jsonText);
    }

    /**
     * @return array<string, mixed>
     */
    private function decodeJsonObject(string $raw): array
    {
        $trimmed = trim($raw);
        if (str_starts_with($trimmed, '```')) {
            $trimmed = preg_replace('/^```(?:json)?\s*|\s*```$/s', '', $trimmed) ?? $trimmed;
        }
        $parsed = json_decode($trimmed, true);
        if (!is_array($parsed)) {
            throw new RuntimeException('AI returned non-JSON payload');
        }
        return $parsed;
    }

    /**
     * @param array<string, mixed> $raw
     * @return array{
     *   language: string,
     *   intent: string,
     *   reminder_action: ?string,
     *   patient_name: ?string,
     *   medications: array<int, array{title: string, dose_text: string, weekdays: array<int, int>, times: array<int, string>}>,
     *   provider: string
     * }
     */
    private function normalizeAiResult(array $raw, string $fallbackLang, string $provider): array
    {
        $lang = (($raw['language'] ?? $fallbackLang) === 'ru') ? 'ru' : 'uz';
        $intent = in_array($raw['intent'] ?? '', ['add_medications', 'reminder_reply', 'unknown'], true)
            ? (string) $raw['intent']
            : 'unknown';

        $action = in_array($raw['reminder_action'] ?? null, ['taken', 'snooze', 'skip', 'sos'], true)
            ? (string) $raw['reminder_action']
            : null;

        $patientName = is_string($raw['patient_name'] ?? null) && trim($raw['patient_name']) !== ''
            ? trim($raw['patient_name'])
            : null;

        $meds = [];
        if (is_array($raw['medications'] ?? null)) {
            foreach ($raw['medications'] as $item) {
                if (!is_array($item)) {
                    continue;
                }
                $title = trim((string) ($item['title'] ?? ''));
                if ($title === '') {
                    continue;
                }
                $dose = trim((string) ($item['dose_text'] ?? ''));
                $days = Support::normalizeWeekdays(is_array($item['weekdays'] ?? null) ? $item['weekdays'] : []);
                if ($days === []) {
                    $days = [1, 2, 3, 4, 5, 6, 7];
                }

                $times = [];
                if (is_array($item['times'] ?? null)) {
                    foreach ($item['times'] as $t) {
                        foreach (Support::parseTimesInput((string) $t) as $validTime) {
                            $times[$validTime] = $validTime;
                        }
                    }
                }
                $timesList = array_values($times);
                sort($timesList);

                $meds[] = [
                    'title' => $title,
                    'dose_text' => $dose,
                    'weekdays' => $days,
                    'times' => $timesList,
                ];
            }
        }

        if ($meds !== [] && $intent === 'unknown') {
            $intent = 'add_medications';
        }

        return [
            'language' => $lang,
            'intent' => $intent,
            'reminder_action' => $action,
            'patient_name' => $patientName,
            'medications' => $meds,
            'provider' => $provider,
        ];
    }

    /**
     * Deterministic fallback parser for Uzbek and Russian when no LLM key is configured.
     *
     * @return array{
     *   language: string,
     *   intent: string,
     *   reminder_action: ?string,
     *   patient_name: ?string,
     *   medications: array<int, array{title: string, dose_text: string, weekdays: array<int, int>, times: array<int, string>}>,
     *   provider: string
     * }
     */
    private function parseLocally(string $text, string $lang): array
    {
        $clauses = $this->splitScheduleClauses($text);
        $meds = [];
        $sharedStock = null;

        if (count($clauses) > 1) {
            foreach ($clauses as $clause) {
                $item = $this->parseSingleMedicationClause($clause);
                if ($item !== null) {
                    $meds[] = $item;
                }
            }
        }

        if ($meds === []) {
            $single = $this->parseSingleMedicationClause($text);
            if ($single !== null) {
                $meds[] = $single;
            }
        }

        return [
            'language' => $lang,
            'intent' => $meds !== [] ? 'add_medications' : 'unknown',
            'reminder_action' => null,
            'patient_name' => null,
            'medications' => $meds,
            'provider' => 'local',
        ];
    }

    /**
     * Parses a single medication clause into a structured schedule item.
     *
     * @return array{title: string, dose_text: string, weekdays: array<int, int>, times: array<int, string>, stock_count: ?int}|null
     */
    private function parseSingleMedicationClause(string $text): ?array
    {
        $text = MedicineDictionary::replaceKnownMishearingsInText($text);
        $normalizedText = $this->normalizeSpokenNumbers($text);
        $lower = mb_strtolower($normalizedText, 'UTF-8');
        $lower = str_replace(["'", '‘', '’', 'ʻ', 'ʼ'], "'", $lower);

        $days = $this->extractDaysLocally($lower);
        $times = $this->extractTimesLocally($lower);
        $stockCount = $this->extractStockCountLocally($lower);
        $courseDays = $this->extractCourseDaysLocally($lower);
        $dose = $this->extractDoseLocally($normalizedText);
        $rawTitle = $this->extractTitleLocally($normalizedText);

        if ($rawTitle === '') {
            return null;
        }

        $fixed = MedicineDictionary::correctTitle($rawTitle);
        $suggestions = $fixed['corrected_from'] === null
            ? MedicineDictionary::suggest($fixed['title'], 3)
            : [];

        return [
            'title' => $fixed['title'],
            'corrected_from' => $fixed['corrected_from'],
            'suggestions' => $suggestions,
            'dose_text' => $dose,
            'weekdays' => $days !== [] ? $days : [1, 2, 3, 4, 5, 6, 7],
            'times' => $times,
            'stock_count' => $stockCount,
            'course_days' => $courseDays,
        ];
    }

    /**
     * Splits multi-day schedules like:
     * "Seshanba Kardiomagnil 09:00, chorshanba Paratsetamol 20:00"
     * or "seyshanba kardiomagnil chorshanba paratsetamol"
     * while keeping single-med phrases like "Kardiomagnil, dushanba va juma 09:00, 30 dona" intact.
     *
     * @return array<int, string>
     */
    private function splitScheduleClauses(string $text): array
    {
        $normalized = $this->normalizeSpokenNumbers(MedicineDictionary::replaceKnownMishearingsInText(trim($text)));
        if ($normalized === '') {
            return [];
        }

        // Weekday regex covering Uzbek (+ common STT typos like "chorshancha", "seyshanba"), Russian, and English
        $dayToken = '(?:dush(?:an|am|anc)h?[ae]?|dush[ae]?nb[ae]|se(?:y|w)?sh(?:an|am|en|anc)h?[ae]?|se(?:y|w)?sh[ae]?nb[ae]|ch?orsh(?:an|am|anc)h?[ae]?|ch?orsh[ae]?nb[ae]|p[ae]ysh(?:an|am|anc)h?[ae]?|p[ae]ysh[ae]?nb[ae]|jum+a|yaksh(?:an|am|anc)h?[ae]?|yaksh[ae]?nb[ae]|sh(?:an|am|anc)h?[ae]|sh[ae]?nb[ae]|понедельник|вторник|сред[ау]|четверг|пятниц[ау]|суббот[ау]|воскресень?е|monday|tuesday|wednesday|thursday|friday|saturday|sunday)';

        // Step 1: split on explicit delimiters (semicolon, newline, non-decimal dot, comma)
        $parts = preg_split('/(?:\s*[;\n]\s*|(?<!\d)\.(?!\d)\s+|,\s*)/u', $normalized) ?: [$normalized];
        $parts = array_values(array_filter(array_map('trim', $parts), static fn (string $p): bool => $p !== ''));

        // Merge delimiter chunks that don't introduce a new weekday-anchored medication
        $merged = [];
        foreach ($parts as $part) {
            $partLower = mb_strtolower($part, 'UTF-8');
            $partHasDay = $this->extractDaysLocally($partLower) !== [];
            $partTitle = $this->extractTitleLocally($part);

            if ($merged === []) {
                $merged[] = $part;
                continue;
            }

            $prev = $merged[count($merged) - 1];
            $prevLower = mb_strtolower($prev, 'UTF-8');
            $prevHasDay = $this->extractDaysLocally($prevLower) !== [];
            $prevTitle = $this->extractTitleLocally($prev);

            // Start a new clause only if BOTH sides represent a weekday+medicine (or separate medicines with explicit days)
            if ($partHasDay && $partTitle !== '' && $prevTitle !== '' && ($prevHasDay || $this->extractTimesLocally($prevLower) !== [])) {
                $merged[] = $part;
            } else {
                $merged[count($merged) - 1] = $prev . ', ' . $part;
            }
        }

        // Step 2: within each chunk, split run-on multi-day phrases with NO commas:
        // e.g. "seyshanba kardiomagnil chorshanba paratsetamol"
        // (do NOT split "dushanba va juma Kardiomagnil"!)
        $final = [];
        foreach ($merged as $chunk) {
            $subChunks = $this->splitRunOnWeekdayClause($chunk, $dayToken);
            foreach ($subChunks as $sc) {
                $final[] = $sc;
            }
        }

        return count($final) > 1 ? $final : [$normalized];
    }

    /**
     * @return array<int, string>
     */
    private function splitRunOnWeekdayClause(string $chunk, string $dayToken): array
    {
        $pattern = '/(?:^|[^\p{L}])((?:(?:в|во|on)\s+)?' . $dayToken . '(?:[^\p{L}]|$))/ui';
        if (!preg_match_all($pattern, $chunk, $matches, PREG_OFFSET_CAPTURE)) {
            return [$chunk];
        }

        $hits = $matches[1];
        if (count($hits) < 2) {
            return [$chunk];
        }

        // Find split points where there is a real medication word (not just "va"/"и"/"and"/"kuni") before the next day
        $splitOffsets = [];
        for ($i = 1; $i < count($hits); $i++) {
            $prevEnd = $hits[$i - 1][1] + strlen($hits[$i - 1][0]);
            $currStart = $hits[$i][1];
            if ($currStart <= $prevEnd) {
                continue;
            }
            $between = trim(substr($chunk, $prevEnd, $currStart - $prevEnd));
            $betweenLower = mb_strtolower($between, 'UTF-8');
            // Skip simple conjunctions between multiple days for the same medicine
            if (preg_match('/^(?:kuni|kunlari|va|hamda|yoki|bilan|и|или|and|or|\s|,)+$/u', $betweenLower)) {
                continue;
            }
            if ($this->extractTitleLocally($between) !== '') {
                $splitOffsets[] = $currStart;
            }
        }

        if ($splitOffsets === []) {
            return [$chunk];
        }

        $segments = [];
        $start = 0;
        foreach ($splitOffsets as $offset) {
            $seg = trim(substr($chunk, $start, $offset - $start));
            if ($seg !== '') {
                $segments[] = $seg;
            }
            $start = $offset;
        }
        $tail = trim(substr($chunk, $start));
        if ($tail !== '') {
            $segments[] = $tail;
        }

        return count($segments) > 1 ? $segments : [$chunk];
    }

    /**
     * @return array<int, int>
     */
    private function extractDaysLocally(string $lower): array
    {
        if (preg_match('/(?:^|[^\p{L}])(?:har\s+kuni|kundalik|muntazam|doimiy|каждый\s+день|ежедневно|every\s*day|daily)(?=[^\p{L}]|$)/u', $lower) === 1) {
            return [1, 2, 3, 4, 5, 6, 7];
        }
        if (preg_match('/(?:^|[^\p{L}])(?:dam\s+olish|shan\s*[-–]\s*yak|выходн\w*|сб\s*[-–]\s*вс|weekends?|sat\s*[-–]\s*sun)(?=[^\p{L}]|$)/u', $lower) === 1) {
            return [6, 7];
        }
        if (preg_match('/(?:^|[^\p{L}])(?:ish\s+kun\w*|dush\s*[-–]\s*jum|будни|пн\s*[-–]\s*пт|weekdays?|mon\s*[-–]\s*fri)(?=[^\p{L}]|$)/u', $lower) === 1) {
            return [1, 2, 3, 4, 5];
        }
        if (preg_match('/(?:^|[^\p{L}])(?:toq(?:\s+kun\w*)?|неч[её]т\w*|odd(?:\s+days?)?)(?=[^\p{L}]|$)/u', $lower) === 1) {
            return [1, 3, 5];
        }
        if (preg_match('/(?:^|[^\p{L}])(?:juft(?:\s+kun\w*)?|ч[её]т\w*|even(?:\s+days?)?)(?=[^\p{L}]|$)/u', $lower) === 1) {
            return [2, 4, 6];
        }

        $dayPatterns = [
            1 => '/(?:^|\P{L})(?:dush(?:an|am|anc)(?:ba|cha|ga)?\w*|dushamba|dush|понедельник\w*|пн|monday|mon)(?:\P{L}|$)/ui',
            2 => '/(?:^|\P{L})(?:se(?:y|w)?sh(?:an|am|en|anc)(?:ba|cha|ga)?\w*|sesh|вторник\w*|вт|tuesday|tue)(?:\P{L}|$)/ui',
            3 => '/(?:^|\P{L})(?:ch?orsh(?:an|am|anc)(?:ba|cha|ga)?\w*|chor|сред[ауы]|ср|wednesday|wed)(?:\P{L}|$)/ui',
            4 => '/(?:^|\P{L})(?:p[ae]ysh(?:an|am|anc)(?:ba|cha|ga)?\w*|pay|четверг\w*|чт|thursday|thu)(?:\P{L}|$)/ui',
            5 => '/(?:^|\P{L})(?:jum+a|jum|пятниц\w*|пт|friday|fri)(?:\P{L}|$)/ui',
            6 => '/(?:^|\P{L})(?:sh(?:an|am|anc)(?:ba|cha|ga)?\w*|shan|суббот\w*|сб|saturday|sat)(?:\P{L}|$)/ui',
            7 => '/(?:^|\P{L})(?:yaksh(?:an|am|anc)(?:ba|cha|ga)?\w*|yak|воскресень?\w*|вс|sunday|sun)(?:\P{L}|$)/ui',
        ];

        $found = [];
        foreach ($dayPatterns as $num => $pattern) {
            if (preg_match($pattern, $lower)) {
                $found[] = $num;
            }
        }

        return Support::normalizeWeekdays($found);
    }

    /**
     * @return array<int, string>
     */
    private function extractTimesLocally(string $lower): array
    {
        $times = [];

        // Explicit HH:MM (including spoken "9 yarim" converted to "9:30" by normalizeSpokenNumbers)
        if (preg_match_all('/(?<!\d)(\d{1,2})[:.](\d{2})(?!\d)/', $lower, $matches, PREG_SET_ORDER)) {
            $hasPmContext = preg_match('/(?:kechqurun|kechki|kechasi|uyqudan\s+oldin|вечером|ночью|перед\s+сном|evening|night)/u', $lower) === 1;
            $hasAfternoonContext = preg_match('/(?:tushda|tushlikdan\s+keyin|kunduzi|дн[её]м|после\s+обеда|afternoon)/u', $lower) === 1;
            foreach ($matches as $m) {
                $h = (int) $m[1];
                $min = (int) $m[2];
                if ($h >= 0 && $h <= 23 && $min >= 0 && $min <= 59) {
                    // Check local context right before this HH:MM
                    $pos = strpos($lower, $m[0]);
                    $prefix = $pos !== false ? mb_substr($lower, max(0, $pos - 28), min(28, $pos), 'UTF-8') : '';
                    if (preg_match('/(?:kechqurun|kechki|kechasi|uyqudan|вечером|ночью|перед\s+сном|evening|night)/u', $prefix) === 1 && $h >= 1 && $h <= 11) {
                        $h += 12;
                    } elseif (preg_match('/(?:tushda|tushlikdan|kunduzi|дн[её]м|после\s+обеда|afternoon)/u', $prefix) === 1 && $h >= 1 && $h <= 6) {
                        $h += 12;
                    } elseif ($hasPmContext && !$hasAfternoonContext && $h >= 1 && $h <= 11 && preg_match('/(?:ertalab|nonushtadan|утром|завтрак|morning)/u', $prefix) !== 1 && str_contains($lower, ',') === false && count($matches) === 1) {
                        $h += 12;
                    }
                    $fmt = sprintf('%02d:%02d', $h, $min);
                    $times[$fmt] = $fmt;
                }
            }
        }

        // Spoken Uzbek/Russian/English hours: "ertalab 9 da", "kechqurun 9 da", "tushlikdan keyin 2 da", "uyqudan oldin 10 da"
        // Negative lookahead prevents matching "10 daqiqa", "3 kun", "30 dona", "1 tabletka", "2 hafta"!
        if (preg_match_all('/(?:(ertalab|tushda|tushlikdan\s+keyin|kunduzi|kechqurun|kechki|kechasi|uyqudan\s+oldin|утром|днем|днём|после\s+обеда|вечером|ночью|перед\s+сном|morning|afternoon|evening|night|before\s+bed)\s+)?(?:(?:ovqatdan|nonushtadan|tushlikdan|uyqudan)\s+(?:oldin|keyin|so\'ng|song)\s+)?(?:soat\s+|в\s+|at\s+)?(\d{1,2})(?!\s*(?:[:.]\d|daqiqa|minut|kun|hafta|oy|dona|ta\b|tablet|kapsul|qoshiq|tomchi|ml\b|mg\b|mahal|marta|дн|недел|месяц|шт|таблет|капсул|раза?|раз\b|days?|weeks?|months?|pills?|tablets?))(?:\s*da(?![\p{L}])|\s*часов|\s*часа|\s*am(?![\p{L}])|\s*pm(?![\p{L}])|(?=\s*(?:[,.;\p{L}]|$)))/u', $lower, $matches, PREG_SET_ORDER)) {
            foreach ($matches as $m) {
                $period = preg_replace('/\s+/u', ' ', trim($m[1] ?? '')) ?? '';
                $h = (int) $m[2];
                if ($h < 1 || $h > 23) {
                    continue;
                }
                $full = $m[0];
                $hasExplicitMarker = $period !== ''
                    || str_contains($full, 'soat')
                    || preg_match('/\d\s*da(?![\p{L}])/u', $full) === 1
                    || str_contains($full, 'в ')
                    || str_contains($full, 'at ')
                    || str_contains($full, 'час')
                    || preg_match('/(?:am|pm)(?![\p{L}])/u', $full) === 1;
                if (!$hasExplicitMarker) {
                    continue;
                }
                if ((in_array($period, ['kechqurun', 'kechki', 'kechasi', 'uyqudan oldin', 'вечером', 'ночью', 'перед сном', 'evening', 'night', 'before bed'], true) || preg_match('/pm(?![\p{L}])/u', $full) === 1) && $h >= 1 && $h <= 11) {
                    $h += 12;
                } elseif (in_array($period, ['tushda', 'tushlikdan keyin', 'kunduzi', 'днем', 'днём', 'после обеда', 'afternoon'], true) && $h >= 1 && $h <= 6) {
                    $h += 12;
                }
                $fmt = sprintf('%02d:00', $h);
                $times[$fmt] = $fmt;
            }
        }

        $list = array_values($times);
        sort($list);
        return $list;
    }

    private function extractCourseDaysLocally(string $lower): ?int
    {
        if (preg_match('/(?:^|[^\p{L}\d])(\d{1,4})\s*(?:kun\w*|дн(?:я|ей)|день|days?)(?:[^\p{L}\d]|$)/u', $lower, $m)) {
            $d = (int) $m[1];
            if ($d >= 1 && $d <= 3650) {
                return $d;
            }
        }
        if (preg_match('/(?:^|[^\p{L}\d])(\d{1,3})\s*(?:hafta\w*|недел[яиью]|weeks?)(?:[^\p{L}\d]|$)/u', $lower, $m)) {
            return min(3650, max(1, (int) $m[1]) * 7);
        }
        if (preg_match('/(?:^|[^\p{L}\d])(\d{1,2})\s*(?:oy(?:ga|lik|da|dan)?|месяц(?:а|ев)?|months?)(?:[^\p{L}\d]|$)/u', $lower, $m)) {
            return min(3650, max(1, (int) $m[1]) * 30);
        }
        return null;
    }

    private function extractStockCountLocally(string $lower): ?int
    {
        // Prefer explicit stock-keyword forms first (e.g. "qoldi 20", "осталось 15", "stock 30")
        if (preg_match('/(?:qoldi(?:q|g\'?i)?|bor|осталось|остаток|запас|stock|left|remaining)\s*[:=-]?\s*(\d{1,4})(?!\s*[:.]\d)/u', $lower, $m)) {
            return max(0, (int) $m[1]);
        }

        // Match count with stock units; if multiple appear (e.g. "2 tablets ... 60 pills"), prefer stock units and largest count
        if (preg_match_all('/(?:^|[^\p{L}\d])(\d{1,4})\s*(dona|ta\s*qoldi|qoldi|ta\s*bor|шт\.?|штук[аи]?|упаковк[аи]?|pills|tabs|tablets|pcs|capsules)(?:[^\p{L}\d]|$)/u', $lower, $matches, PREG_SET_ORDER)) {
            $strongUnits = ['dona', 'qoldi', 'bor', 'шт', 'штук', 'упаковк', 'pcs'];
            $strong = [];
            $all = [];
            foreach ($matches as $m) {
                $val = max(0, (int) $m[1]);
                $unit = $m[2];
                $all[] = $val;
                foreach ($strongUnits as $su) {
                    if (str_contains($unit, $su)) {
                        $strong[] = $val;
                        break;
                    }
                }
            }
            $candidates = $strong !== [] ? $strong : $all;
            return max($candidates);
        }

        return null;
    }

    private function normalizeSpokenNumbers(string $text): string
    {
        $s = str_replace(['‘', '’', 'ʻ', 'ʼ'], "'", $text);
        $replacements = [
            '/\b(?:bitta|birta|bir\s+ta)\b/ui' => '1 ta',
            '/\b(?:ikkita|ikki\s+ta)\b/ui' => '2 ta',
            '/\b(?:uchta|uch\s+ta)\b/ui' => '3 ta',
            '/\b(?:to\'rtta|tortta|to\'rt\s+ta)\b/ui' => '4 ta',
            '/\b(?:yarimta|yarim\s+ta)\b/ui' => '0.5 ta',
            '/\bbir(?=\s+(?:tabletka|kapsula|tomchi|qoshiq|dona|oy(?:ga|lik|da)?|hafta\w*|kun\w*)\b)/ui' => '1',
            '/\bikki(?=\s+(?:tabletka|kapsula|tomchi|qoshiq|dona|oy(?:ga|lik|da)?|hafta\w*|kun\w*)\b)/ui' => '2',
            '/\buch(?=\s+(?:tabletka|kapsula|tomchi|qoshiq|dona|oy(?:ga|lik|da)?|hafta\w*|kun\w*)\b)/ui' => '3',
            '/\bbesh(?=\s+(?:tabletka|kapsula|tomchi|qoshiq|dona|oy(?:ga|lik|da)?|hafta\w*|kun\w*)\b)/ui' => '5',
            '/\byetti(?=\s+(?:kun)\b)/ui' => '7',
            '/\bo\'n(?=\s+(?:kun)\b)/ui' => '10',
            '/\b(?:oltida|olti\s*da|olti\s*ta(?=\s*(?:$|[,.])))\b/ui' => '6 da',
            '/\b(?:yettida|yetti\s*da|yetti\s*ta(?=\s*(?:$|[,.])))\b/ui' => '7 da',
            '/\b(?:sakkizda|sakkiz\s*da|sakkiz\s*ta(?=\s*(?:$|[,.])))\b/ui' => '8 da',
            '/\b(?:to\'qqizda|toqqizda|to\'qqiz\s*da|to\'?qqiz\s*ta(?=\s*(?:$|[,.])))\b/ui' => '9 da',
            '/\b(?:o\'nda|onda|o\'n\s*da|o\'?n\s*ta(?=\s*(?:$|[,.])))\b/ui' => '10 da',
            '/\b(?:o\'n\s*birda|o\'?n\s*bir\s*ta(?=\s*(?:$|[,.])))\b/ui' => '11 da',
            '/\b(?:o\'n\s*ikkida|o\'?n\s*ikki\s*ta(?=\s*(?:$|[,.])))\b/ui' => '12 da',
            '/\b(soat|ertalab|tushda|kechqurun|kechki|kechasi)\s+olti(?:\s*(?:ta|da))?\b/ui' => '$1 6 da',
            '/\b(soat|ertalab|tushda|kechqurun|kechki|kechasi)\s+yetti(?:\s*(?:ta|da))?\b/ui' => '$1 7 da',
            '/\b(soat|ertalab|tushda|kechqurun|kechki|kechasi)\s+sakkiz(?:\s*(?:ta|da))?\b/ui' => '$1 8 da',
            '/\b(soat|ertalab|tushda|kechqurun|kechki|kechasi)\s+to\'?qqiz(?:\s*(?:ta|da))?\b/ui' => '$1 9 da',
            '/\b(soat|ertalab|tushda|kechqurun|kechki|kechasi)\s+o\'?n(?:\s*(?:ta|da))?(?!\s*(?:bir|ikki|uch|to\'?rt|besh))\b/ui' => '$1 10 da',
            '/\b(soat|ertalab|tushda|kechqurun|kechki|kechasi)\s+o\'?n\s*bir(?:\s*(?:ta|da))?\b/ui' => '$1 11 da',
            '/\b(soat|ertalab|tushda|kechqurun|kechki|kechasi)\s+o\'?n\s*ikki(?:\s*(?:ta|da))?\b/ui' => '$1 12 da',
            '/\b(?:olti\s+yarim(?:da)?)\b/ui' => '6:30',
            '/\b(?:yetti\s+yarim(?:da)?)\b/ui' => '7:30',
            '/\b(?:sakkiz\s+yarim(?:da)?)\b/ui' => '8:30',
            '/\b(?:to\'?qqiz\s+yarim(?:da)?)\b/ui' => '9:30',
            '/\b(?:o\'?n\s+yarim(?:da)?)\b/ui' => '10:30',
            '/\b(?:o\'?n\s*bir\s+yarim(?:da)?)\b/ui' => '11:30',
            '/\b(?:o\'?n\s*ikki\s+yarim(?:da)?)\b/ui' => '12:30',
            '/\b(\d{1,2})\s+yarim(?:da)?\b/ui' => '$1:30',
            '/\bsoat\s+(\d{1,2})\s+30(?:\s*da)?\b/ui' => 'soat $1:30',
            '/(?:^|(?<=[\s,]))(?:одна|одну)(?=\s+(?:таблетк|капсул|ложк|шт|упаковк))/ui' => '1',
            '/(?:^|(?<=[\s,]))две(?=\s+(?:таблетк|капсул|ложк|шт|упаковк))/ui' => '2',
            '/\bone(?=\s+(?:tablets?|pills?|capsules?)\b)/ui' => '1',
            '/\btwo(?=\s+(?:tablets?|pills?|capsules?)\b)/ui' => '2',
            '/\bthree(?=\s+(?:tablets?|pills?|capsules?)\b)/ui' => '3',
        ];
        foreach ($replacements as $pattern => $replacement) {
            $s = preg_replace($pattern, $replacement, $s) ?? $s;
        }
        return $s;
    }

    private function extractDoseLocally(string $text): string
    {
        $normalized = str_replace(['‘', '’', 'ʻ', 'ʼ'], "'", $text);
        $mealPhrase = '(?:(?:ertalabki|tushki|kechki)\s+)?(?:ovqatdan|nonushtadan|tushlikdan|uyqudan)\s+(?:oldin|keyin|so\'ng|song)|ovqat\s+bilan|och\s+qoringa|до\s+еды|после\s+еды|во\s+время\s+еды|до\s+завтрака|после\s+завтрака|до\s+обеда|после\s+обеда|до\s+ужина|после\s+ужина|перед\s+сном|натощак|after\s+(?:meal|breakfast|lunch|dinner)|before\s+(?:meal|breakfast|lunch|dinner|bed)|with\s+food|on\s+empty\s+stomach';
        $patterns = [
            '/(\d+(?:[.,]\d+)?\s*(?:ta\s*)?(?:tabletka|kapsula|tomchi|ml|mg|qoshiq|таблетк[аиуе]?|капсул[аыуе]?|капель|мл|мг|ложки?|tablets?|pills?|capsules?)(?:[\s,]*(?:' . $mealPhrase . '))?)/ui',
            '/(' . $mealPhrase . ')/ui',
        ];
        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $normalized, $m)) {
                return trim($m[1]);
            }
        }
        return '';
    }

    private function extractTitleLocally(string $text): string
    {
        $cleaned = str_replace(['‘', '’', 'ʻ', 'ʼ'], "'", $text);

        // 1) Remove meal & timing phrases first (they belong in dose_text, never in medication title)
        $cleaned = preg_replace(
            '/\b(?:(?:ertalabki|tushki|kechki)\s+)?(?:ovqatdan|nonushtadan|tushlikdan|uyqudan)\s+(?:oldin|keyin|so\'ng|song)\b/ui',
            ' ',
            $cleaned
        ) ?? $cleaned;
        $cleaned = preg_replace(
            '/\b(?:ovqat\s+bilan|och\s+qoringa|до\s+еды|после\s+еды|во\s+время\s+еды|до\s+завтрака|после\s+завтрака|до\s+обеда|после\s+обеда|до\s+ужина|после\s+ужина|перед\s+сном|натощак|after\s+(?:meal|breakfast|lunch|dinner)|before\s+(?:meal|breakfast|lunch|dinner|bed)|with\s+food|on\s+empty\s+stomach)\b/ui',
            ' ',
            $cleaned
        ) ?? $cleaned;

        // 2) Remove greetings, requests, conversational fillers, schedule words, and action verbs
        $cleaned = preg_replace(
            '/(?:^|[^\p{L}\'])(?:assalomu\s+alaykum|assalom|salom|iltimos|menga|mening|bizga|senga|men|o\'zimga|ozimga|buni|uni|uchun|dorini|dorilar|dorilarni|dori|retsept|doktor|shifokor|vrach|do\'xtir|berdi|yozdi|buyurdi|aytgan|ichaman|ichyapman|qilib|qo\'?y|qo\'?shib|qo\'?shing|qo\'?sh|qosh|yozib|yozing|yoz|eslatma|eslatib|eslat|ichishim|ichish|ichib|ichiladi|oling|olaman|kerak|edi|bo\'ladi|boladi|bor|shuni|shu|mana|ana|hamda|ham|yoki|boshqa|keyingi|keyinroq|keyin|so\'ng|song|oldin|bilan|vaqtda|paytda|soatda|marta|mahal|marotaba|mahalda|haftada|hafta\w*|oylik|oy\b|kurs\w*|kunda|kuniga|kunlik|kundalik|muntazam|doimiy|cheksiz|toq|juft|dam\s+olish|dam|olish|yarim|bugun|ertaga|indin|yaxshi|xo\'p|hop|rahmat|qoldi|qoldiq|qoldig\'i|dona|nonushta\w*|tushlik\w*|ovqat\w*|uyqu\w*|ertalab\w*|tushki|tushda|kunduzi|kechki|kechqurun|kechasi|soat|minut\w*|daqiqa\w*|har|kun|kunlari|kunida|kuni|ish|добавь|добавить|поставь|запиши|напомни|напоминание|лекарство|лекарства|принимать|принять|пить|нужно|надо|пожалуйста|мне|для|врач|доктор|сказал|выписал|назначил|курс|недел\w*|месяц\w*|постоянно|бессрочно|неч[её]т\w*|ч[её]т\w*|выходн\w*|после|до|перед|завтрака?|обеда?|ужина?|еды|сна|натощак|сегодня|завтра|утром|днем|днём|вечером|ночью|каждый|день|ежедневно|будни|раз|раза|потом|затем|или|чтобы|буду|хочу|во|в|add|remind|reminder|medicine|medicines|doctor|prescribed|take|put|save|please|need|should|daily|every|day|weekdays|weekends?|odd|even|ongoing|course|weeks?|months?|morning|afternoon|evening|night|today|tomorrow|breakfast|lunch|dinner|meal|food|bed|sleep|empty|stomach|after|before|during|with|then|also|for|me|my|at|on|pills?|tablets?|pcs|stock|left|remaining)(?=[^\p{L}\']|$)/ui',
            ' ',
            $cleaned
        ) ?? $cleaned;

        // 3) Remove weekday words including common Uzbek STT typos and short forms
        $cleaned = preg_replace(
            '/(?:^|[^\p{L}])(?:dush(?:an|am|anc)(?:ba|cha|ga)?\w*|dushamba|dush|se(?:y|w)?sh(?:an|am|en|anc)(?:ba|cha|ga)?\w*|sesh|ch?orsh(?:an|am|anc)(?:ba|cha|ga)?\w*|chor|p[ae]ysh(?:an|am|anc)(?:ba|cha|ga)?\w*|pay|jum+a|jum|yaksh(?:an|am|anc)(?:ba|cha|ga)?\w*|yak|sh(?:an|am|anc)(?:ba|cha|ga)?\w*|shan|понедельник\w*|пн|вторник\w*|вт|сред[ауы]|ср|четверг\w*|чт|пятниц\w*|пт|суббот\w*|сб|воскресень?\w*|вс|monday|mon|tuesday|tue|wednesday|wed|thursday|thu|friday|fri|saturday|sat|sunday|sun)(?=[^\p{L}]|$)/ui',
            ' ',
            $cleaned
        ) ?? $cleaned;

        // 4) Remove times, numbers with units, and standalone short connectors
        $cleaned = preg_replace('/\b\d{1,2}[:.]\d{2}\b/', ' ', $cleaned) ?? $cleaned;
        $cleaned = preg_replace('/\b\d+(?:[.,]\d+)?\s*(?:ta\s*)?(?:tabletka|kapsula|tomchi|ml|mg|qoshiq|dona|qoldi|kun|hafta|oy|mahal|marta|daqiqa|minut|таблетк[аиуе]?|капсул[аыуе]?|капель|мл|мг|ложки?|шт\.?|штук[аи]?|упаковк[аи]?|дн(?:я|ей)|день|недел\w*|месяц\w*|da|часов|часа|am|pm)?\b/ui', ' ', $cleaned) ?? $cleaned;
        $cleaned = preg_replace('/(?:^|[^\p{L}])(?:da|ta|va|и|а|но|по|с|к|and|or|to|in|the|of|tabletka|kapsula|tomchi|qoshiq|таблетк[аиуе]?|капсул[аыуе]?|капель|ложки?|часов|часа|tablet|pill|capsule|am|pm)(?=[^\p{L}]|$)/ui', ' ', $cleaned) ?? $cleaned;
        $cleaned = trim(preg_replace('/[\s,.;:!?()"]+/u', ' ', $cleaned) ?? '');

        if ($cleaned === '' || mb_strlen($cleaned, 'UTF-8') < 2) {
            return '';
        }

        // 4.5) Priority: if ANY known pharmacy medicine appears anywhere in the phrase (even after filler words!), pick it!
        $knownMed = MedicineDictionary::findInText($cleaned);
        if ($knownMed !== null) {
            return $knownMed;
        }

        // 5) Fallback: keep only the medicine name (1 word, or 2 words ONLY if word 2 is a known medicine qualifier like "D", "D3", "B12", "Forte", "Plus")
        $words = preg_split('/\s+/u', $cleaned) ?: [];
        $first = $words[0] ?? '';
        if ($first === '' || mb_strlen($first, 'UTF-8') < 2) {
            return '';
        }
        $titleWords = [$first];
        if (isset($words[1])) {
            $w2 = mb_strtolower($words[1], 'UTF-8');
            $qualifiers = ['d', 'b', 'c', 'e', 'k', 'plus', 'forte', 'duo', 'max', 'extra', 'ultra', 'active', 'neo', 'junior', 'kids', 'retard', 'sr', 'xr', 'er', 'плюс', 'форте', 'дуо', 'макс', 'экстра', 'актив', 'нео', 'ретард', 'омега'];
            if (in_array($w2, $qualifiers, true) || preg_match('/^[a-z]\d{1,2}$/i', $words[1])) {
                $titleWords[] = $words[1];
            }
        }

        $result = mb_convert_case(implode(' ', $titleWords), MB_CASE_TITLE, 'UTF-8');
        // Keep short uppercase vitamin letters clean (e.g. "Vitamin D", not "Vitamin D")
        return $result;
    }

    /**
     * @param array<int, string> $headers
     * @return array<string, mixed>
     */
    private function postJson(string $url, array $headers, string $body): array
    {
        $ch = curl_init($url);
        if ($ch === false) {
            throw new RuntimeException('Failed to initialize cURL');
        }

        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => array_merge(['Content-Type: application/json; charset=utf-8'], $headers),
            CURLOPT_POSTFIELDS => $body,
            CURLOPT_CONNECTTIMEOUT => 15,
            CURLOPT_TIMEOUT => 45,
        ]);

        $raw = curl_exec($ch);
        $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $errno = curl_errno($ch);
        $error = curl_error($ch);
        curl_close($ch);

        if ($raw === false || $errno !== 0) {
            throw new RuntimeException('cURL error: ' . $error);
        }

        $decoded = json_decode((string) $raw, true);
        if (!is_array($decoded)) {
            throw new RuntimeException('Invalid JSON (' . $httpCode . ')');
        }

        if ($httpCode >= 400) {
            $msg = (string) ($decoded['error']['message'] ?? $decoded['message'] ?? ('HTTP ' . $httpCode));
            throw new RuntimeException($msg);
        }

        return $decoded;
    }

    private function geminiKey(): string
    {
        return trim(Env::get('GEMINI_API_KEY', ''));
    }

    private function openAiKey(): string
    {
        return trim(Env::get('OPENAI_API_KEY', ''));
    }
}
