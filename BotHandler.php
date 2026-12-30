<?php

declare(strict_types=1);

namespace DoriBot;

use PDO;
use Throwable;

/**
 * Handles Telegram messages, voice STT/AI recipes, reply buttons, and setup wizard.
 */
final class BotHandler
{
    private const PRESET_TIMES = [
        '07:00', '08:00', '09:00',
        '12:00', '13:00', '18:00',
        '20:00', '21:00', '22:00',
    ];

    private SpeechToTextService $stt;
    private AiRecipeParser $recipeParser;
    private VoiceCallService $voiceService;

    public function __construct(
        private readonly PDO $pdo,
        private readonly TelegramClient $telegram,
        private readonly string $defaultTimezone = 'Asia/Tashkent',
        ?SpeechToTextService $stt = null,
        ?AiRecipeParser $recipeParser = null,
        ?VoiceCallService $voiceService = null
    ) {
        $this->stt = $stt ?? new SpeechToTextService();
        $this->recipeParser = $recipeParser ?? new AiRecipeParser();
        $this->voiceService = $voiceService ?? new VoiceCallService($pdo);
    }

    /**
     * @param array<string, mixed> $update
     */
    public function handleUpdate(array $update): void
    {
        if (isset($update['callback_query']) && is_array($update['callback_query'])) {
            $this->handleCallbackQuery($update['callback_query']);
            return;
        }

        if (isset($update['message']) && is_array($update['message'])) {
            $this->handleMessage($update['message']);
        }
    }

    /**
     * @param array<string, mixed> $message
     */
    private function handleMessage(array $message): void
    {
        $chatId = (int) ($message['chat']['id'] ?? 0);
        if ($chatId === 0) {
            return;
        }

        $username = isset($message['from']['username']) ? (string) $message['from']['username'] : null;
        $user = $this->ensureUser($chatId, $username);

        if (isset($message['contact']) && is_array($message['contact'])) {
            $this->handleContactMessage($user, $message['contact']);
            return;
        }

        if (isset($message['photo']) && is_array($message['photo'])) {
            $this->handlePhotoMessage($user, $message['photo']);
            return;
        }

        if (isset($message['voice']) || isset($message['audio'])) {
            $this->handleVoiceMessage($user, $message);
            return;
        }

        $text = trim((string) ($message['text'] ?? ''));
        $lang = $this->userLang($user);

        if ($text === '') {
            $this->telegram->sendMessage(
                $chatId,
                $lang === 'ru'
                    ? 'Пожалуйста, отправьте текст, голосовое сообщение или выберите кнопку меню.'
                    : ($lang === 'en'
                        ? 'Please send text, a voice message, or tap a menu button.'
                        : 'Iltimos, matn yoki ovozli xabar yuboring, yoxud menyudagi tugmalardan foydalaning.')
            );
            return;
        }

        if (in_array($text, ['/start', '🚀 Boshlash (/start)', '🚀 Начать (/start)', '🚀 Start (/start)'], true)) {
            $this->handleStart($user);
            return;
        }

        if ($this->isDeleteAllCommand($text)) {
            $this->askConfirmDeleteAll($chatId, $lang);
            return;
        }

        // Strict 18+ topic block (never saved as a name or medicine)
        if (BotAssistant::isAdultContent($text)) {
            $this->telegram->sendMessage($chatId, BotAssistant::adultRefusal($lang), $this->mainMenuKeyboard($lang));
            return;
        }

        if (in_array($text, ['/cancel', '❌ Bekor qilish', '❌ Отмена', '❌ Cancel'], true)) {
            $this->clearState($chatId);
            if (empty($user['patient_name'])) {
                $this->askForPatientName($chatId, true);
                return;
            }
            $this->telegram->sendMessage(
                $chatId,
                $lang === 'ru' ? 'Отменено. Главное меню:' : ($lang === 'en' ? 'Cancelled. Main menu:' : 'Amal bekor qilindi. Asosiy menyudasiz:'),
                $this->mainMenuKeyboard($lang)
            );
            return;
        }

        // Main menu shortcuts always work (except when user has no name yet)
        if (!empty($user['patient_name'])) {
            switch ($text) {
                case '💊 Dori qo‘shish':
                case '💊 Добавить лекарство':
                case '💊 Add medicine':
                case '/add':
                    $this->startAddMedication($chatId, $lang);
                    return;
                case '📋 Jadvalim':
                case '📋 Dorilarim':
                case '📋 Моё расписание':
                case '📋 Мои лекарства':
                case '📋 My schedule':
                case '📋 My medicines':
                case '/list':
                    $this->clearState($chatId);
                    $this->sendMedicationList($user);
                    return;
                case '🎙 Ovoz bilan':
                case '🎙 Голосом':
                case '🎙 By voice':
                case '/voice':
                    $this->clearState($chatId);
                    $this->telegram->sendMessage(
                        $chatId,
                        match ($lang) {
                            'ru' => "🎙 <b>Просто отправьте голосовое сообщение:</b>\n\nНапример: <i>«Во вторник Кардиомагнил утром в 9 на 14 дней, в среду Парацетамол вечером в 8»</i>\n\nЯ сам сохраню и покажу вам готовое расписание.",
                            'en' => "🎙 <b>Just send a voice message:</b>\n\nFor example: <i>“Tuesday Aspirin morning at 9 for 14 days, Wednesday Vitamin D evening at 8”</i>\n\nI’ll save it automatically and show your schedule.",
                            default => "🎙 <b>Shunchaki ovozli xabar yuboring:</b>\n\nMasalan: <i>«Seshanba Kardiomagnil ertalab 9 da 14 kun, chorshanba Paratsetamol kechqurun 8 da»</i>\n\nO‘zim saqlab, sizga tayyor jadval qilib beraman.",
                        },
                        $this->mainMenuKeyboard($lang)
                    );
                    return;
                case '📊 Bugungi hisobot':
                case '📊 Отчёт за сегодня':
                case '📊 Today’s report':
                case '/report':
                    $this->clearState($chatId);
                    $this->sendDailyReport($user);
                    return;
                case '🔔 Test eslatma':
                case '🔔 Тестовое напоминание':
                case '🔔 Test reminder':
                case '/test':
                    $this->clearState($chatId);
                    $this->sendTestReminder($user);
                    return;
                case '⚙️ Sozlamalar':
                case '⚙️ Настройки':
                case '⚙️ Settings':
                case '/settings':
                case '/lang':
                    $this->clearState($chatId);
                    $this->sendSettings($user);
                    return;
                case '👤 Ismni o‘zgartirish':
                case '👤 Изменить имя':
                case '👤 Change name':
                case '/name':
                    $this->askForPatientName($chatId, false);
                    return;
            }
        }

        $state = $this->getState($chatId);

        // Allow symptom/illness questions ("girebga qarshi dorilar toplamini ber", "men giribman") to escape non-confirm states!
        if ($state !== null && !in_array($state['step'], ['awaiting_confirm_delete', 'awaiting_phone', 'awaiting_name'], true)) {
            $escapeAdvice = BotAssistant::matchSymptomAdvice($text, $lang);
            if ($escapeAdvice !== null) {
                $this->clearState($chatId);
                $this->telegram->sendMessage($chatId, $escapeAdvice, $this->mainMenuKeyboard($lang));
                return;
            }
        }

        if ($state !== null) {
            $this->handleStateInput($user, $state['step'], $state['payload'], $text, (int) ($message['message_id'] ?? 0));
            return;
        }

        if (empty($user['patient_name'])) {
            $this->askForPatientName($chatId, true);
            return;
        }

        // 1) Check symptom/illness OTC guide FIRST (so "men giribman" / "girebga qarshi..." is never saved as a medicine!)
        $symptomAdvice = BotAssistant::matchSymptomAdvice($text, $lang);
        if ($symptomAdvice !== null) {
            $this->telegram->sendMessage($chatId, $symptomAdvice, $this->mainMenuKeyboard($lang));
            return;
        }

        // 2) Only treat idle text as a medicine entry when it REALLY looks like a medicine/schedule
        if ($this->looksLikeNaturalMedicine($text)) {
            if ($this->tryHandleNaturalInput($user, $text, false)) {
                return;
            }
        }

        $reply = BotAssistant::reply(
            $text,
            (string) ($user['patient_name'] ?? ''),
            $lang,
            (string) ($user['timezone'] ?? $this->defaultTimezone)
        );
        $this->telegram->sendMessage($chatId, $reply, $this->mainMenuKeyboard($lang));
    }

    /**
     * Returns true only when text/voice really looks like a medicine or schedule entry
     * (prevents conversational phrases like "nima gap" or "seni kim yaratgan" from becoming medicine cards).
     */
    private function looksLikeNaturalMedicine(string $text): bool
    {
        if (MedicineDictionary::hasKnownMedicine($text)) {
            return true;
        }
        $hasScheduleCue = preg_match('/\d{1,2}[:.]\d{2}|\b(?:soat|ertalab|kechqurun|tushda|har\s+kuni|toq\s+kun|juft\s+kun|dam\s+olish|dush|sesh|chorsh|paysh|juma|shanba|yaksh|tabletka|kapsula|dona|mahal|marta|kun\b|hafta|oy\b|утром|вечером|каждый|таблетк|дней|daily|tablet|pill)\b/ui', $text) === 1;
        if ($hasScheduleCue) {
            return true;
        }
        $wordCount = count(preg_split('/\s+/u', trim($text)) ?: []);
        $looksLikeSentence = str_contains($text, '?')
            || preg_match('/(?:man|yapman|yapti|yapmiz|bman|qoldim|ber\b|bering|ayt\b|ayting|to\'?plam|toplam|qarshi|kerak|bormi|qanday|qaysi|nima|kim\s+yarat|muallif|yaratuvch|soat\s+necha|assalom|salom|rahmat|raxmat|tashakkur|yordam|zerik|latifa|hazil|anekdot|fakt|topishmoq|charchad|xafaman|xayrli|isming|yoshin|qayerda|uylangan|robot|qalays|yaxshimis|choy|ovqat|kofe|men\s+|кто\s+|что\s+|как\s+|привет|спасибо|помощь|скучн|шутк|факт|загадк|устал|грустн|дай\b|список|против|хочу|болит|who\s+|what\s+|how\s+|hello|hi\b|thank|help|bored|joke|fact|riddle|tired|sad|give\s+me)/ui', $text) === 1;
        return $wordCount <= 2 && !$looksLikeSentence;
    }

    /**
     * @param array<string, mixed> $user
     */
    private function handleStart(array $user): void
    {
        $chatId = (int) $user['telegram_chat_id'];
        $this->clearState($chatId);

        if (empty($user['phone'])) {
            $this->askPhoneForOnboarding($chatId, $this->userLang($user));
            return;
        }

        if (empty($user['patient_name'])) {
            $this->askForPatientName($chatId, true);
            return;
        }

        $name = Support::escape((string) $user['patient_name']);
        $lang = $this->userLang($user);
        $msg = match ($lang) {
            'ru' => "Здравствуйте, <b>{$name}</b>!\n\n"
                . "• Нажмите <b>💊 Добавить лекарство</b> — выбрать дни, время и срок\n"
                . "• Или нажмите <b>🎙 Голосом</b> и просто скажите — сохраню в расписание",
            'en' => "Hello, <b>{$name}</b>!\n\n"
                . "• Tap <b>💊 Add medicine</b> to pick days, time & course\n"
                . "• Or send a <b>🎙 voice message</b> — I’ll save your schedule automatically",
            default => "Assalomu alaykum, <b>{$name}</b>!\n\n"
                . "• <b>💊 Dori qo‘shish</b> — dori, kun, soat va necha kun ichishni tanlang\n"
                . "• Yoki <b>🎙 Ovoz bilan</b> aytib bering — o‘zim jadval qilib saqlayman",
        };
        $this->telegram->sendMessage($chatId, $msg, $this->mainMenuKeyboard($lang));
    }

    private function askPhoneForOnboarding(int $chatId, string $lang = 'uz'): void
    {
        $this->setState($chatId, 'awaiting_phone', []);
        $btn = $lang === 'ru' ? '📱 Отправить мой номер' : ($lang === 'en' ? '📱 Share my phone' : '📱 Raqamimni yuborish');
        $text = match ($lang) {
            'ru' => "Здравствуйте! Я <b>Dori Vaqti</b>.\n\n1️⃣ Нажмите кнопку ниже или введите ваш <b>номер телефона</b> (например: <code>+998901234567</code>):",
            'en' => "Hello! I’m <b>Dori Vaqti</b>.\n\n1️⃣ Tap below or type your <b>phone number</b> (e.g. <code>+998901234567</code>):",
            default => "Assalomu alaykum! Men <b>Dori Vaqti</b> botman.\n\n1️⃣ Pastdagi tugmani bosing yoki <b>telefon raqamingizni</b> yozing (masalan: <code>+998901234567</code>):",
        };
        $this->telegram->sendMessage($chatId, $text, [
            'keyboard' => [
                [['text' => $btn, 'request_contact' => true]],
            ],
            'resize_keyboard' => true,
            'one_time_keyboard' => true,
        ]);
    }

    private function askForPatientName(int $chatId, bool $isFirstTime, string $lang = 'uz'): void
    {
        $this->setState($chatId, 'awaiting_name', []);
        $prompt = $isFirstTime
            ? match ($lang) {
                'ru' => '2️⃣ <b>Напишите ваше имя</b> (я буду обращаться к вам по имени в напоминаниях):',
                'en' => '2️⃣ <b>Type your name</b> (I’ll address you by name in reminders):',
                default => '2️⃣ <b>Ismingizni yozing</b> (eslatmalarda sizni shu ism bilan chaqiraman):',
            }
            : match ($lang) {
                'ru' => 'Введите новое имя (например: <code>Карим</code> или <code>Малика</code>):',
                'en' => 'Enter a new name (e.g. <code>Karim</code> or <code>Malika</code>):',
                default => 'Yangi ismni kiriting (masalan: <code>Karim aka</code> yoki <code>Malika</code>):',
            };

        $this->telegram->sendMessage(
            $chatId,
            $prompt,
            $isFirstTime ? ['remove_keyboard' => true] : $this->cancelKeyboard($lang)
        );
    }

    private function startAddMedication(int $chatId, string $lang = 'uz'): void
    {
        $this->setState($chatId, 'med_title', []);
        $prompt = match ($lang) {
            'ru' => "💊 <b>Добавить лекарство (1/3)</b>\n\n"
                . "Напишите название лекарства (например: <code>Кардиомагнил</code>) — дни выберутся автоматически (<b>Каждый день</b>).\n"
                . "Или отправьте сразу с днями/временем или 🎙 <b>голосом</b>!",
            'en' => "💊 <b>Add medicine (1/3)</b>\n\n"
                . "Type the medicine name (e.g. <code>Aspirin</code>) — days auto-select as <b>Every day</b>.\n"
                . "Or type days/time together, or send a 🎙 <b>voice message</b>!",
            default => "💊 <b>Yangi dori qo‘shish (1/3)</b>\n\n"
                . "Dori nomini yozing (masalan: <code>Kardiomagnil</code>) — kunlar avtomatik <b>Har kuni</b> bo‘lib tanlanadi.\n"
                . "Yoki kun/vaqtini birga yozing yoxud 🎙 <b>ovozli xabar</b> yuboring!",
        };
        $this->telegram->sendMessage($chatId, $prompt, $this->cancelKeyboard($lang));
    }

    /**
     * @param array<string, mixed> $user
     * @param array<string, mixed> $payload
     */
    private function handleStateInput(array $user, string $step, array $payload, string $text, int $incomingMsgId = 0): void
    {
        $chatId = (int) $user['telegram_chat_id'];

        switch ($step) {
            case 'awaiting_confirm_delete':
                $this->handleDeleteConfirmReply($user, $text, $incomingMsgId);
                return;

            case 'awaiting_phone':
                $phone = preg_replace('/[^\d+]/', '', trim($text)) ?? '';
                if (preg_match('/^\d{9}$/', $phone)) {
                    // Local Uzbek mobile number like 901234567 -> +998901234567
                    $phone = '+998' . $phone;
                }
                if (!preg_match('/^\+?\d{7,15}$/', $phone)) {
                    $this->telegram->sendMessage($chatId, 'To‘g‘ri telefon raqam kiriting (masalan: <code>+998901234567</code>) yoki «📱 Raqamimni yuborish» tugmasini bosing.');
                    return;
                }
                if (!str_starts_with($phone, '+')) {
                    $phone = '+' . $phone;
                }
                $this->pdo->prepare('UPDATE users SET phone = :p, updated_at = :now WHERE id = :id')
                    ->execute([':p' => $phone, ':now' => Support::nowUtc(), ':id' => $user['id']]);
                $user['phone'] = $phone;
                if (empty($user['patient_name'])) {
                    $this->askForPatientName($chatId, true, $this->userLang($user));
                    return;
                }
                $this->clearState($chatId);
                $this->telegram->sendMessage($chatId, "✅ Telefon raqam saqlandi: <b>{$phone}</b>", $this->mainMenuKeyboard($this->userLang($user)));
                return;

            case 'awaiting_name':
                $lang = $this->userLang($user);
                $name = preg_replace('/\s+/u', ' ', trim($text)) ?? '';
                // Don't save greetings/questions like "nima gap" or "seni kim yaratgan" as patient_name!
                $isGreetingOrQ = str_contains($name, '?')
                    || preg_match('/^(?:assalom\w*|salom\b|privet\b|привет\b|hello\b|hi\b|nima\s+gap|qalays\w*|seni\s+kim|kim\s+yarat|yordam\b|rahmat\b|raxmat\b|спасибо\b)/ui', $name) === 1
                    || count(preg_split('/\s+/u', $name) ?: []) > 4;
                if ($isGreetingOrQ) {
                    $chatReply = BotAssistant::reply($name, '', $lang, (string) ($user['timezone'] ?? $this->defaultTimezone));
                    $reask = match ($lang) {
                        'ru' => "\n\n2️⃣ <b>Напишите ваше имя</b> (например: <code>Алишер</code> или <code>Малика</code>):",
                        'en' => "\n\n2️⃣ <b>Please type your name</b> (e.g. <code>Ali</code> or <code>Sarah</code>):",
                        default => "\n\n2️⃣ <b>Ismingizni yozing</b> (masalan: <code>Abdulvohid</code> yoki <code>Malika</code>):",
                    };
                    $this->telegram->sendMessage($chatId, $chatReply . $reask);
                    return;
                }
                if (mb_strlen($name, 'UTF-8') < 2 || mb_strlen($name, 'UTF-8') > 100) {
                    $this->telegram->sendMessage($chatId, 'Iltimos, to‘g‘ri ism kiriting (2 dan 100 belgigacha).');
                    return;
                }
                // Capitalize first letter cleanly (e.g. "abdulvohid" -> "Abdulvohid")
                $name = mb_strtoupper(mb_substr($name, 0, 1, 'UTF-8'), 'UTF-8') . mb_substr($name, 1, null, 'UTF-8');
                $stmt = $this->pdo->prepare('UPDATE users SET patient_name = :name, updated_at = :now WHERE id = :id');
                $stmt->execute([
                    ':name' => $name,
                    ':now' => Support::nowUtc(),
                    ':id' => $user['id'],
                ]);
                $this->clearState($chatId);

                $escaped = Support::escape($name);
                $this->telegram->sendMessage(
                    $chatId,
                    match ($lang) {
                        'ru' => "✅ Готово, <b>{$escaped}</b>!\n\nТеперь нажмите <b>💊 Добавить лекарство</b> или отправьте <b>🎙 голосовое сообщение</b>:",
                        'en' => "✅ All set, <b>{$escaped}</b>!\n\nNow tap <b>💊 Add medicine</b> or send a <b>🎙 voice message</b>:",
                        default => "✅ Tayyor, <b>{$escaped}</b>!\n\nEndi <b>💊 Dori qo‘shish</b> tugmasini bosing yoki <b>🎙 ovozli xabar</b> yuboring:",
                    },
                    $this->mainMenuKeyboard($lang)
                );
                return;

            case 'med_title':
                $title = preg_replace('/\s+/u', ' ', trim($text)) ?? '';
                if (preg_match('/^(?:assalom\w*|salom\b|privet\b|привет\b|hello\b|hi\b|nima\s+gap|qalays\w*|seni\s+kim|kim\s+yarat|rahmat\b|raxmat\b|спасибо\b)$/ui', $title) === 1 || str_contains($title, '?')) {
                    $lang = $this->userLang($user);
                    $this->clearState($chatId);
                    $this->telegram->sendMessage(
                        $chatId,
                        BotAssistant::reply($title, (string) ($user['patient_name'] ?? ''), $lang, (string) ($user['timezone'] ?? $this->defaultTimezone)),
                        $this->mainMenuKeyboard($lang)
                    );
                    return;
                }
                if (mb_strlen($title, 'UTF-8') < 2 || mb_strlen($title, 'UTF-8') > 180) {
                    $this->telegram->sendMessage($chatId, 'Dori nomi 2 dan 180 belgigacha bo‘lishi kerak. Qaytadan yozing:');
                    return;
                }
                $lang = $this->userLang($user);
                $explicitDays = $this->parseWeekdaysFromText($title);
                $hasTimeHint = preg_match('/\d{1,2}[:.]\d{2}|(?:ertalab|tushki|tushda|kechqurun|kechki|утром|вечером|дн[её]м|morning|evening|night)/ui', $title) === 1;
                $wordCount = count(preg_split('/\s+/u', $title) ?: []);

                // Smart parse if user typed medicine + days and/or times in one message
                if ($explicitDays !== [] || $hasTimeHint || $wordCount >= 3) {
                    $parsed = $this->recipeParser->parse($title, $lang, false);
                    if ($parsed['intent'] === 'add_medications' && $parsed['medications'] !== []) {
                        $allHaveTimes = true;
                        foreach ($parsed['medications'] as $pm) {
                            if (empty($pm['times'])) {
                                $allHaveTimes = false;
                                break;
                            }
                        }
                        if ($allHaveTimes) {
                            $this->sendVoiceRecipePreview($user, [
                                'lang' => $lang,
                                'transcript' => $title,
                                'medications' => $parsed['medications'],
                            ]);
                            return;
                        }
                        $first = $parsed['medications'][0];
                        $payload['title'] = (string) ($first['title'] ?: $title);
                        $payload['dose_text'] = (string) ($first['dose_text'] ?? '');
                        $payload['stock_count'] = $first['stock_count'] ?? null;
                        $payload['course_days'] = $first['course_days'] ?? null;
                        $payload['days'] = $explicitDays !== [] ? $explicitDays : [1, 2, 3, 4, 5, 6, 7];
                        $payload['times'] = [];
                        $this->setState($chatId, 'med_times', $payload);
                        $this->telegram->sendMessage(
                            $chatId,
                            $this->buildTimesPrompt($payload, $lang),
                            $this->buildTimesKeyboard([], $lang)
                        );
                        return;
                    }
                }

                // Auto-correct spelling/capitalization (e.g. "parasitamol" -> "Paratsetamol")
                $fixedTitle = MedicineDictionary::correctTitle($title);
                $payload['title'] = $fixedTitle['title'];
                $payload['dose_text'] = '';
                $payload['days'] = $explicitDays !== [] ? $explicitDays : [1, 2, 3, 4, 5, 6, 7];
                $payload['times'] = [];
                $this->setState($chatId, 'med_times', $payload);
                $this->telegram->sendMessage(
                    $chatId,
                    $this->buildTimesPrompt($payload, $lang),
                    $this->buildTimesKeyboard([], $lang)
                );
                return;

            case 'med_dose':
                $dose = $text === '⏭ O‘tkazib yuborish' ? '' : trim($text);
                if (mb_strlen($dose, 'UTF-8') > 240) {
                    $this->telegram->sendMessage($chatId, 'Doza matni juda uzun (maksimum 240 belgi). Qisqaroq yozing:');
                    return;
                }
                $lang = $this->userLang($user);
                $payload['dose_text'] = $dose;
                $payload['days'] = [1, 2, 3, 4, 5, 6, 7];
                $payload['times'] = [];
                $this->setState($chatId, 'med_times', $payload);
                $this->telegram->sendMessage(
                    $chatId,
                    $this->buildTimesPrompt($payload, $lang),
                    $this->buildTimesKeyboard([], $lang)
                );
                return;

            case 'med_days':
                $lang = $this->userLang($user);
                $typedDays = $this->parseWeekdaysFromText($text);
                if ($typedDays !== []) {
                    $payload['days'] = $typedDays;
                    $payload['times'] = is_array($payload['times'] ?? null) ? $payload['times'] : [];
                    $this->setState($chatId, 'med_times', $payload);
                    $this->telegram->sendMessage(
                        $chatId,
                        $this->buildTimesPrompt($payload, $lang),
                        $this->buildTimesKeyboard($payload['times'], $lang)
                    );
                    return;
                }
                $this->telegram->sendMessage(
                    $chatId,
                    match ($lang) {
                        'ru' => 'Выберите дни кнопками выше или напишите (например: <code>каждый день</code>, <code>пн ср пт</code>):',
                        'en' => 'Tap days above or type them (e.g. <code>every day</code>, <code>mon wed fri</code>):',
                        default => 'Yuqoridagi tugmalardan kunlarni tanlang yoki yozing (masalan: <code>har kuni</code>, <code>dush chor jum</code>):',
                    }
                );
                return;

            case 'med_times':
                $lang = $this->userLang($user);
                $parsed = $this->extractTimesWithAiFallback($text, $lang);
                if ($parsed === []) {
                    // If user typed a known medicine name instead of a time, switch cleanly to that medicine!
                    if (MedicineDictionary::hasKnownMedicine($text)) {
                        $fixed = MedicineDictionary::correctTitle(trim($text));
                        $newPayload = [
                            'title' => $fixed['title'],
                            'dose_text' => '',
                            'days' => $this->parseWeekdaysFromText($text) ?: [1, 2, 3, 4, 5, 6, 7],
                            'times' => [],
                            'time_page' => 6,
                        ];
                        $this->setState($chatId, 'med_times', $newPayload);
                        $this->telegram->sendMessage(
                            $chatId,
                            $this->buildTimesPrompt($newPayload, $lang),
                            $this->buildTimesKeyboard([], $lang, 6)
                        );
                        return;
                    }
                    $this->telegram->sendMessage(
                        $chatId,
                        $lang === 'ru'
                            ? 'Выберите время кнопками выше или напишите (например: <code>09:00</code>, <code>утром в 9</code>, <code>08:30, 20:30</code>):'
                            : ($lang === 'en'
                                ? 'Pick times above or type (e.g. <code>09:00</code>, <code>9 am</code>, <code>08:30, 20:30</code>):'
                                : 'Yuqoridagi tugmalardan tanlang yoki yozing (masalan: <code>09:00</code>, <code>ertalab 9 da</code>, <code>08:30, 20:30</code>):')
                    );
                    return;
                }
                $existing = is_array($payload['times'] ?? null) ? $payload['times'] : [];
                $merged = array_values(array_unique(array_merge($existing, $parsed)));
                sort($merged);
                $payload['times'] = $merged;
                $timePage = (int) ($payload['time_page'] ?? 6);
                $this->setState($chatId, 'med_times', $payload);

                $this->telegram->sendMessage(
                    $chatId,
                    $this->buildTimesPrompt($payload, $lang),
                    $this->buildTimesKeyboard($merged, $lang, $timePage)
                );
                return;

            case 'voice_recipe_edit_title':
                $newTitle = preg_replace('/\s+/u', ' ', trim($text)) ?? '';
                if (mb_strlen($newTitle, 'UTF-8') < 2 || mb_strlen($newTitle, 'UTF-8') > 180) {
                    $this->telegram->sendMessage($chatId, 'Dori nomi 2 dan 180 belgigacha bo‘lishi kerak. Qaytadan yozing:');
                    return;
                }
                $meds = is_array($payload['medications'] ?? null) ? $payload['medications'] : [];
                $editIdx = (int) ($payload['edit_idx'] ?? 0);
                if (isset($meds[$editIdx]) && is_array($meds[$editIdx])) {
                    $meds[$editIdx]['title'] = $newTitle;
                    $meds[$editIdx]['corrected_from'] = null;
                }
                unset($payload['edit_idx']);
                $payload['medications'] = $meds;
                $this->sendVoiceRecipePreview($user, $payload);
                return;

            case 'voice_recipe_times':
                $lang = (string) ($payload['lang'] ?? $this->userLang($user));
                $parsed = $this->extractTimesWithAiFallback($text, $lang);
                $typedDays = $this->parseWeekdaysFromText($text);
                if ($typedDays !== []) {
                    $meds = is_array($payload['medications'] ?? null) ? $payload['medications'] : [];
                    foreach ($meds as &$m) {
                        $m['weekdays'] = $typedDays;
                    }
                    unset($m);
                    $payload['medications'] = $meds;
                }
                if ($parsed === []) {
                    if ($typedDays !== []) {
                        $this->setState($chatId, 'voice_recipe_times', $payload);
                        $this->telegram->sendMessage(
                            $chatId,
                            $this->buildQuickSchedulePrompt($payload, $lang),
                            $this->buildQuickScheduleKeyboard($payload, $lang)
                        );
                        return;
                    }
                    // If user typed a known medicine name instead of a time, switch cleanly to it!
                    if (MedicineDictionary::hasKnownMedicine($text)) {
                        $this->clearState($chatId);
                        if ($this->tryHandleNaturalInput($user, $text, false)) {
                            return;
                        }
                    }
                    $this->telegram->sendMessage(
                        $chatId,
                        $lang === 'ru'
                            ? 'Нажмите кнопки дня/времени выше или введите время (например: <code>09:00</code> или <code>08:30, 20:30</code>):'
                            : ($lang === 'en'
                                ? 'Tap the day/time buttons above or type times (e.g. <code>09:00</code> or <code>08:30, 20:30</code>):'
                                : 'Yuqoridagi kun/vaqt tugmalaridan tanlang yoki vaqtni yozing (masalan: <code>09:00</code> yoki <code>08:30, 20:30</code>):')
                    );
                    return;
                }
                $selected = is_array($payload['selected_times'] ?? null) ? $payload['selected_times'] : [];
                $merged = array_values(array_unique(array_merge($selected, $parsed)));
                sort($merged);
                $this->attachTimesAndSendVoicePreview($user, $payload, $merged);
                return;

            case 'med_stock':
                $stockCount = null;
                if ($text !== '⏭ O‘tkazib yuborish') {
                    if (!preg_match('/^\d{1,5}$/', trim($text)) || (int) $text < 0) {
                        $this->telegram->sendMessage($chatId, 'Iltimos, butun son kiriting (masalan: <code>30</code>) yoki «⏭ O‘tkazib yuborish» ni bosing.');
                        return;
                    }
                    $stockCount = (int) $text;
                }
                $lang = $this->userLang($user);
                $payload['stock_count'] = $stockCount;
                $this->setState($chatId, 'med_course', $payload);
                $this->telegram->sendMessage(
                    $chatId,
                    $this->buildCoursePrompt($payload, $lang),
                    $this->buildCourseKeyboard($lang)
                );
                return;

            case 'med_course':
                $lang = $this->userLang($user);
                $parsedCourse = $this->parseCourseDaysInput($text);
                if ($parsedCourse === null) {
                    $this->telegram->sendMessage(
                        $chatId,
                        match ($lang) {
                            'ru' => 'Введите число дней (например: <code>2</code>, <code>5</code>, <code>12</code>, <code>45</code>), напишите <code>постоянно</code> или нажмите кнопку выше.',
                            'en' => 'Enter a number of days (e.g. <code>2</code>, <code>5</code>, <code>12</code>, <code>45</code>), type <code>ongoing</code>, or tap a button above.',
                            default => 'Kun sonini yozing (masalan: <code>2</code>, <code>5</code>, <code>12</code>, <code>45</code>), <code>muntazam</code> deb yozing yoki yuqoridagi tugmalardan tanlang.',
                        }
                    );
                    return;
                }
                $courseDays = $parsedCourse['days'];
                $payload['course_days'] = $courseDays;
                $this->saveMedicationFromPayload($user, $payload);
                $this->clearState($chatId);
                $this->telegram->sendMessage(
                    $chatId,
                    $this->buildSavedSummary($user, $payload, $courseDays, $lang),
                    $this->mainMenuKeyboard($lang)
                );
                return;

            case 'med_edit_course':
                $lang = $this->userLang($user);
                $parsedCourse = $this->parseCourseDaysInput($text);
                if ($parsedCourse === null) {
                    $this->telegram->sendMessage(
                        $chatId,
                        $lang === 'ru'
                            ? 'Введите число дней (например: <code>3</code>, <code>10</code>, <code>45</code>) или <code>постоянно</code>:'
                            : ($lang === 'en'
                                ? 'Enter a number of days (e.g. <code>3</code>, <code>10</code>, <code>45</code>) or <code>ongoing</code>:'
                                : 'Kun sonini yozing (masalan: <code>3</code>, <code>10</code>, <code>45</code>) yoki <code>muntazam</code> deb yozing:')
                    );
                    return;
                }
                $medId = (int) ($payload['med_id'] ?? 0);
                $d = $parsedCourse['days'];
                if ($medId > 0) {
                    $endDate = $d !== null
                        ? Support::userLocalNow((string) ($user['timezone'] ?? $this->defaultTimezone))->modify('+' . ($d - 1) . ' days')->format('Y-m-d')
                        : null;
                    $this->pdo->prepare('UPDATE medications SET course_days = :cd, end_date = :ed, updated_at = :now WHERE id = :id AND user_id = :uid')
                        ->execute([':cd' => $d, ':ed' => $endDate, ':now' => Support::nowUtc(), ':id' => $medId, ':uid' => (int) $user['id']]);
                }
                $this->clearState($chatId);
                $label = $d !== null ? "{$d} kun" : 'Muntazam (doimiy)';
                $this->telegram->sendMessage($chatId, "✅ Kurs muddati yangilandi: <b>{$label}</b>", $this->mainMenuKeyboard($lang));
                return;

            case 'med_edit_time':
                $lang = $this->userLang($user);
                $parsed = $this->extractTimesWithAiFallback($text, $lang);
                if ($parsed === []) {
                    $this->telegram->sendMessage($chatId, 'Vaqt formatini to‘g‘ri kiriting. Namuna: <code>09:00</code>, <code>ertalab 9 da</code> yoki <code>08:30, 20:30</code>');
                    return;
                }
                $medId = (int) ($payload['med_id'] ?? 0);
                if ($medId > 0) {
                    $chk = $this->pdo->prepare('SELECT id FROM medications WHERE id = :id AND user_id = :uid');
                    $chk->execute([':id' => $medId, ':uid' => (int) $user['id']]);
                    if ($chk->fetchColumn()) {
                        $this->pdo->prepare('DELETE FROM medication_times WHERE medication_id = :mid')->execute([':mid' => $medId]);
                        $ins = $this->pdo->prepare('INSERT INTO medication_times (medication_id, time_local) VALUES (:mid, :t)');
                        foreach ($parsed as $t) {
                            $ins->execute([':mid' => $medId, ':t' => $t]);
                        }
                        $this->pdo->prepare('UPDATE medications SET updated_at = :now WHERE id = :id AND user_id = :uid')->execute([':now' => Support::nowUtc(), ':id' => $medId, ':uid' => (int) $user['id']]);
                    }
                }
                $this->clearState($chatId);
                $this->telegram->sendMessage(
                    $chatId,
                    sprintf("✅ Vaqtlar yangilandi: <b>%s</b>", Support::escape(implode(', ', $parsed))),
                    $this->mainMenuKeyboard($this->userLang($user))
                );
                return;

            case 'med_edit_dose':
                $dose = mb_substr(trim($text), 0, 240, 'UTF-8');
                $medId = (int) ($payload['med_id'] ?? 0);
                if ($medId > 0) {
                    $this->pdo->prepare('UPDATE medications SET dose_text = :d, updated_at = :now WHERE id = :id AND user_id = :uid')
                        ->execute([':d' => $dose !== '' ? $dose : null, ':now' => Support::nowUtc(), ':id' => $medId, ':uid' => (int) $user['id']]);
                }
                $this->clearState($chatId);
                $this->telegram->sendMessage($chatId, '✅ Doza yangilandi!', $this->mainMenuKeyboard($this->userLang($user)));
                return;

            case 'awaiting_caregiver':
                $clean = trim($text);
                $lowerClean = str_replace(['‘', '’', 'ʻ', 'ʼ', '`'], "'", mb_strtolower($clean, 'UTF-8'));
                if (in_array($lowerClean, ['0', "o'chirish", 'ochirish', 'o‘chirish', 'off', 'delete', 'выключить', 'убрать'], true)) {
                    $this->pdo->prepare('UPDATE users SET caregiver_chat_id = NULL, updated_at = :now WHERE id = :id')
                        ->execute([':now' => Support::nowUtc(), ':id' => (int) $user['id']]);
                    $this->clearState($chatId);
                    $this->telegram->sendMessage($chatId, '✅ Yaqin inson o‘chirildi.', $this->mainMenuKeyboard($this->userLang($user)));
                    return;
                }
                if (!preg_match('/^\d{5,15}$/', $clean)) {
                    $this->telegram->sendMessage($chatId, 'To‘g‘ri Telegram ID kiriting (masalan: <code>123456789</code>) yoki o‘chirish uchun <code>0</code> yuboring.');
                    return;
                }
                $this->pdo->prepare('UPDATE users SET caregiver_chat_id = :cg, updated_at = :now WHERE id = :id')
                    ->execute([':cg' => (int) $clean, ':now' => Support::nowUtc(), ':id' => (int) $user['id']]);
                $this->clearState($chatId);
                $this->telegram->sendMessage(
                    $chatId,
                    "✅ Yaqin inson saqlandi (ID: <code>{$clean}</code>). 3 marta javob bermasangiz, unga xabar boradi.\n<i>Eslatma: u avval @dori_time_bot ga /start bosgan bo‘lishi kerak.</i>",
                    $this->mainMenuKeyboard($this->userLang($user))
                );
                return;

            case 'awaiting_quiet':
                $clean = trim($text);
                if ($clean === '0') {
                    $this->pdo->prepare('UPDATE users SET quiet_start = NULL, quiet_end = NULL, updated_at = :now WHERE id = :id')
                        ->execute([':now' => Support::nowUtc(), ':id' => (int) $user['id']]);
                    $this->clearState($chatId);
                    $this->telegram->sendMessage($chatId, '✅ Jim soatlar o‘chirildi.', $this->mainMenuKeyboard($this->userLang($user)));
                    return;
                }
                if (!preg_match('/^(\d{1,2}:\d{2})\s*[-–]\s*(\d{1,2}:\d{2})$/', $clean, $m)) {
                    $this->telegram->sendMessage($chatId, 'Format: <code>23:00-07:00</code> (yoki o‘chirish uchun <code>0</code> yuboring).');
                    return;
                }
                $qs = Support::parseTimesInput($m[1])[0] ?? '';
                $qe = Support::parseTimesInput($m[2])[0] ?? '';
                if ($qs === '' || $qe === '') {
                    $this->telegram->sendMessage($chatId, 'Vaqt noto‘g‘ri. Namuna: <code>23:00-07:00</code>');
                    return;
                }
                $this->pdo->prepare('UPDATE users SET quiet_start = :qs, quiet_end = :qe, updated_at = :now WHERE id = :id')
                    ->execute([':qs' => $qs, ':qe' => $qe, ':now' => Support::nowUtc(), ':id' => (int) $user['id']]);
                $this->clearState($chatId);
                $this->telegram->sendMessage(
                    $chatId,
                    "🌙 Jim soatlar saqlandi: <b>{$qs} – {$qe}</b> (bu vaqtda qayta eslatmalar bezovta qilmaydi).",
                    $this->mainMenuKeyboard($this->userLang($user))
                );
                return;
        }
    }

    /**
     * @param array<string, mixed> $cq
     */
    private function handleCallbackQuery(array $cq): void
    {
        $callbackId = (string) ($cq['id'] ?? '');
        $data = (string) ($cq['data'] ?? '');
        $message = is_array($cq['message'] ?? null) ? $cq['message'] : [];
        $chatId = (int) ($message['chat']['id'] ?? 0);
        $messageId = (int) ($message['message_id'] ?? 0);
        $username = isset($cq['from']['username']) ? (string) $cq['from']['username'] : null;

        if ($chatId === 0 || $callbackId === '') {
            return;
        }

        $user = $this->ensureUser($chatId, $username);

        if (str_starts_with($data, 'ack:')) {
            $this->handleReminderAck($callbackId, $user, $messageId, $data);
            return;
        }

        if (str_starts_with($data, 'vrecipe:')) {
            $this->handleVoiceRecipeCallback($callbackId, $user, $messageId, substr($data, 8));
            return;
        }

        if (str_starts_with($data, 'vday:')) {
            $this->handleQuickScheduleCallback($callbackId, $user, $messageId, 'day', substr($data, 5));
            return;
        }

        if (str_starts_with($data, 'vtime:')) {
            $this->handleQuickScheduleCallback($callbackId, $user, $messageId, 'time', substr($data, 6));
            return;
        }

        if (str_starts_with($data, 'wday:')) {
            $this->handleWeekdayCallback($callbackId, $chatId, $messageId, substr($data, 5), $this->userLang($user));
            return;
        }

        if (str_starts_with($data, 'wtime:')) {
            $this->handleTimeCallback($callbackId, $user, $messageId, substr($data, 6));
            return;
        }

        if (str_starts_with($data, 'med_sug:')) {
            $parts = explode(':', $data, 3);
            $medId = (int) ($parts[1] ?? 0);
            $suggestedName = trim((string) ($parts[2] ?? ''));
            $this->handleSuggestionRenameCallback($callbackId, $user, $messageId, $medId, $suggestedName);
            return;
        }

        if (str_starts_with($data, 'med_toggle:')) {
            $medId = (int) substr($data, 11);
            $this->toggleMedication($callbackId, $user, $messageId, $medId);
            return;
        }

        if (str_starts_with($data, 'med_restock:')) {
            $parts = explode(':', $data);
            $medId = (int) ($parts[1] ?? 0);
            $delta = max(1, (int) ($parts[2] ?? 10));
            $this->restockMedication($callbackId, $user, $messageId, $medId, $delta);
            return;
        }

        if (str_starts_with($data, 'med_delete:')) {
            $medId = (int) substr($data, 11);
            $this->deleteMedication($callbackId, $user, $messageId, $medId);
            return;
        }

        if (str_starts_with($data, 'set_lang:')) {
            $nextLang = substr($data, 9);
            $this->handleSetLangCallback($callbackId, $user, $messageId, $nextLang);
            return;
        }

        if (str_starts_with($data, 'set_voice:')) {
            $nextGender = substr($data, 10);
            $this->handleSetVoiceCallback($callbackId, $user, $messageId, $nextGender);
            return;
        }

        if (str_starts_with($data, 'wcourse:')) {
            $this->handleCourseCallback($callbackId, $user, $messageId, (int) substr($data, 8));
            return;
        }

        if (str_starts_with($data, 'med_edit:')) {
            $parts = explode(':', $data);
            $medId = (int) ($parts[1] ?? 0);
            $mode = (string) ($parts[2] ?? 'menu');
            $this->handleEditMedicationCallback($callbackId, $user, $messageId, $medId, $mode);
            return;
        }

        if ($data === 'report_export') {
            $this->telegram->answerCallbackQuery($callbackId);
            $this->sendDoctorExport($user);
            return;
        }

        if ($data === 'ask_caregiver') {
            $this->telegram->answerCallbackQuery($callbackId);
            $this->setState($chatId, 'awaiting_caregiver', []);
            $this->telegram->sendMessage(
                $chatId,
                "👨‍👩‍👧 <b>Yaqin inson Telegram ID raqamini yuboring:</b>\n\n"
                . "3 marta eslatmaga javob bermasangiz, unga ogohlantirish yuboriladi.\n"
                . "<i>(O‘chirish uchun <code>0</code> yuboring. Yaqin insoningiz avval @dori_time_bot ga /start bosishi kerak.)</i>",
                $this->cancelKeyboard($this->userLang($user))
            );
            return;
        }

        if ($data === 'ask_quiet') {
            $this->telegram->answerCallbackQuery($callbackId);
            $this->setState($chatId, 'awaiting_quiet', []);
            $this->telegram->sendMessage(
                $chatId,
                "🌙 <b>Jim soatlar (tunda bezovta qilmaslik)</b>\n\n"
                . "Format: <code>23:00-07:00</code> (bu vaqtda qayta eslatmalar yuborilmaydi).\n"
                . "<i>24/7 ishlashi uchun o‘chiq qoldiring (o‘chirish: <code>0</code>).</i>",
                $this->cancelKeyboard($this->userLang($user))
            );
            return;
        }

        if ($data === 'ask_name') {
            $this->telegram->answerCallbackQuery($callbackId);
            $this->askForPatientName($chatId, false);
            return;
        }

        if ($data === 'open_report') {
            $this->telegram->answerCallbackQuery($callbackId);
            $this->sendDailyReport($user);
            return;
        }

        if ($data === 'run_test') {
            $this->telegram->answerCallbackQuery($callbackId, '🔔');
            $this->sendTestReminder($user);
            return;
        }

        if ($data === 'preview_voice') {
            $this->telegram->answerCallbackQuery($callbackId, '🎙');
            $this->sendVoicePreviewSample($user);
            return;
        }

        if ($data === 'reset_all:ask') {
            $this->telegram->answerCallbackQuery($callbackId);
            $this->askConfirmDeleteAll($chatId, $this->userLang($user));
            return;
        }

        if ($data === 'reset_all:cancel') {
            $this->clearState($chatId);
            $lang = $this->userLang($user);
            $kept = $lang === 'ru' ? '✅ Хорошо, ваши данные сохранены.' : ($lang === 'en' ? '✅ Okay, your data is safe.' : '✅ Yaxshi, ma’lumotlaringiz saqlanib qoldi.');
            $this->telegram->editAndAnswer($chatId, $messageId, $kept, null, $callbackId, 'Bekor qilindi');
            return;
        }

        if ($data === 'reset_all:confirm') {
            $this->executeDeleteAllUserData($callbackId, $user, $messageId);
            return;
        }

        if ($data === 'set_call:toggle') {
            $cur = (int) ($user['call_enabled'] ?? 1);
            $next = $cur === 1 ? 0 : 1;
            $this->pdo->prepare('UPDATE users SET call_enabled = :ce, updated_at = :now WHERE id = :id')
                ->execute([':ce' => $next, ':now' => Support::nowUtc(), ':id' => (int) $user['id']]);
            $user['call_enabled'] = $next;
            $lang = $this->userLang($user);
            $toast = $next === 1
                ? ($lang === 'ru' ? 'Звонки включены 📞' : ($lang === 'en' ? 'Phone calls ON 📞' : 'Qo‘ng‘iroq yoqildi 📞'))
                : ($lang === 'ru' ? 'Звонки выключены' : ($lang === 'en' ? 'Phone calls OFF' : 'Qo‘ng‘iroq o‘chirildi'));
            $this->telegram->answerCallbackQuery($callbackId, $toast);
            $this->sendSettings($user, $messageId);
            return;
        }

        if ($data === 'ask_phone') {
            $st = $this->getState($chatId);
            if ($st !== null && $st['step'] === 'awaiting_phone') {
                $this->telegram->answerCallbackQuery($callbackId);
                return;
            }
            $this->telegram->answerCallbackQuery($callbackId);
            $this->askPhoneContact($chatId, $this->userLang($user));
            return;
        }

        $this->telegram->answerCallbackQuery($callbackId);
    }

    private function handleWeekdayCallback(string $callbackId, int $chatId, int $messageId, string $action, string $lang = 'uz'): void
    {
        $state = $this->getState($chatId);
        if ($state === null || $state['step'] !== 'med_days') {
            $this->telegram->answerCallbackQuery($callbackId, 'Bu amal eskirgan. Qaytadan boshlang.');
            return;
        }

        $payload = $state['payload'];
        $days = Support::normalizeWeekdays(is_array($payload['days'] ?? null) ? $payload['days'] : []);
        $prevDays = $days;

        if ($action === 'all') {
            $days = [1, 2, 3, 4, 5, 6, 7];
        } elseif ($action === 'workdays') {
            $days = [1, 2, 3, 4, 5];
        } elseif ($action === 'odd') {
            $days = [1, 3, 5];
        } elseif ($action === 'even') {
            $days = [2, 4, 6];
        } elseif ($action === 'weekend') {
            $days = [6, 7];
        } elseif ($action === 'clear') {
            $days = [];
        } elseif ($action === 'next') {
            if ($days === []) {
                $this->telegram->answerCallbackQuery($callbackId, $lang === 'ru' ? 'Выберите хотя бы 1 день!' : ($lang === 'en' ? 'Select at least 1 day!' : 'Kamida 1 ta kun tanlang!'), true);
                return;
            }
            $payload['days'] = $days;
            $payload['times'] = is_array($payload['times'] ?? null) ? $payload['times'] : [];
            $this->setState($chatId, 'med_times', $payload);
            $this->telegram->editAndAnswer(
                $chatId,
                $messageId,
                $this->buildTimesPrompt($payload, $lang),
                $this->buildTimesKeyboard($payload['times'], $lang),
                $callbackId
            );
            return;
        } elseif (ctype_digit($action)) {
            $dayNum = (int) $action;
            if ($dayNum >= 1 && $dayNum <= 7) {
                if (in_array($dayNum, $days, true)) {
                    $days = array_values(array_diff($days, [$dayNum]));
                } else {
                    $days[] = $dayNum;
                    $days = Support::normalizeWeekdays($days);
                }
            }
        }

        $payload['days'] = $days;
        $this->setState($chatId, 'med_days', $payload);
        if ($days !== $prevDays) {
            $this->telegram->editAndAnswer(
                $chatId,
                $messageId,
                $this->buildWeekdaysPrompt($payload, $lang),
                $this->buildWeekdaysKeyboard($days, $lang),
                $callbackId
            );
            return;
        }
        $this->telegram->answerCallbackQuery($callbackId);
    }

    /**
     * @param array<string, mixed> $user
     */
    private function handleTimeCallback(string $callbackId, array $user, int $messageId, string $action): void
    {
        $chatId = (int) $user['telegram_chat_id'];
        $lang = $this->userLang($user);
        $state = $this->getState($chatId);
        if ($state === null || $state['step'] !== 'med_times') {
            $this->telegram->answerCallbackQuery($callbackId, 'Bu amal eskirgan. Qaytadan boshlang.');
            return;
        }

        $payload = $state['payload'];
        $times = is_array($payload['times'] ?? null) ? $payload['times'] : [];

        if ($action === 'days') {
            $days = Support::normalizeWeekdays(is_array($payload['days'] ?? null) ? $payload['days'] : [1, 2, 3, 4, 5, 6, 7]);
            $payload['days'] = $days !== [] ? $days : [1, 2, 3, 4, 5, 6, 7];
            $this->setState($chatId, 'med_days', $payload);
            $this->telegram->editAndAnswer(
                $chatId,
                $messageId,
                $this->buildWeekdaysPrompt($payload, $lang),
                $this->buildWeekdaysKeyboard($payload['days'], $lang),
                $callbackId
            );
            return;
        }

        if ($action === 'save') {
            if ($times === []) {
                $this->telegram->answerCallbackQuery($callbackId, $lang === 'ru' ? 'Выберите хотя бы 1 время!' : ($lang === 'en' ? 'Select at least 1 time!' : 'Kamida 1 ta vaqt tanlang yoki yozing!'), true);
                return;
            }
            $payload['times'] = $times;
            if (empty($payload['days'])) {
                $payload['days'] = [1, 2, 3, 4, 5, 6, 7];
            }
            // If course_days was already extracted from text, save directly without extra step!
            if (!empty($payload['course_days'])) {
                $courseDays = (int) $payload['course_days'];
                $this->saveMedicationFromPayload($user, $payload);
                $this->clearState($chatId);
                $this->telegram->answerCallbackQuery($callbackId, 'Saqlandi ✅');
                $this->telegram->editMessageText($chatId, $messageId, $this->buildSavedSummary($user, $payload, $courseDays, $lang));
                $this->telegram->sendMessage($chatId, $this->afterSaveHint($lang), $this->mainMenuKeyboard($lang));
                return;
            }
            $payload['stock_count'] = $payload['stock_count'] ?? null;
            $this->setState($chatId, 'med_course', $payload);
            $this->telegram->editAndAnswer(
                $chatId,
                $messageId,
                $this->buildCoursePrompt($payload, $lang),
                $this->buildCourseKeyboard($lang),
                $callbackId
            );
            return;
        }

        $timePage = (int) ($payload['time_page'] ?? 6);
        if (str_starts_with($action, 'page:')) {
            $nextPage = (int) substr($action, 5);
            if (in_array($nextPage, [0, 6, 12, 18], true)) {
                $timePage = $nextPage;
                $payload['time_page'] = $timePage;
            }
            $this->setState($chatId, 'med_times', $payload);
            $this->telegram->editAndAnswer(
                $chatId,
                $messageId,
                $this->buildTimesPrompt($payload, $lang),
                $this->buildTimesKeyboard($times, $lang, $timePage),
                $callbackId
            );
            return;
        }

        if (str_starts_with($action, 'p:')) {
            $presetTimes = Support::parseTimesInput(substr($action, 2));
            if ($presetTimes !== []) {
                $times = $presetTimes;
                sort($times);
            }
        } elseif ($action === 'clear') {
            $times = [];
        } elseif (preg_match('/^\d{2}:\d{2}$/', $action)) {
            if (in_array($action, $times, true)) {
                $times = array_values(array_diff($times, [$action]));
            } else {
                $times[] = $action;
                sort($times);
            }
        }

        $payload['times'] = $times;
        $payload['time_page'] = $timePage;
        $this->setState($chatId, 'med_times', $payload);
        $this->telegram->editAndAnswer(
            $chatId,
            $messageId,
            $this->buildTimesPrompt($payload, $lang),
            $this->buildTimesKeyboard($times, $lang, $timePage),
            $callbackId
        );
    }

    /**
     * @param array<string, mixed> $user
     */
    private function handleReminderAck(string $callbackId, array $user, int $messageId, string $data): void
    {
        $parts = explode(':', $data);
        if (count($parts) !== 3) {
            $this->telegram->answerCallbackQuery($callbackId);
            return;
        }

        [, $logRef, $action] = $parts;
        $chatId = (int) $user['telegram_chat_id'];
        $name = Support::escape((string) ($user['patient_name'] ?? 'foydalanuvchi'));

        if ($logRef === 'test') {
            $reply = match ($action) {
                'taken' => "✅ Barakalla, <b>{$name}</b>! (Test tasdiq: dori ichilgani belgilandi)",
                'snooze' => "⏰ Xo‘p, <b>{$name}</b>! (Test rejim: 10 daqiqadan keyin qayta eslatiladi)",
                'skip' => "❌ Belgilandi (Test rejim: ichilmadi)",
                default => 'Qabul qilindi',
            };
            $this->telegram->answerCallbackQuery($callbackId, 'Test javob qabul qilindi');
            $this->telegram->editMessageText($chatId, $messageId, $reply);
            return;
        }

        $logId = (int) $logRef;
        $stmt = $this->pdo->prepare('SELECT * FROM reminder_logs WHERE id = :id AND user_id = :user_id');
        $stmt->execute([':id' => $logId, ':user_id' => $user['id']]);
        $log = $stmt->fetch();

        if (!$log) {
            $this->telegram->answerCallbackQuery($callbackId, 'Eslatma topilmadi.');
            return;
        }

        $nowUtc = Support::nowUtc();
        $medItems = json_decode((string) $log['medications_snapshot'], true);
        $medTitles = is_array($medItems)
            ? implode(', ', array_map(static fn (array $m): string => (string) ($m['title'] ?? ''), $medItems))
            : 'Dori';
        $lang = $this->userLang($user);

        $result = $this->applyReminderAction($log, $action, $name, $medTitles, $lang, $nowUtc);
        if (!$result['ok']) {
            $this->telegram->answerCallbackQuery($callbackId, $result['toast'], true);
            return;
        }

        $this->telegram->answerCallbackQuery($callbackId, $result['toast']);
        $this->telegram->editMessageText($chatId, $messageId, $result['message']);
    }

    /**
     * @param array<string, mixed> $log
     * @return array{ok: bool, toast: string, message: string}
     */
    private function applyReminderAction(
        array $log,
        string $action,
        string $escapedName,
        string $medTitles,
        string $lang,
        string $nowUtc
    ): array {
        $logId = (int) $log['id'];
        $schedTime = Support::escape((string) $log['scheduled_time']);
        $titlesEsc = Support::escape($medTitles);

        if ($action === 'taken') {
            // Atomic transition prevents double stock decrement on rapid double-taps
            $upd = $this->pdo->prepare(
                "UPDATE reminder_logs SET status = :status, next_retry_at_utc = NULL, confirmed_at_utc = :confirmed, updated_at_utc = :now
                 WHERE id = :id AND status <> 'taken'"
            );
            $upd->execute([
                ':status' => 'taken',
                ':confirmed' => $nowUtc,
                ':now' => $nowUtc,
                ':id' => $logId,
            ]);

            $alertText = '';
            if ($upd->rowCount() > 0) {
                $snapshot = json_decode((string) $log['medications_snapshot'], true);
                $lowAlerts = Support::decrementStockFromSnapshot(
                    $this->pdo,
                    (int) $log['user_id'],
                    is_array($snapshot) ? $snapshot : []
                );
                foreach ($lowAlerts as $al) {
                    $t = Support::escape($al['title']);
                    $alertText .= match ($lang) {
                        'ru' => "\n\n⚠️ <b>Заканчивается:</b> {$t} (осталось {$al['stock_count']} шт., ~{$al['days_left']} дн.)",
                        'en' => "\n\n⚠️ <b>Running low:</b> {$t} ({$al['stock_count']} left, ~{$al['days_left']} days)",
                        default => "\n\n⚠️ <b>Dori tugayapti:</b> {$t} ({$al['stock_count']} dona qoldi, ~{$al['days_left']} kunlik)",
                    };
                }
            }

            return [
                'ok' => true,
                'toast' => match ($lang) {
                    'ru' => 'Отмечено! Будьте здоровы!',
                    'en' => 'Marked as taken! Stay healthy!',
                    default => 'Barakalla! Sog‘ bo‘ling!',
                },
                'message' => (match ($lang) {
                    'ru' => "✅ Отлично, <b>{$escapedName}</b>!\n\n<b>{$titlesEsc}</b> ({$schedTime}) отмечено как принятое. Будьте здоровы!",
                    'en' => "✅ Great job, <b>{$escapedName}</b>!\n\n<b>{$titlesEsc}</b> ({$schedTime}) marked as taken. Stay healthy!",
                    default => "✅ Barakalla, <b>{$escapedName}</b>!\n\n<b>{$titlesEsc}</b> ({$schedTime}) ichilgani belgilandi. Sog‘ bo‘ling!",
                }) . $alertText,
            ];
        }

        if ($action === 'snooze') {
            $snoozeMin = Env::getInt('REMINDER_SNOOZE_MIN', 10);
            $snoozeCount = (int) $log['snooze_count'] + 1;
            if ($snoozeCount > 2) {
                return [
                    'ok' => false,
                    'toast' => match ($lang) {
                        'ru' => 'Можно отложить максимум 2 раза.',
                        'en' => 'You can snooze at most 2 times.',
                        default => 'Maksimal 2 marta kechiktirish mumkin.',
                    },
                    'message' => '',
                ];
            }
            $nextRetryUtc = gmdate('Y-m-d H:i:s', time() + ($snoozeMin * 60));
            $upd = $this->pdo->prepare(
                'UPDATE reminder_logs SET status = :status, snooze_count = :sc, next_retry_at_utc = :next, updated_at_utc = :now WHERE id = :id'
            );
            $upd->execute([
                ':status' => 'snoozed',
                ':sc' => $snoozeCount,
                ':next' => $nextRetryUtc,
                ':now' => $nowUtc,
                ':id' => $logId,
            ]);
            return [
                'ok' => true,
                'toast' => match ($lang) {
                    'ru' => "Напомню через {$snoozeMin} мин",
                    'en' => "I'll remind you in {$snoozeMin} min",
                    default => "{$snoozeMin} daqiqadan keyin eslataman",
                },
                'message' => match ($lang) {
                    'ru' => "⏰ Хорошо, <b>{$escapedName}</b>! Напомню принять <b>{$titlesEsc}</b> через {$snoozeMin} минут.",
                    'en' => "⏰ Okay, <b>{$escapedName}</b>! I’ll remind you to take <b>{$titlesEsc}</b> in {$snoozeMin} minutes.",
                    default => "⏰ Xo‘p, <b>{$escapedName}</b>! <b>{$titlesEsc}</b> ni ichishni {$snoozeMin} daqiqadan keyin yana eslataman.",
                },
            ];
        }

        if ($action === 'skip') {
            $upd = $this->pdo->prepare(
                'UPDATE reminder_logs SET status = :status, next_retry_at_utc = NULL, confirmed_at_utc = :confirmed, updated_at_utc = :now WHERE id = :id'
            );
            $upd->execute([
                ':status' => 'skipped',
                ':confirmed' => $nowUtc,
                ':now' => $nowUtc,
                ':id' => $logId,
            ]);
            return [
                'ok' => true,
                'toast' => match ($lang) {
                    'ru' => 'Отмечено как пропущенное',
                    'en' => 'Marked as skipped',
                    default => 'Ichilmadi deb belgilandi',
                },
                'message' => match ($lang) {
                    'ru' => "❌ <b>{$escapedName}</b>, <b>{$titlesEsc}</b> ({$schedTime}) — отмечено как не принято.",
                    'en' => "❌ <b>{$escapedName}</b>, <b>{$titlesEsc}</b> ({$schedTime}) — marked as skipped.",
                    default => "❌ <b>{$escapedName}</b>, <b>{$titlesEsc}</b> ({$schedTime}) — bugun ichilmadi deb belgilandi.",
                },
            ];
        }

        return ['ok' => false, 'toast' => 'OK', 'message' => ''];
    }

    /**
     * @param array<string, mixed> $user
     */
    private function sendMedicationList(array $user): void
    {
        $chatId = (int) $user['telegram_chat_id'];
        $lang = $this->userLang($user);
        $stmt = $this->pdo->prepare('SELECT * FROM medications WHERE user_id = :uid ORDER BY id ASC');
        $stmt->execute([':uid' => $user['id']]);
        $meds = $stmt->fetchAll();

        if ($meds === []) {
            $empty = match ($lang) {
                'ru' => "Лекарства ещё не добавлены.\n\nНажмите <b>«💊 Добавить лекарство»</b> или отправьте 🎙 голосовое сообщение.",
                'en' => "No medicines added yet.\n\nTap <b>“💊 Add medicine”</b> or send a 🎙 voice message.",
                default => "Hozircha hech qanday dori kiritilmagan.\n\nQo‘shish uchun <b>«💊 Dori qo‘shish»</b> tugmasini bosing yoki 🎙 ovozli xabar yuboring.",
            };
            $this->telegram->sendMessage($chatId, $empty, $this->mainMenuKeyboard($lang));
            return;
        }

        $header = match ($lang) {
            'ru' => sprintf("📋 <b>%s — список лекарств:</b>", Support::escape((string) $user['patient_name'])),
            'en' => sprintf("📋 <b>%s — medicines:</b>", Support::escape((string) $user['patient_name'])),
            default => sprintf("📋 <b>%s — dorilar ro‘yxati:</b>", Support::escape((string) $user['patient_name'])),
        };
        $this->telegram->sendMessage($chatId, $header, $this->mainMenuKeyboard($lang));

        // Batch-fetch all medication times in 1 query (eliminates N+1 slowdown for users with many meds)
        $medIds = array_map(static fn (array $m): int => (int) $m['id'], $meds);
        $timesByMed = [];
        if ($medIds !== []) {
            $in = implode(',', array_fill(0, count($medIds), '?'));
            $timeStmt = $this->pdo->prepare(
                "SELECT medication_id, time_local FROM medication_times WHERE medication_id IN ({$in}) ORDER BY time_local ASC"
            );
            $timeStmt->execute($medIds);
            foreach ($timeStmt->fetchAll() as $tr) {
                $timesByMed[(int) $tr['medication_id']][] = (string) $tr['time_local'];
            }
        }
        foreach ($meds as $idx => $med) {
            $times = $timesByMed[(int) $med['id']] ?? [];
            $built = $this->buildMedicationCard($med, $times, $lang);
            $this->telegram->sendMessage(
                $chatId,
                sprintf("<b>%d.</b> %s", $idx + 1, $built['text']),
                $built['markup']
            );
        }
    }

    /**
     * @param array<string, mixed> $med
     * @param array<int, string> $times
     * @return array{text: string, markup: array<string, mixed>}
     */
    private function buildMedicationCard(array $med, array $times, string $lang): array
    {
        $isActive = (int) $med['is_active'] === 1;
        $statusBadge = $isActive
            ? ($lang === 'ru' ? '🟢 Активно' : ($lang === 'en' ? '🟢 Active' : '🟢 Faol'))
            : ($lang === 'ru' ? '⏸ Пауза' : ($lang === 'en' ? '⏸ Paused' : '⏸ To‘xtatilgan'));

        $card = sprintf("<b>%s</b> (%s)\n", Support::escape((string) $med['title']), $statusBadge);
        if (!empty($med['dose_text'])) {
            $doseLbl = $lang === 'ru' ? 'Доза' : ($lang === 'en' ? 'Dose' : 'Doza');
            $card .= sprintf("📝 %s: %s\n", $doseLbl, Support::escape((string) $med['dose_text']));
        }
        $daysLbl = $lang === 'ru' ? 'Дни' : ($lang === 'en' ? 'Days' : 'Kunlar');
        $timeLbl = $lang === 'ru' ? 'Время' : ($lang === 'en' ? 'Times' : 'Vaqtlar');
        $card .= sprintf("📅 %s: %s\n", $daysLbl, Support::escape(Support::formatWeekdays((string) $med['weekdays_csv'], $lang)));
        $card .= sprintf("⏰ %s: %s", $timeLbl, Support::escape(implode(', ', $times)));
        if ($med['stock_count'] !== null) {
            $sc = (int) $med['stock_count'];
            $days = Support::normalizeWeekdays(explode(',', (string) $med['weekdays_csv']));
            $est = Support::stockEstimate($sc, $days, $times);
            $badge = $est['is_low_stock'] ? '⚠️' : '📦';
            $stockLbl = $lang === 'ru' ? 'Остаток' : ($lang === 'en' ? 'Stock' : 'Qoldiq');
            $unit = $lang === 'ru' ? 'шт.' : ($lang === 'en' ? 'pcs' : 'dona');
            $dayWord = $lang === 'ru' ? 'дн.' : ($lang === 'en' ? 'd' : 'kun');
            $card .= sprintf("\n%s %s: <b>%d %s</b>%s", $badge, $stockLbl, $sc, $unit, $est['days_left'] !== null ? " (~{$est['days_left']} {$dayWord})" : '');
        }

        if (!empty($med['end_date'])) {
            $courseLbl = $lang === 'ru' ? 'Курс до' : ($lang === 'en' ? 'Until' : 'Kurs muddati');
            $card .= sprintf("\n📆 %s: <b>%s</b>", $courseLbl, Support::escape((string) $med['end_date']));
        } else {
            $courseLbl = $lang === 'ru' ? 'Курс' : ($lang === 'en' ? 'Course' : 'Kurs');
            $ongLbl = $lang === 'ru' ? '♾ Постоянно' : ($lang === 'en' ? '♾ Ongoing' : '♾ Muntazam (doimiy)');
            $card .= sprintf("\n📆 %s: <b>%s</b>", $courseLbl, $ongLbl);
        }

        $toggleText = $isActive
            ? ($lang === 'ru' ? '⏸ Пауза' : ($lang === 'en' ? '⏸ Pause' : '⏸ To‘xtatish'))
            : ($lang === 'ru' ? '▶️ Включить' : ($lang === 'en' ? '▶️ Resume' : '▶️ Yoqish'));
        $editText = $lang === 'ru' ? '✏️ Изменить' : ($lang === 'en' ? '✏️ Edit' : '✏️ Tahrirlash');
        $delText = $lang === 'ru' ? '🗑 Удалить' : ($lang === 'en' ? '🗑 Delete' : '🗑 O‘chirish');
        $buttons = [
            [
                ['text' => $toggleText, 'callback_data' => 'med_toggle:' . $med['id']],
                ['text' => $editText, 'callback_data' => 'med_edit:' . $med['id'] . ':menu'],
                ['text' => $delText, 'callback_data' => 'med_delete:' . $med['id']],
            ],
        ];
        $buttons[] = [
            [
                'text' => $med['stock_count'] !== null
                    ? ($lang === 'ru' ? '➕ Пополнить +10 шт.' : ($lang === 'en' ? '➕ Restock +10' : '➕ Qoldiq +10 dona'))
                    : ($lang === 'ru' ? '📦 Указать остаток (+10)' : ($lang === 'en' ? '📦 Start stock (+10)' : '📦 Qoldiq belgilash (+10)')),
                'callback_data' => 'med_restock:' . $med['id'] . ':10',
            ],
        ];

        return ['text' => $card, 'markup' => ['inline_keyboard' => $buttons]];
    }

    /**
     * @param array<string, mixed> $user
     */
    private function toggleMedication(string $callbackId, array $user, int $messageId, int $medId): void
    {
        $lang = $this->userLang($user);
        $stmt = $this->pdo->prepare('SELECT * FROM medications WHERE id = :id AND user_id = :uid');
        $stmt->execute([':id' => $medId, ':uid' => $user['id']]);
        $med = $stmt->fetch();
        if (!$med) {
            $this->telegram->answerCallbackQuery($callbackId, $lang === 'ru' ? 'Не найдено.' : ($lang === 'en' ? 'Not found.' : 'Dori topilmadi.'));
            return;
        }

        $nextActive = ((int) $med['is_active'] === 1) ? 0 : 1;
        $upd = $this->pdo->prepare('UPDATE medications SET is_active = :active, updated_at = :now WHERE id = :id AND user_id = :uid');
        $upd->execute([':active' => $nextActive, ':now' => Support::nowUtc(), ':id' => $medId, ':uid' => (int) $user['id']]);
        $med['is_active'] = $nextActive;

        $msg = $nextActive === 1
            ? ($lang === 'ru' ? 'Включено ▶️' : ($lang === 'en' ? 'Resumed ▶️' : 'Dori eslatmasi yoqildi ▶️'))
            : ($lang === 'ru' ? 'На паузе ⏸' : ($lang === 'en' ? 'Paused ⏸' : 'Dori eslatmasi to‘xtatildi ⏸'));
        $this->telegram->answerCallbackQuery($callbackId, $msg);

        $timeStmt = $this->pdo->prepare('SELECT time_local FROM medication_times WHERE medication_id = :mid ORDER BY time_local ASC');
        $timeStmt->execute([':mid' => $medId]);
        $times = array_column($timeStmt->fetchAll(), 'time_local');
        $built = $this->buildMedicationCard($med, $times, $lang);
        $this->telegram->editMessageText((int) $user['telegram_chat_id'], $messageId, $built['text'], $built['markup']);
    }

    /**
     * @param array<string, mixed> $user
     */
    private function restockMedication(string $callbackId, array $user, int $messageId, int $medId, int $delta): void
    {
        $lang = $this->userLang($user);
        $stmt = $this->pdo->prepare('SELECT * FROM medications WHERE id = :id AND user_id = :uid');
        $stmt->execute([':id' => $medId, ':uid' => $user['id']]);
        $med = $stmt->fetch();
        if (!$med) {
            $this->telegram->answerCallbackQuery($callbackId, $lang === 'ru' ? 'Не найдено.' : ($lang === 'en' ? 'Not found.' : 'Dori topilmadi.'));
            return;
        }

        $nextStock = max(0, (int) ($med['stock_count'] ?? 0) + $delta);
        $upd = $this->pdo->prepare('UPDATE medications SET stock_count = :sc, updated_at = :now WHERE id = :id AND user_id = :uid');
        $upd->execute([':sc' => $nextStock, ':now' => Support::nowUtc(), ':id' => $medId, ':uid' => (int) $user['id']]);
        $med['stock_count'] = $nextStock;

        $toast = $lang === 'ru'
            ? "Остаток: {$nextStock} шт."
            : ($lang === 'en' ? "Stock: {$nextStock} pcs" : "Qoldiq: {$nextStock} dona");
        $this->telegram->answerCallbackQuery($callbackId, $toast);

        $timeStmt = $this->pdo->prepare('SELECT time_local FROM medication_times WHERE medication_id = :mid ORDER BY time_local ASC');
        $timeStmt->execute([':mid' => $medId]);
        $times = array_column($timeStmt->fetchAll(), 'time_local');
        $built = $this->buildMedicationCard($med, $times, $lang);
        $this->telegram->editMessageText((int) $user['telegram_chat_id'], $messageId, $built['text'], $built['markup']);
    }

    /**
     * @param array<string, mixed> $user
     */
    private function deleteMedication(string $callbackId, array $user, int $messageId, int $medId): void
    {
        $titleStmt = $this->pdo->prepare('SELECT title FROM medications WHERE id = :id AND user_id = :uid');
        $titleStmt->execute([':id' => $medId, ':uid' => $user['id']]);
        $title = (string) ($titleStmt->fetchColumn() ?: 'Dori');

        $stmt = $this->pdo->prepare('DELETE FROM medications WHERE id = :id AND user_id = :uid');
        $stmt->execute([':id' => $medId, ':uid' => $user['id']]);

        $this->telegram->answerCallbackQuery($callbackId, 'Dori o‘chirildi 🗑');
        $this->telegram->editMessageText(
            (int) $user['telegram_chat_id'],
            $messageId,
            sprintf('🗑 <i>«%s» o‘chirildi.</i>', Support::escape($title))
        );
    }

    /**
     * @param array<string, mixed> $user
     */
    private function sendDailyReport(array $user): void
    {
        $chatId = (int) $user['telegram_chat_id'];
        $localNow = Support::userLocalNow((string) $user['timezone']);
        $todayDate = $localNow->format('Y-m-d');
        $todayWeekday = (int) $localNow->format('N');

        // Fetch active meds for today
        $stmt = $this->pdo->prepare(
            'SELECT m.id, m.title, m.dose_text, m.weekdays_csv, mt.time_local
             FROM medications m
             INNER JOIN medication_times mt ON mt.medication_id = m.id
             WHERE m.user_id = :uid AND m.is_active = 1
             ORDER BY mt.time_local ASC, m.id ASC'
        );
        $stmt->execute([':uid' => $user['id']]);
        $rows = $stmt->fetchAll();

        $slots = [];
        foreach ($rows as $row) {
            $days = Support::normalizeWeekdays(explode(',', (string) $row['weekdays_csv']));
            if (!in_array($todayWeekday, $days, true)) {
                continue;
            }
            $time = (string) $row['time_local'];
            $slots[$time][] = $row;
        }

        // Fetch today's reminder logs
        $logStmt = $this->pdo->prepare(
            'SELECT scheduled_time, status FROM reminder_logs WHERE user_id = :uid AND scheduled_date = :d'
        );
        $logStmt->execute([':uid' => $user['id'], ':d' => $todayDate]);
        $statusByTime = [];
        foreach ($logStmt->fetchAll() as $log) {
            $statusByTime[(string) $log['scheduled_time']] = (string) $log['status'];
        }

        $name = Support::escape((string) $user['patient_name']);
        $labels = Support::weekdayLabels();
        $lines = [
            sprintf("📊 <b>Bugungi jadval (%s, %s)</b>", $todayDate, $labels[$todayWeekday]),
            sprintf("👤 <b>Bemor:</b> %s", $name),
            '',
        ];

        if ($slots === []) {
            $lines[] = 'Bugun uchun rejalashtirilgan dori yo‘q.';
        } else {
            foreach ($slots as $time => $items) {
                $status = $statusByTime[$time] ?? 'pending';
                $icon = match ($status) {
                    'taken' => '✅ Ichilgan',
                    'skipped' => '❌ Ichilmagan',
                    'snoozed' => '⏰ Kechiktirilgan',
                    'missed' => '⚠️ Javob berilmagan',
                    'sent' => '📩 Yuborilgan (javob kutilmoqda)',
                    default => '⏳ Rejada',
                };
                $names = implode(', ', array_map(static fn (array $m): string => Support::escape((string) $m['title']), $items));
                $lines[] = sprintf('• <b>%s</b> — %s (%s)', Support::escape((string) $time), $names, $icon);
            }
        }

        // 7-day summary
        $sinceDate = $localNow->modify('-6 days')->format('Y-m-d');
        $statStmt = $this->pdo->prepare(
            'SELECT status, COUNT(*) AS cnt FROM reminder_logs WHERE user_id = :uid AND scheduled_date >= :since GROUP BY status'
        );
        $statStmt->execute([':uid' => $user['id'], ':since' => $sinceDate]);
        $total = 0;
        $taken = 0;
        foreach ($statStmt->fetchAll() as $st) {
            $cnt = (int) $st['cnt'];
            $total += $cnt;
            if ($st['status'] === 'taken') {
                $taken += $cnt;
            }
        }

        $lines[] = '';
        if ($total > 0) {
            $pct = (int) round(($taken / $total) * 100);
            $lines[] = sprintf('📈 <b>Oxirgi 7 kun:</b> %d/%d (%d%%) vaqtida ichilgan.', $taken, $total, $pct);
        } else {
            $lines[] = '📈 <b>Oxirgi 7 kun:</b> Hali eslatmalar tarixi yo‘q.';
        }

        $since30 = $localNow->modify('-29 days')->format('Y-m-d');
        $stat30 = $this->pdo->prepare(
            'SELECT status, COUNT(*) AS cnt FROM reminder_logs WHERE user_id = :uid AND scheduled_date >= :since GROUP BY status'
        );
        $stat30->execute([':uid' => $user['id'], ':since' => $since30]);
        $t30 = 0; $ok30 = 0;
        foreach ($stat30->fetchAll() as $st30) {
            $t30 += (int) $st30['cnt'];
            if ($st30['status'] === 'taken') $ok30 += (int) $st30['cnt'];
        }
        if ($t30 > 0) {
            $pct30 = (int) round(($ok30 / $t30) * 100);
            $lines[] = sprintf('🗓 <b>Oxirgi 30 kun:</b> %d/%d (%d%%)', $ok30, $t30, $pct30);
        }

        $this->telegram->sendMessage($chatId, implode("\n", $lines), [
            'inline_keyboard' => [
                [['text' => '📄 Shifokor uchun jadval', 'callback_data' => 'report_export']],
            ],
        ]);
    }

    /**
     * @param array<string, mixed> $user
     */
    private function sendTestReminder(array $user): void
    {
        $chatId = (int) $user['telegram_chat_id'];
        $stmt = $this->pdo->prepare(
            'SELECT title, dose_text FROM medications WHERE user_id = :uid AND is_active = 1 ORDER BY id ASC LIMIT 2'
        );
        $stmt->execute([':uid' => $user['id']]);
        $items = $stmt->fetchAll();

        if ($items === []) {
            $items = [
                ['title' => 'Kardiomagnil (namuna)', 'dose_text' => '1 ta tabletka, ovqatdan keyin'],
            ];
        }

        $lang = $this->userLang($user);
        $text = Support::buildReminderMessage((string) $user['patient_name'], $items, 1, true, $lang);
        $this->telegram->sendMessage($chatId, $text, Support::reminderKeyboard('test', $lang));

        // Send fluent AI neural voice message right after the text reminder (auto male/female from name)
        try {
            $preferredGender = (string) ($user['voice_gender'] ?? 'auto');
            $gender = in_array($preferredGender, ['male', 'female'], true)
                ? $preferredGender
                : $this->voiceService->detectGenderFromName((string) $user['patient_name']);
            $script = $this->voiceService->buildCallScript((string) $user['patient_name'], $items, $lang);
            $audio = $this->voiceService->synthesizeNeuralAudio($script, $lang, $gender);
            if ($audio !== null && is_file($audio['path'])) {
                $title = $lang === 'ru' ? 'Голосовое напоминание (тест)' : ($lang === 'en' ? 'Voice reminder (test)' : 'AI ovozli eslatma (test)');
                $this->telegram->sendAudio($chatId, $audio['path'], '', $title, 'Dori Vaqti AI');
            }
        } catch (Throwable $e) {
            error_log('[DoriBot] Test voice reminder skipped: ' . $e->getMessage());
        }
    }

    /**
     * @param array<string, mixed> $user
     * @param array<string, mixed> $contact
     */
    private function handleContactMessage(array $user, array $contact): void
    {
        $chatId = (int) $user['telegram_chat_id'];
        $lang = $this->userLang($user);
        $phone = preg_replace('/[^\d+]/', '', (string) ($contact['phone_number'] ?? '')) ?? '';
        if ($phone === '') {
            return;
        }
        if (!str_starts_with($phone, '+')) {
            $phone = '+' . $phone;
        }
        $upd = $this->pdo->prepare('UPDATE users SET phone = :phone, updated_at = :now WHERE id = :id');
        $upd->execute([':phone' => $phone, ':now' => Support::nowUtc(), ':id' => $user['id']]);
        $user['phone'] = $phone;
        if (empty($user['patient_name'])) {
            $this->askForPatientName($chatId, true);
            return;
        }
        $this->clearState($chatId);
        $msg = match ($lang) {
            'ru' => "✅ Номер телефона сохранён: <b>{$phone}</b>",
            'en' => "✅ Phone number saved: <b>{$phone}</b>",
            default => "✅ Telefon raqamingiz saqlandi: <b>{$phone}</b>",
        };
        $this->telegram->sendMessage($chatId, $msg, $this->mainMenuKeyboard($lang));
    }

    /**
     * @param array<string, mixed> $user
     */
    private function sendSettings(array $user, int $editMessageId = 0): void
    {
        $chatId = (int) $user['telegram_chat_id'];
        $lang = $this->userLang($user);
        $voiceGender = (string) ($user['voice_gender'] ?? 'auto');
        $phone = !empty($user['phone']) ? Support::escape((string) $user['phone']) : ($lang === 'ru' ? 'не указан' : ($lang === 'en' ? 'not set' : 'kiritilmagan'));

        $langName = match ($lang) {
            'ru' => '🇷🇺 Русский',
            'en' => '🇬🇧 English',
            default => '🇺🇿 O‘zbekcha',
        };
        $voiceName = match ($voiceGender) {
            'male' => $lang === 'ru' ? '👨 Мужской' : ($lang === 'en' ? '👨 Male' : '👨 Erkak'),
            'female' => $lang === 'ru' ? '👩 Женский' : ($lang === 'en' ? '👩 Female' : '👩 Ayol'),
            default => $lang === 'ru' ? '✨ Авто (по имени)' : ($lang === 'en' ? '✨ Auto (by name)' : '✨ Avto (ismga qarab)'),
        };

        $cgLabel = !empty($user['caregiver_chat_id']) ? '<code>' . (int) $user['caregiver_chat_id'] . '</code>' : ($lang === 'ru' ? 'нет' : ($lang === 'en' ? 'none' : 'biriktirilmagan'));
        $quietLabel = (!empty($user['quiet_start']) && !empty($user['quiet_end'])) ? Support::escape($user['quiet_start'] . '–' . $user['quiet_end']) : ($lang === 'ru' ? 'выкл.' : ($lang === 'en' ? 'off' : 'o‘chiq'));

        $nameDisp = !empty($user['patient_name']) ? Support::escape((string) $user['patient_name']) : ($lang === 'ru' ? 'не указано' : ($lang === 'en' ? 'not set' : 'kiritilmagan'));
        $text = match ($lang) {
            'ru' => "⚙️ <b>Настройки</b>\n\n"
                . "👤 <b>Имя:</b> {$nameDisp}\n"
                . "🌐 <b>Язык:</b> {$langName}\n"
                . "🎙 <b>Голос AI:</b> {$voiceName}\n"
                . "📱 <b>Телефон:</b> {$phone}\n"
                . "🌙 <b>Тихие часы:</b> {$quietLabel}\n"
                . "👨‍👩‍👧 <b>Близкий человек:</b> {$cgLabel}",
            'en' => "⚙️ <b>Settings</b>\n\n"
                . "👤 <b>Name:</b> {$nameDisp}\n"
                . "🌐 <b>Language:</b> {$langName}\n"
                . "🎙 <b>AI voice:</b> {$voiceName}\n"
                . "📱 <b>Phone:</b> {$phone}\n"
                . "🌙 <b>Quiet hours:</b> {$quietLabel}\n"
                . "👨‍👩‍👧 <b>Caregiver ID:</b> {$cgLabel}",
            default => "⚙️ <b>Sozlamalar</b>\n\n"
                . "👤 <b>Ism:</b> {$nameDisp}\n"
                . "🌐 <b>Til:</b> {$langName}\n"
                . "🎙 <b>AI ovoz turi:</b> {$voiceName}\n"
                . "📱 <b>Telefon:</b> {$phone}\n"
                . "🌙 <b>Jim soatlar:</b> {$quietLabel}\n"
                . "👨‍👩‍👧 <b>Yaqin inson:</b> {$cgLabel}",
        };

        $mark = static fn (bool $active, string $label): string => $active ? "✅ {$label}" : $label;
        $rows = [
            [
                ['text' => $mark($lang === 'uz', '🇺🇿 UZ'), 'callback_data' => 'set_lang:uz'],
                ['text' => $mark($lang === 'ru', '🇷🇺 RU'), 'callback_data' => 'set_lang:ru'],
                ['text' => $mark($lang === 'en', '🇬🇧 EN'), 'callback_data' => 'set_lang:en'],
            ],
            [
                ['text' => $mark($voiceGender === 'auto', $lang === 'ru' ? 'Авто' : ($lang === 'en' ? 'Auto' : 'Avto')), 'callback_data' => 'set_voice:auto'],
                ['text' => $mark($voiceGender === 'male', $lang === 'ru' ? 'Муж.' : ($lang === 'en' ? 'Male' : 'Erkak')), 'callback_data' => 'set_voice:male'],
                ['text' => $mark($voiceGender === 'female', $lang === 'ru' ? 'Жен.' : ($lang === 'en' ? 'Female' : 'Ayol')), 'callback_data' => 'set_voice:female'],
            ],
            [
                ['text' => $lang === 'ru' ? '👤 Имя' : ($lang === 'en' ? '👤 Name' : '👤 Ism'), 'callback_data' => 'ask_name'],
                ['text' => $lang === 'ru' ? '📱 Телефон' : ($lang === 'en' ? '📱 Phone' : '📱 Telefon'), 'callback_data' => 'ask_phone'],
            ],
            [
                ['text' => $lang === 'ru' ? '🎙 Озвучить' : ($lang === 'en' ? '🎙 Voice' : '🎙 Ovozni eshitish'), 'callback_data' => 'preview_voice'],
                ['text' => $lang === 'ru' ? '🌙 Тихие часы' : ($lang === 'en' ? '🌙 Quiet hours' : '🌙 Jim soatlar'), 'callback_data' => 'ask_quiet'],
            ],
            [
                ['text' => $lang === 'ru' ? '📊 Отчёт' : ($lang === 'en' ? '📊 Report' : '📊 Hisobot'), 'callback_data' => 'open_report'],
                ['text' => $lang === 'ru' ? '🔔 Тест' : ($lang === 'en' ? '🔔 Test' : '🔔 Test eslatma'), 'callback_data' => 'run_test'],
            ],
            [
                ['text' => $lang === 'ru' ? '👨‍👩‍👧 Близкий' : ($lang === 'en' ? '👨‍👩‍👧 Caregiver' : '👨‍👩‍👧 Yaqin inson'), 'callback_data' => 'ask_caregiver'],
                [
                    'text' => ((int) ($user['call_enabled'] ?? 1) === 1 ? '📞 ' : '🔕 ')
                        . ($lang === 'ru'
                            ? ((int) ($user['call_enabled'] ?? 1) === 1 ? 'Звонок: Вкл' : 'Звонок: Выкл')
                            : ($lang === 'en'
                                ? ((int) ($user['call_enabled'] ?? 1) === 1 ? 'Call: ON' : 'Call: OFF')
                                : ((int) ($user['call_enabled'] ?? 1) === 1 ? 'Qo‘ng‘iroq: Yoq' : 'Qo‘ng‘iroq: O‘ch'))),
                    'callback_data' => 'set_call:toggle',
                ],
            ],
        ];
        $miniAppUrl = trim(Env::get('MINIAPP_URL', ''));
        if (str_starts_with($miniAppUrl, 'https://')) {
            $rows[] = [
                [
                    'text' => $lang === 'ru' ? '📱 Открыть мини-приложение' : ($lang === 'en' ? '📱 Open Mini App' : '📱 Mini ilovani ochish'),
                    'web_app' => ['url' => $miniAppUrl],
                ],
            ];
        }
        $rows[] = [
            [
                'text' => $lang === 'ru' ? '🗑 Удалить все данные' : ($lang === 'en' ? '🗑 Delete all data' : '🗑 Hammasini o‘chirish'),
                'callback_data' => 'reset_all:ask',
            ],
        ];
        $markup = ['inline_keyboard' => $rows];

        if ($editMessageId > 0) {
            $this->telegram->editMessageText($chatId, $editMessageId, $text, $markup);
        } else {
            $this->telegram->sendMessage($chatId, $text, $markup);
        }
    }

    /**
     * @param array<string, mixed> $user
     */
    private function handleSetLangCallback(string $callbackId, array $user, int $messageId, string $nextLang): void
    {
        $lang = in_array($nextLang, ['uz', 'ru', 'en'], true) ? $nextLang : 'uz';
        $current = $this->userLang($user);
        $toast = match ($lang) {
            'ru' => 'Язык: Русский',
            'en' => 'Language: English',
            default => 'Til: O‘zbekcha',
        };
        $this->telegram->answerCallbackQuery($callbackId, $toast);
        if ($lang === $current) {
            return;
        }
        $this->updateUserLanguage((int) $user['id'], $lang);
        $user['lang'] = $lang;
        $this->sendSettings($user, $messageId);
        $this->telegram->sendMessage(
            (int) $user['telegram_chat_id'],
            $lang === 'ru' ? 'Меню обновлено!' : ($lang === 'en' ? 'Menu updated!' : 'Menyu yangilandi!'),
            $this->mainMenuKeyboard($lang)
        );
    }

    /**
     * @param array<string, mixed> $user
     */
    private function handleSetVoiceCallback(string $callbackId, array $user, int $messageId, string $nextGender): void
    {
        $gender = in_array($nextGender, ['auto', 'male', 'female'], true) ? $nextGender : 'auto';
        $current = (string) ($user['voice_gender'] ?? 'auto');
        $this->telegram->answerCallbackQuery($callbackId, 'OK');
        if ($gender === $current) {
            return;
        }
        $upd = $this->pdo->prepare('UPDATE users SET voice_gender = :vg, updated_at = :now WHERE id = :id');
        $upd->execute([':vg' => $gender, ':now' => Support::nowUtc(), ':id' => $user['id']]);
        $user['voice_gender'] = $gender;
        $this->sendSettings($user, $messageId);
    }

    private function askPhoneContact(int $chatId, string $lang): void
    {
        $this->setState($chatId, 'awaiting_phone', []);
        $btn = $lang === 'ru' ? '📱 Отправить мой номер' : ($lang === 'en' ? '📱 Send my phone number' : '📱 Raqamimni yuborish');
        $cancel = $lang === 'ru' ? '❌ Отмена' : ($lang === 'en' ? '❌ Cancel' : '❌ Bekor qilish');
        $prompt = match ($lang) {
            'ru' => 'Нажмите кнопку ниже, чтобы привязать номер телефона:',
            'en' => 'Tap the button below to share your phone number:',
            default => 'Telefon raqamingizni ulash uchun pastdagi tugmani bosing:',
        };
        $this->telegram->sendMessage($chatId, $prompt, [
            'keyboard' => [
                [['text' => $btn, 'request_contact' => true]],
                [['text' => $cancel]],
            ],
            'resize_keyboard' => true,
            'one_time_keyboard' => true,
        ]);
    }

    /**
     * @param array<string, mixed> $user
     */
    private function userLang(array $user): string
    {
        $lang = (string) ($user['lang'] ?? 'uz');
        return in_array($lang, ['uz', 'ru', 'en'], true) ? $lang : 'uz';
    }

    /**
     * @param array<string, mixed> $user
     * @param array<string, mixed> $message
     */
    private function handleVoiceMessage(array $user, array $message): void
    {
        $chatId = (int) $user['telegram_chat_id'];
        $lang = $this->userLang($user);

        if (!$this->stt->isConfigured()) {
            $this->telegram->sendMessage(
                $chatId,
                "🎙 <b>Ovozni matnga o‘girish (STT) hali ulanmagan.</b>\n\n"
                . ".env fayliga kamida bitta kalit qo‘shing:\n"
                . "• <code>UZBEKVOICE_API_KEY=...</code> (o‘zbekcha/ruscha STT)\n"
                . "• va/yoki <code>GEMINI_API_KEY=...</code> yoki <code>OPENAI_API_KEY=...</code>",
                empty($user['patient_name']) ? ['remove_keyboard' => true] : $this->mainMenuKeyboard($lang)
            );
            return;
        }

        $voice = is_array($message['voice'] ?? null)
            ? $message['voice']
            : (is_array($message['audio'] ?? null) ? $message['audio'] : []);
        $fileId = (string) ($voice['file_id'] ?? '');
        $mimeType = (string) ($voice['mime_type'] ?? 'audio/ogg');

        if ($fileId === '') {
            $this->telegram->sendMessage($chatId, 'Ovozli xabarni o‘qib bo‘lmadi. Qayta yuboring.');
            return;
        }

        // Give instant visual feedback (~117ms) while audio downloads and transcribes
        $statusMsgId = 0;
        try {
            $statusRes = $this->telegram->sendMessage(
                $chatId,
                $lang === 'ru' ? '🎙 Слушаю голосовое…' : '🎙 Ovoz o‘qilmoqda…'
            );
            $statusMsgId = (int) ($statusRes['result']['message_id'] ?? 0);
        } catch (Throwable) {
            // Non-fatal
        }

        $ext = match (true) {
            str_contains($mimeType, 'mpeg'), str_contains($mimeType, 'mp3') => 'mp3',
            str_contains($mimeType, 'wav') => 'wav',
            str_contains($mimeType, 'mp4'), str_contains($mimeType, 'm4a') => 'm4a',
            default => 'ogg',
        };
        $tmpFile = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'tmp'
            . DIRECTORY_SEPARATOR . sprintf('voice_%d_%s.%s', $chatId, uniqid('', true), $ext);

        try {
            $this->telegram->downloadFileTo($fileId, $tmpFile);
            $sttRes = $this->stt->transcribe($tmpFile, $mimeType, $lang);
        } catch (Throwable $e) {
            error_log('[DoriBot] Voice STT error: ' . $e->getMessage());
            $errText = $lang === 'ru'
                ? 'Не удалось распознать голос. Попробуйте сказать чётче или напишите текстом.'
                : 'Ovozni tanib bo‘lmadi. Iltimos, aniqroq gapirib qayta yuboring yoki matn bilan yozing.';
            if ($statusMsgId > 0) {
                $this->telegram->editMessageText($chatId, $statusMsgId, $errText);
            } else {
                $this->telegram->sendMessage($chatId, $errText);
            }
            return;
        } finally {
            if (is_file($tmpFile)) {
                @unlink($tmpFile);
            }
        }

        $transcript = $sttRes['text'];
        $state = $this->getState($chatId);

        // 1) Resolve pending delete-all confirmation ("Ha" / "Yo'q")
        if ($state !== null && $state['step'] === 'awaiting_confirm_delete') {
            $delFromMsg = max($statusMsgId, (int) ($message['message_id'] ?? 0));
            $this->handleDeleteConfirmReply($user, $transcript, $delFromMsg, $statusMsgId);
            return;
        }

        // 2) Delete-all / clear-chat ALWAYS overrides ANY state (awaiting_name, voice_recipe_times, etc.)!
        if ($this->isDeleteAllCommand($transcript)) {
            $this->askConfirmDeleteAll($chatId, $lang, $statusMsgId);
            return;
        }

        // 2.5) Strict 18+ topic block in voice messages too
        if (BotAssistant::isAdultContent($transcript)) {
            $refuse = BotAssistant::adultRefusal($lang);
            if ($statusMsgId > 0) {
                $this->telegram->editMessageText($chatId, $statusMsgId, $refuse);
            } else {
                $this->telegram->sendMessage($chatId, $refuse, $this->mainMenuKeyboard($lang));
            }
            return;
        }

        // 3) Voice cancel escapes any stuck wizard step cleanly
        $lowerTr = mb_strtolower(trim($transcript), 'UTF-8');
        if (preg_match('/^(?:bekor(?:\s+qil\w*)?|отмена|отменить|cancel)$/u', $lowerTr) === 1) {
            $this->clearState($chatId);
            $cancelled = $lang === 'ru' ? 'Отменено.' : ($lang === 'en' ? 'Cancelled.' : 'Amal bekor qilindi.');
            if ($statusMsgId > 0) {
                $this->telegram->editMessageText($chatId, $statusMsgId, sprintf("🎙 <i>«%s»</i>\n\n%s", Support::escape($transcript), $cancelled));
            }
            if (!empty($user['patient_name'])) {
                $this->telegram->sendMessage($chatId, $this->afterSaveHint($lang), $this->mainMenuKeyboard($lang));
            } else {
                $this->askForPatientName($chatId, true);
            }
            return;
        }

        // 4) Symptom/illness OTC guide BEFORE state/recipe handlers (so "men girep bolib qoldim" is never saved as a name/time/medicine!)
        $voiceAdvice = BotAssistant::matchSymptomAdvice($transcript, $lang);
        if ($voiceAdvice !== null) {
            $this->clearState($chatId);
            $body = sprintf("🎙 <i>«%s»</i>\n\n%s", Support::escape($transcript), $voiceAdvice);
            if ($statusMsgId > 0) {
                $this->telegram->editMessageText($chatId, $statusMsgId, $body);
            } else {
                $this->telegram->sendMessage($chatId, $body, $this->mainMenuKeyboard($lang));
            }
            return;
        }

        // 5) Onboarding name by voice
        if ($state !== null && $state['step'] === 'awaiting_name') {
            if ($statusMsgId > 0) {
                $this->telegram->editMessageText($chatId, $statusMsgId, sprintf('🎙 <i>«%s»</i>', Support::escape($transcript)));
            }
            $this->handleStateInput($user, 'awaiting_name', $state['payload'], $transcript);
            return;
        }

        // 6) Voice replies for active wizard steps (times / course / edits)
        if ($state !== null && in_array($state['step'], ['med_times', 'med_course', 'med_edit_time', 'med_edit_course'], true)) {
            if ($statusMsgId > 0) {
                $this->telegram->editMessageText($chatId, $statusMsgId, sprintf('🎙 <i>«%s»</i>', Support::escape($transcript)));
            }
            $this->handleStateInput($user, $state['step'], $state['payload'], $transcript);
            return;
        }

        // 7) Voice time reply for pending quick-schedule card
        if ($state !== null && $state['step'] === 'voice_recipe_times') {
            $parsedTimes = $this->extractTimesWithAiFallback($transcript, $lang);
            if ($parsedTimes === []) {
                $txt = match ($lang) {
                    'ru' => sprintf("🎙 <i>%s</i>\n\n⏰ Не понял время. Скажите например: <code>09:00, 21:00</code> или <code>утром в 9</code>.", Support::escape($transcript)),
                    'en' => sprintf("🎙 <i>%s</i>\n\n⏰ Couldn’t parse the time. Say e.g. <code>09:00, 21:00</code> or <code>9 am</code>.", Support::escape($transcript)),
                    default => sprintf("🎙 <i>%s</i>\n\n⏰ Vaqtni tushuna olmadim. Masalan: <code>09:00, 21:00</code> yoki <code>ertalab 9 da</code> deb ayting.", Support::escape($transcript)),
                };
                if ($statusMsgId > 0) {
                    $this->telegram->editMessageText($chatId, $statusMsgId, $txt);
                } else {
                    $this->telegram->sendMessage($chatId, $txt);
                }
                return;
            }
            $this->attachTimesAndSendVoicePreview($user, $state['payload'], $parsedTimes, $statusMsgId);
            return;
        }

        // 8) Prevent conversational voice phrases ("nima gap", "seni kim yaratgan") from becoming fake medicine cards!
        if (!$this->looksLikeNaturalMedicine($transcript)) {
            $pendingLog = $this->findLatestPendingReminder((int) $user['id']);
            if ($pendingLog !== null && $this->tryHandleNaturalInput($user, $transcript, true, $statusMsgId)) {
                return;
            }
            $chatReply = BotAssistant::reply(
                $transcript,
                (string) ($user['patient_name'] ?? ''),
                $lang,
                (string) ($user['timezone'] ?? $this->defaultTimezone)
            );
            $full = sprintf("🎙 <i>«%s»</i>\n\n%s", Support::escape($transcript), $chatReply);
            if ($statusMsgId > 0) {
                $this->telegram->editMessageText($chatId, $statusMsgId, $full);
            } else {
                $this->telegram->sendMessage($chatId, $full, empty($user['patient_name']) ? ['remove_keyboard' => true] : $this->mainMenuKeyboard($lang));
            }
            return;
        }

        if ($this->tryHandleNaturalInput($user, $transcript, true, $statusMsgId)) {
            return;
        }

        $fallbackTxt = match ($lang) {
            'ru' => sprintf(
                "🎙 <b>Вы сказали:</b> «%s»\n\n"
                . "Чтобы добавить рецепт, назовите лекарство, дни и время.\n"
                . "<i>Пример: «Кардиомагнил 1 таблетка после еды, каждый день утром в 9 и вечером в 9»</i>",
                Support::escape($transcript)
            ),
            'en' => sprintf(
                "🎙 <b>You said:</b> “%s”\n\n"
                . "To add a prescription, say the medicine name, days and time.\n"
                . "<i>Example: “Aspirin 1 tablet after meal, every day at 9 am and 9 pm”</i>",
                Support::escape($transcript)
            ),
            default => sprintf(
                "🎙 <b>Siz aytdingiz:</b> «%s»\n\n"
                . "Retsept kiritish uchun dori nomi, kunlari va vaqtini ayting.\n"
                . "<i>Namuna: «Kardiomagnil 1 ta tabletka ovqatdan keyin, har kuni ertalab 9 da va kechqurun 9 da»</i>",
                Support::escape($transcript)
            ),
        };
        if ($statusMsgId > 0) {
            $this->telegram->editMessageText($chatId, $statusMsgId, $fallbackTxt);
        } else {
            $this->telegram->sendMessage(
                $chatId,
                $fallbackTxt,
                empty($user['patient_name']) ? ['remove_keyboard' => true] : $this->mainMenuKeyboard($lang)
            );
        }
    }

    /**
     * Parses spoken or naturally typed recipes and reminder replies in Uzbek or Russian.
     *
     * @param array<string, mixed> $user
     */
    private function tryHandleNaturalInput(array $user, string $text, bool $fromVoice, int $replaceMessageId = 0): bool
    {
        $chatId = (int) $user['telegram_chat_id'];
        $currentLang = (string) ($user['lang'] ?? 'uz');
        $pendingLog = $this->findLatestPendingReminder((int) $user['id']);

        $parsed = $this->recipeParser->parse($text, $currentLang, $pendingLog !== null);
        // Keep the user's explicit language setting (do not silently override EN/RU back to UZ)
        $lang = $currentLang;

        // 1) Emergency / SOS or reminder confirmation
        if ($parsed['intent'] === 'reminder_reply' && $parsed['reminder_action'] !== null) {
            $action = $parsed['reminder_action'];
            $nameEsc = Support::escape((string) ($user['patient_name'] ?? 'foydalanuvchi'));

            if ($action === 'sos') {
                $sosMsg = match ($lang) {
                    'ru' => "🆘 <b>Внимание, {$nameEsc}!</b>\n\nЕсли вы плохо себя чувствуете, немедленно позвоните на номер <b>103</b> (скорая помощь) и свяжитесь с близкими!",
                    'en' => "🆘 <b>Attention, {$nameEsc}!</b>\n\nIf you feel unwell, call emergency services <b>103</b> immediately and contact your family!",
                    default => "🆘 <b>Diqqat, {$nameEsc}!</b>\n\nO‘zingizni yomon his qilayotgan bo‘lsangiz, zudlik bilan <b>103</b> tez yordam raqamiga qo‘ng‘iroq qiling va yaqinlaringizga xabar bering!",
                };
                $this->telegram->sendMessage($chatId, $sosMsg, $this->mainMenuKeyboard($lang));
                return true;
            }

            if ($pendingLog !== null) {
                $medItems = json_decode((string) $pendingLog['medications_snapshot'], true);
                $medTitles = is_array($medItems)
                    ? implode(', ', array_map(static fn (array $m): string => (string) ($m['title'] ?? ''), $medItems))
                    : 'Dori';
                $res = $this->applyReminderAction($pendingLog, $action, $nameEsc, $medTitles, $lang, Support::nowUtc());
                if ($res['ok']) {
                    $prefix = $fromVoice ? sprintf("🎙 <i>«%s»</i>\n\n", Support::escape($text)) : '';
                    $this->telegram->sendMessage($chatId, $prefix . $res['message'], $this->mainMenuKeyboard($lang));
                    return true;
                }
            }
        }

        // 2) Recipe / medication schedule extraction
        if ($parsed['intent'] === 'add_medications' && $parsed['medications'] !== []) {
            if (empty($user['patient_name']) && !empty($parsed['patient_name'])) {
                $upd = $this->pdo->prepare('UPDATE users SET patient_name = :name, updated_at = :now WHERE id = :id');
                $upd->execute([
                    ':name' => $parsed['patient_name'],
                    ':now' => Support::nowUtc(),
                    ':id' => $user['id'],
                ]);
                $user['patient_name'] = $parsed['patient_name'];
            }

            if (empty($user['patient_name'])) {
                $this->askForPatientName($chatId, true);
                return true;
            }

            $meds = $parsed['medications'];
            $missingTimes = false;
            foreach ($meds as $m) {
                if ($m['times'] === []) {
                    $missingTimes = true;
                    break;
                }
            }

            $preselectedTimes = [];
            if ($missingTimes) {
                // If user said "3 mahal" / "3 раза" / "2 mahal" with no explicit hours, pre-select matching slots!
                if (preg_match('/(?:3|uch)\s*(?:mahal|marta|раз[а]?|times)/ui', $text) === 1) {
                    $preselectedTimes = ['08:00', '14:00', '20:00'];
                } elseif (preg_match('/(?:2|ikki)\s*(?:mahal|marta|раз[а]?|times)/ui', $text) === 1) {
                    $preselectedTimes = ['09:00', '21:00'];
                }
            }

            $draft = [
                'lang' => $lang,
                'transcript' => $text,
                'from_voice' => $fromVoice,
                'medications' => $meds,
                'selected_times' => $preselectedTimes,
            ];

            if ($missingTimes) {
                $this->setState($chatId, 'voice_recipe_times', $draft);
                $prompt = $this->buildQuickSchedulePrompt($draft, $lang);
                $markup = $this->buildQuickScheduleKeyboard($draft, $lang);
                if ($replaceMessageId > 0) {
                    $this->telegram->editMessageText($chatId, $replaceMessageId, $prompt, $markup);
                } else {
                    $this->telegram->sendMessage($chatId, $prompt, $markup);
                }
                return true;
            }

            $this->sendVoiceRecipePreview($user, $draft, $replaceMessageId);
            return true;
        }

        return false;
    }

    /**
     * @param array<string, mixed> $user
     * @param array<string, mixed> $draft
     * @param array<int, string> $times
     */
    private function attachTimesAndSendVoicePreview(array $user, array $draft, array $times, int $replaceMessageId = 0): void
    {
        $meds = is_array($draft['medications'] ?? null) ? $draft['medications'] : [];
        foreach ($meds as &$m) {
            if (($m['times'] ?? []) === []) {
                $m['times'] = $times;
            }
        }
        unset($m);

        $draft['medications'] = $meds;
        $this->sendVoiceRecipePreview($user, $draft, $replaceMessageId);
    }

    /**
     * @param array<string, mixed> $user
     * @param array<string, mixed> $draft
     */
    private function sendVoiceRecipePreview(array $user, array $draft, int $replaceMessageId = 0): void
    {
        $chatId = (int) $user['telegram_chat_id'];
        $lang = (string) ($draft['lang'] ?? $user['lang'] ?? 'uz');
        $meds = is_array($draft['medications'] ?? null) ? $draft['medications'] : [];
        $transcript = (string) ($draft['transcript'] ?? '');

        if (count($meds) > 1) {
            usort($meds, static function (array $a, array $b): int {
                $ad = Support::normalizeWeekdays($a['weekdays'] ?? [1, 2, 3, 4, 5, 6, 7]);
                $bd = Support::normalizeWeekdays($b['weekdays'] ?? [1, 2, 3, 4, 5, 6, 7]);
                return ($ad[0] ?? 8) <=> ($bd[0] ?? 8);
            });
        }

        // AUTO-SAVE directly so user does zero extra work, then return a clean schedule table!
        $savedIds = [];
        foreach ($meds as $med) {
            if (empty($med['title']) || empty($med['times'])) {
                continue;
            }
            $this->saveMedicationFromPayload($user, [
                'title' => (string) $med['title'],
                'dose_text' => (string) ($med['dose_text'] ?? ''),
                'days' => $med['weekdays'] ?? [1, 2, 3, 4, 5, 6, 7],
                'times' => $med['times'],
                'stock_count' => $med['stock_count'] ?? null,
                'course_days' => $med['course_days'] ?? null,
            ]);
            $savedIds[] = (int) $this->pdo->lastInsertId();
        }
        $this->clearState($chatId);

        $lines = [
            $lang === 'ru'
                ? sprintf('✅ <b>Сохранено в расписание (%d шт.)</b>', count($savedIds))
                : ($lang === 'en'
                    ? sprintf('✅ <b>Saved to schedule (%d)</b>', count($savedIds))
                    : sprintf('✅ <b>Jadvalingizga saqlandi (%d ta dori)</b>', count($savedIds))),
        ];
        if ($transcript !== '' && !empty($draft['from_voice'])) {
            $lines[] = sprintf('<i>🎙 «%s»</i>', Support::escape($transcript));
        }
        $lines[] = '';
        $lines[] = '━━━━━━━━━━━━━━━━━━━━';

        foreach ($meds as $idx => $med) {
            $daysCsv = implode(',', Support::normalizeWeekdays($med['weekdays'] ?? [1, 2, 3, 4, 5, 6, 7]));
            $daysLabel = Support::formatWeekdays($daysCsv, $lang);
            $timesStr = implode(', ', $med['times'] ?? []);
            $extra = [];
            if (!empty($med['dose_text'])) {
                $extra[] = (string) $med['dose_text'];
            }
            if (!empty($med['course_days'])) {
                $extra[] = (int) $med['course_days'] . ($lang === 'ru' ? ' дн.' : ($lang === 'en' ? ' d' : ' kun'));
            }
            if (isset($med['stock_count']) && $med['stock_count'] !== null) {
                $extra[] = (int) $med['stock_count'] . ($lang === 'ru' ? ' шт.' : ($lang === 'en' ? ' pcs' : ' dona'));
            }
            $lines[] = sprintf(
                '<b>%d. 📅 %s</b>  |  <b>⏰ %s</b>',
                $idx + 1,
                Support::escape($daysLabel),
                Support::escape($timesStr)
            );
            $lines[] = sprintf(
                '   💊 <b>%s</b>%s',
                Support::escape((string) $med['title']),
                $extra !== [] ? ' — ' . Support::escape(implode(', ', $extra)) : ''
            );
        }
        $lines[] = '━━━━━━━━━━━━━━━━━━━━';
        $lines[] = $lang === 'ru'
            ? 'Напомню вовремя, называя вас по имени.'
            : ($lang === 'en'
                ? 'I’ll remind you on time by name.'
                : 'Belgilangan vaqtda ismingizni aytib eslataman.');

        $rows = [];
        // Show 1-tap "Did you mean?" pharmacy suggestions when a spoken medicine name isn't exact!
        $firstMedId = $savedIds[0] ?? 0;
        $firstSuggestions = ($meds[0]['suggestions'] ?? []);
        if (count($savedIds) === 1 && $firstMedId > 0 && is_array($firstSuggestions) && $firstSuggestions !== []) {
            $lines[] = '';
            $lines[] = $lang === 'ru'
                ? '💡 <i>Возможно, вы имели в виду:</i>'
                : ($lang === 'en' ? '💡 <i>Did you mean:</i>' : '💡 <i>Balki shuni nazarda tutdingizmi?</i>');
            $sugRow = [];
            foreach (array_slice($firstSuggestions, 0, 3) as $sug) {
                $cb = "med_sug:{$firstMedId}:{$sug}";
                if (strlen($cb) <= 64) {
                    $sugRow[] = ['text' => (string) $sug, 'callback_data' => $cb];
                }
            }
            if ($sugRow !== []) {
                $rows[] = $sugRow;
            }
        }

        $actionRow = [];
        foreach (array_slice($savedIds, 0, 3) as $i => $mid) {
            $actionRow[] = [
                'text' => count($savedIds) === 1 ? ($lang === 'ru' ? '✏️ Изменить' : ($lang === 'en' ? '✏️ Edit' : '✏️ Tahrirlash')) : sprintf('✏️ #%d', $i + 1),
                'callback_data' => "med_edit:{$mid}:menu",
            ];
            if (count($savedIds) === 1) {
                $actionRow[] = [
                    'text' => $lang === 'ru' ? '🗑 Удалить' : ($lang === 'en' ? '🗑 Delete' : '🗑 O‘chirish'),
                    'callback_data' => "med_delete:{$mid}",
                ];
            }
        }
        if ($actionRow !== []) {
            $rows[] = $actionRow;
        }
        $markup = $rows !== [] ? ['inline_keyboard' => $rows] : null;
        $body = implode("\n", $lines);

        if ($replaceMessageId > 0) {
            $this->telegram->editMessageText($chatId, $replaceMessageId, $body, $markup);
        } else {
            $this->telegram->sendMessage($chatId, $body, $markup ?? $this->mainMenuKeyboard($lang));
        }
    }

    /**
     * @param array<string, mixed> $user
     */
    private function handleVoiceRecipeCallback(string $callbackId, array $user, int $messageId, string $action): void
    {
        $chatId = (int) $user['telegram_chat_id'];
        $state = $this->getState($chatId);

        if ($state === null || $state['step'] !== 'voice_recipe_confirm') {
            $this->telegram->answerCallbackQuery($callbackId, 'Bu retsept eskirgan.');
            return;
        }

        $draft = $state['payload'];
        $lang = (string) ($draft['lang'] ?? $user['lang'] ?? 'uz');

        if (str_starts_with($action, 'edit_title:')) {
            $idx = (int) substr($action, 11);
            $meds = is_array($draft['medications'] ?? null) ? $draft['medications'] : [];
            $oldTitle = (string) ($meds[$idx]['title'] ?? '');
            $draft['edit_idx'] = $idx;
            $this->setState($chatId, 'voice_recipe_edit_title', $draft);
            $this->telegram->answerCallbackQuery($callbackId);
            $this->telegram->sendMessage(
                $chatId,
                match ($lang) {
                    'ru' => sprintf("✏️ Напишите правильное название лекарства (вместо <b>%s</b>):", Support::escape($oldTitle)),
                    'en' => sprintf("✏️ Type the correct medicine name (instead of <b>%s</b>):", Support::escape($oldTitle)),
                    default => sprintf("✏️ To‘g‘ri dori nomini yozing (<b>%s</b> o‘rniga):", Support::escape($oldTitle)),
                },
                $this->cancelKeyboard($lang)
            );
            return;
        }

        if ($action === 'cancel') {
            $this->clearState($chatId);
            $this->telegram->answerCallbackQuery($callbackId, $lang === 'ru' ? 'Отменено' : ($lang === 'en' ? 'Cancelled' : 'Bekor qilindi'));
            $this->telegram->editMessageText(
                $chatId,
                $messageId,
                $lang === 'ru' ? '❌ Рецепт отменён.' : ($lang === 'en' ? '❌ Prescription cancelled.' : '❌ Retsept bekor qilindi.')
            );
            return;
        }

        if ($action === 'confirm') {
            $meds = is_array($draft['medications'] ?? null) ? $draft['medications'] : [];
            $savedCount = 0;
            foreach ($meds as $med) {
                if (empty($med['title']) || empty($med['times'])) {
                    continue;
                }
                $this->saveMedicationFromPayload($user, [
                    'title' => (string) $med['title'],
                    'dose_text' => (string) ($med['dose_text'] ?? ''),
                    'days' => $med['weekdays'] ?? [1, 2, 3, 4, 5, 6, 7],
                    'times' => $med['times'],
                    'stock_count' => $med['stock_count'] ?? null,
                    'course_days' => $med['course_days'] ?? null,
                ]);
                $savedCount++;
            }

            $this->clearState($chatId);
            $this->telegram->answerCallbackQuery($callbackId, $lang === 'ru' ? 'Сохранено!' : ($lang === 'en' ? 'Saved!' : 'Saqlandi!'));
            $doneMsg = match ($lang) {
                'ru' => sprintf("✅ <b>Сохранено лекарств: %d.</b>\n\nНапомню вовремя, называя вас по имени!", $savedCount),
                'en' => sprintf("✅ <b>Saved %d medicine(s).</b>\n\nI’ll remind you on time, addressing you by name!", $savedCount),
                default => sprintf("✅ <b>%d ta dori jadvali saqlandi!</b>\n\nBelgilangan vaqtlarda ismingizni aytib eslataman.", $savedCount),
            };
            $this->telegram->editMessageText($chatId, $messageId, $doneMsg);
            $this->telegram->sendMessage(
                $chatId,
                $lang === 'ru' ? 'Главное меню:' : ($lang === 'en' ? 'Main menu:' : 'Asosiy menyu:'),
                $this->mainMenuKeyboard($lang)
            );
        }
    }

    private function handleSuggestionRenameCallback(string $callbackId, array $user, int $messageId, int $medId, string $newTitle): void
    {
        $chatId = (int) $user['telegram_chat_id'];
        if ($medId <= 0 || $newTitle === '') {
            $this->telegram->answerCallbackQuery($callbackId);
            return;
        }
        $chk = $this->pdo->prepare('SELECT * FROM medications WHERE id = :id AND user_id = :uid');
        $chk->execute([':id' => $medId, ':uid' => (int) $user['id']]);
        $med = $chk->fetch();
        if (!$med) {
            $this->telegram->answerCallbackQuery($callbackId, 'Dori topilmadi.');
            return;
        }
        $this->pdo->prepare('UPDATE medications SET title = :t, updated_at = :now WHERE id = :id AND user_id = :uid')
            ->execute([':t' => $newTitle, ':now' => Support::nowUtc(), ':id' => $medId, ':uid' => (int) $user['id']]);
        $med['title'] = $newTitle;

        $tStmt = $this->pdo->prepare('SELECT time_local FROM medication_times WHERE medication_id = :mid ORDER BY time_local ASC');
        $tStmt->execute([':mid' => $medId]);
        $built = $this->buildMedicationCard($med, array_column($tStmt->fetchAll(), 'time_local'), $this->userLang($user));
        $this->telegram->answerCallbackQuery($callbackId, "✅ {$newTitle}");
        $this->telegram->editMessageText($chatId, $messageId, "✅ <b>Nomi yangilandi!</b>\n\n" . $built['text'], $built['markup']);
    }

    /**
     * @param array<string, mixed> $user
     */
    private function handleCourseCallback(string $callbackId, array $user, int $messageId, int $courseDays): void
    {
        $chatId = (int) $user['telegram_chat_id'];
        $lang = $this->userLang($user);
        $state = $this->getState($chatId);
        if ($state === null || $state['step'] !== 'med_course') {
            $this->telegram->answerCallbackQuery($callbackId, 'Bu amal eskirgan.');
            return;
        }
        $payload = $state['payload'];
        $cd = $courseDays > 0 ? min(3650, $courseDays) : null;
        $payload['course_days'] = $cd;
        $this->saveMedicationFromPayload($user, $payload);
        $this->clearState($chatId);
        $this->telegram->answerCallbackQuery($callbackId, 'Saqlandi ✅');

        $this->telegram->editMessageText($chatId, $messageId, $this->buildSavedSummary($user, $payload, $cd, $lang));
        $this->telegram->sendMessage($chatId, $this->afterSaveHint($lang), $this->mainMenuKeyboard($lang));
    }

    /**
     * @param array<string, mixed> $user
     */
    private function handleEditMedicationCallback(string $callbackId, array $user, int $messageId, int $medId, string $mode): void
    {
        $chatId = (int) $user['telegram_chat_id'];
        $lang = $this->userLang($user);
        $chk = $this->pdo->prepare('SELECT * FROM medications WHERE id = :id AND user_id = :uid');
        $chk->execute([':id' => $medId, ':uid' => (int) $user['id']]);
        $med = $chk->fetch();
        if (!$med) {
            $this->telegram->answerCallbackQuery($callbackId, 'Dori topilmadi.');
            return;
        }
        $this->telegram->answerCallbackQuery($callbackId);

        if ($mode === 'time') {
            $this->setState($chatId, 'med_edit_time', ['med_id' => $medId]);
            $this->telegram->sendMessage($chatId, sprintf("⏰ <b>%s</b> uchun yangi vaqtlarni yozing (masalan: <code>08:30, 14:30, 20:30</code> yoki <code>ertalab 9 da</code>):", Support::escape((string) $med['title'])), $this->cancelKeyboard($lang));
            return;
        }
        if ($mode === 'days') {
            $this->telegram->editMessageText(
                $chatId,
                $messageId,
                sprintf("📅 <b>%s</b> — kunlarni tanlang:", Support::escape((string) $med['title'])),
                [
                    'inline_keyboard' => [
                        [
                            ['text' => 'Har kuni', 'callback_data' => "med_edit:{$medId}:days_all"],
                            ['text' => 'Dush–Jum', 'callback_data' => "med_edit:{$medId}:days_work"],
                        ],
                        [
                            ['text' => 'Toq kunlar', 'callback_data' => "med_edit:{$medId}:days_odd"],
                            ['text' => 'Juft kunlar', 'callback_data' => "med_edit:{$medId}:days_even"],
                            ['text' => 'Dam olish', 'callback_data' => "med_edit:{$medId}:days_wknd"],
                        ],
                    ],
                ]
            );
            return;
        }
        $dayMap = [
            'days_all' => '1,2,3,4,5,6,7',
            'days_work' => '1,2,3,4,5',
            'days_odd' => '1,3,5',
            'days_even' => '2,4,6',
            'days_wknd' => '6,7',
        ];
        if (isset($dayMap[$mode])) {
            $this->pdo->prepare('UPDATE medications SET weekdays_csv = :w, updated_at = :now WHERE id = :id AND user_id = :uid')
                ->execute([':w' => $dayMap[$mode], ':now' => Support::nowUtc(), ':id' => $medId, ':uid' => (int) $user['id']]);
            $med['weekdays_csv'] = $dayMap[$mode];
            $tStmt = $this->pdo->prepare('SELECT time_local FROM medication_times WHERE medication_id = :mid ORDER BY time_local ASC');
            $tStmt->execute([':mid' => $medId]);
            $built = $this->buildMedicationCard($med, array_column($tStmt->fetchAll(), 'time_local'), $lang);
            $this->telegram->editMessageText($chatId, $messageId, $built['text'], $built['markup']);
            return;
        }
        if ($mode === 'dose') {
            $this->setState($chatId, 'med_edit_dose', ['med_id' => $medId]);
            $this->telegram->sendMessage($chatId, sprintf("📝 <b>%s</b> uchun yangi dozani yozing (masalan: <code>1 ta tabletka, ovqatdan keyin</code>):", Support::escape((string) $med['title'])), $this->cancelKeyboard($lang));
            return;
        }
        if ($mode === 'course_custom') {
            $this->setState($chatId, 'med_edit_course', ['med_id' => $medId]);
            $this->telegram->sendMessage(
                $chatId,
                sprintf("📆 <b>%s</b> necha kun ichiladi? Raqam bilan yozing (masalan: <code>5</code>, <code>12</code>, <code>45</code>, <code>90</code> yoki <code>muntazam</code>):", Support::escape((string) $med['title'])),
                $this->cancelKeyboard($lang)
            );
            return;
        }
        if (preg_match('/^course(\d+)$/', $mode, $cm)) {
            $d = (int) $cm[1];
            $d = $d > 0 ? min(3650, $d) : 0;
            $endDate = $d > 0 ? Support::userLocalNow((string) ($user['timezone'] ?? $this->defaultTimezone))->modify('+' . ($d - 1) . ' days')->format('Y-m-d') : null;
            $this->pdo->prepare('UPDATE medications SET course_days = :cd, end_date = :ed, updated_at = :now WHERE id = :id AND user_id = :uid')
                ->execute([':cd' => $d > 0 ? $d : null, ':ed' => $endDate, ':now' => Support::nowUtc(), ':id' => $medId, ':uid' => (int) $user['id']]);
            $med['course_days'] = $d > 0 ? $d : null;
            $med['end_date'] = $endDate;
            $tStmt = $this->pdo->prepare('SELECT time_local FROM medication_times WHERE medication_id = :mid ORDER BY time_local ASC');
            $tStmt->execute([':mid' => $medId]);
            $built = $this->buildMedicationCard($med, array_column($tStmt->fetchAll(), 'time_local'), $lang);
            $this->telegram->editMessageText($chatId, $messageId, $built['text'], $built['markup']);
            return;
        }

        $this->telegram->sendMessage(
            $chatId,
            sprintf("✏️ <b>%s</b> — nimani tahrirlaymiz?", Support::escape((string) $med['title'])),
            [
                'inline_keyboard' => [
                    [
                        ['text' => '📅 Kunlar', 'callback_data' => "med_edit:{$medId}:days"],
                        ['text' => '⏰ Vaqtlar', 'callback_data' => "med_edit:{$medId}:time"],
                        ['text' => '📝 Doza', 'callback_data' => "med_edit:{$medId}:dose"],
                    ],
                    [
                        ['text' => '2 kun', 'callback_data' => "med_edit:{$medId}:course2"],
                        ['text' => '3 kun', 'callback_data' => "med_edit:{$medId}:course3"],
                        ['text' => '5 kun', 'callback_data' => "med_edit:{$medId}:course5"],
                        ['text' => '7 kun', 'callback_data' => "med_edit:{$medId}:course7"],
                    ],
                    [
                        ['text' => '14 kun', 'callback_data' => "med_edit:{$medId}:course14"],
                        ['text' => '30 kun', 'callback_data' => "med_edit:{$medId}:course30"],
                        ['text' => '♾ Muntazam', 'callback_data' => "med_edit:{$medId}:course0"],
                    ],
                    [
                        ['text' => '✏️ Boshqa kun kiritish', 'callback_data' => "med_edit:{$medId}:course_custom"],
                    ],
                ],
            ]
        );
    }

    /**
     * @param array<string, mixed> $user
     */
    private function sendDoctorExport(array $user): void
    {
        $chatId = (int) $user['telegram_chat_id'];
        $stmt = $this->pdo->prepare('SELECT * FROM medications WHERE user_id = :uid AND is_active = 1 ORDER BY id ASC');
        $stmt->execute([':uid' => (int) $user['id']]);
        $meds = $stmt->fetchAll();
        $tStmt = $this->pdo->prepare('SELECT time_local FROM medication_times WHERE medication_id = :mid ORDER BY time_local ASC');
        $lines = [
            '📄 <b>Shifokor uchun dori jadvali</b>',
            sprintf('👤 Bemor: <b>%s</b>', Support::escape((string) ($user['patient_name'] ?? '—'))),
            sprintf('📅 Sana: %s', Support::userLocalNow((string) ($user['timezone'] ?? $this->defaultTimezone))->format('Y-m-d')),
            '',
        ];
        if ($meds === []) {
            $lines[] = 'Faol dorilar yo‘q.';
        } else {
            foreach ($meds as $i => $m) {
                $tStmt->execute([':mid' => $m['id']]);
                $times = implode(', ', array_column($tStmt->fetchAll(), 'time_local'));
                $lines[] = sprintf(
                    '%d. <b>%s</b>%s | %s | %s%s',
                    $i + 1,
                    Support::escape((string) $m['title']),
                    !empty($m['dose_text']) ? ' (' . Support::escape((string) $m['dose_text']) . ')' : '',
                    Support::escape(Support::formatWeekdays((string) $m['weekdays_csv'])),
                    Support::escape($times),
                    !empty($m['end_date']) ? ' | ' . Support::escape((string) $m['end_date']) . ' gacha' : ''
                );
            }
        }
        $this->telegram->sendMessage($chatId, implode("\n", $lines));
    }

    /**
     * @param array<string, mixed> $user
     */
    private function sendVoicePreviewSample(array $user): void
    {
        $chatId = (int) $user['telegram_chat_id'];
        $lang = $this->userLang($user);
        $name = (string) ($user['patient_name'] ?? 'foydalanuvchi');
        $preferred = (string) ($user['voice_gender'] ?? 'auto');
        $gender = in_array($preferred, ['male', 'female'], true) ? $preferred : $this->voiceService->detectGenderFromName($name);
        $script = $this->voiceService->buildCallScript($name, [['title' => 'Kardiomagnil']], $lang);
        $audio = $this->voiceService->synthesizeNeuralAudio($script, $lang, $gender);
        if ($audio !== null && is_file($audio['path'])) {
            $this->telegram->sendAudio($chatId, $audio['path'], "🎙 <i>" . Support::escape($script) . "</i>", 'AI Ovoz namunasi', 'Dori Vaqti AI');
            return;
        }
        $this->telegram->sendMessage($chatId, 'Ovoz namunasini tayyorlab bo‘lmadi. Keyinroq urinib ko‘ring.');
    }

    /**
     * Handles prescription / medicine-box photos (uses Gemini Vision when GEMINI_API_KEY is set).
     *
     * @param array<string, mixed> $user
     * @param array<int, array<string, mixed>> $photos
     */
    private function handlePhotoMessage(array $user, array $photos): void
    {
        $chatId = (int) $user['telegram_chat_id'];
        $geminiKey = trim(Env::get('GEMINI_API_KEY', ''));
        if ($geminiKey === '') {
            $this->telegram->sendMessage(
                $chatId,
                "📸 <b>Retsept rasmini o‘qish (OCR) uchun Gemini API kaliti kerak.</b>\n\n"
                . ".env fayliga <code>GEMINI_API_KEY=...</code> qo‘shsangiz, rasm yuborishingiz bilan dorilarni avtomatik ajratib jadvalga qo‘shaman.\n\n"
                . "Hozircha 🎙 <b>ovozli xabar</b> yoki 💊 <b>«Dori qo‘shish»</b> dan foydalaning.",
                $this->mainMenuKeyboard($this->userLang($user))
            );
            return;
        }

        $largest = end($photos);
        $fileId = is_array($largest) ? (string) ($largest['file_id'] ?? '') : '';
        if ($fileId === '') {
            return;
        }

        $status = $this->telegram->sendMessage($chatId, '📸 Retsept rasmi tahlil qilinmoqda…');
        $statusId = (int) ($status['result']['message_id'] ?? 0);
        $tmpFile = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'tmp'
            . DIRECTORY_SEPARATOR . sprintf('photo_%d_%s.jpg', $chatId, uniqid('', true));
        try {
            $this->telegram->downloadFileTo($fileId, $tmpFile);
            $bytes = file_get_contents($tmpFile);
            if ($bytes === false) {
                throw new \RuntimeException('Failed to read photo');
            }
            $model = Env::get('GEMINI_MODEL', 'gemini-2.5-flash');
            $url = 'https://generativelanguage.googleapis.com/v1beta/models/' . rawurlencode($model) . ':generateContent?key=' . rawurlencode($geminiKey);
            $body = json_encode([
                'contents' => [[
                    'parts' => [
                        ['text' => 'Read this medicine box or prescription image and list medicine name, dose, and schedule clearly in one Uzbek sentence so it can be parsed into reminders. Return plain text only.'],
                        ['inline_data' => ['mime_type' => 'image/jpeg', 'data' => base64_encode($bytes)]],
                    ],
                ]],
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            $ch = curl_init($url);
            curl_setopt_array($ch, [
                CURLOPT_POST => true,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_HTTPHEADER => ['Content-Type: application/json; charset=utf-8'],
                CURLOPT_POSTFIELDS => (string) $body,
                CURLOPT_TIMEOUT => 30,
            ]);
            $raw = curl_exec($ch);
            curl_close($ch);
            $decoded = json_decode((string) $raw, true);
            $extracted = trim((string) ($decoded['candidates'][0]['content']['parts'][0]['text'] ?? ''));
            if ($extracted === '') {
                throw new \RuntimeException('No text extracted');
            }
            if (!$this->tryHandleNaturalInput($user, $extracted, false, $statusId)) {
                $this->telegram->editMessageText($chatId, $statusId, "📸 <b>Rasmdan o‘qildi:</b>\n" . Support::escape($extracted));
            }
        } catch (Throwable $e) {
            error_log('[DoriBot] Photo OCR error: ' . $e->getMessage());
            $msg = 'Rasmni o‘qib bo‘lmadi. Aniqroq rasm yuboring yoki ovoz bilan ayting.';
            if ($statusId > 0) {
                $this->telegram->editMessageText($chatId, $statusId, $msg);
            } else {
                $this->telegram->sendMessage($chatId, $msg);
            }
        } finally {
            if (is_file($tmpFile)) {
                @unlink($tmpFile);
            }
        }
    }

    private function isDeleteAllCommand(string $text): bool
    {
        $lower = mb_strtolower(trim($text), 'UTF-8');
        $lower = str_replace(['‘', '’', 'ʻ', 'ʼ', '`'], "'", $lower);
        if (in_array($lower, ['/reset', '/delete_all', '/clear_all'], true)) {
            return true;
        }
        $patterns = [
            'hamma narsani o\'chir', 'hamma narsani ochir', 'hammasini o\'chir', 'hammasini ochir',
            'barcha ma\'lumotlarni o\'chir', 'barcha malumotlarni ochir', 'tozalab tasha', 'tozalab yubor',
            'chatni tozala', 'chatbi tozala', 'chatdi tozala', 'chat tozala', 'chatni tozalash',
            'chatni o\'chir', 'chatni ochir', 'hammasini tozala', 'hamma narsani tozala',
            'yozishmalarni tozala', 'yozishmalarni o\'chir', 'yozishmalarni ochir', 'yozishmani tozala', 'yozishmani o\'chir', 'yozishmani ochir',
            'akkauntimni o\'chir', 'akkauntimni ochir', 'noldan boshla',
            'удали всё', 'удали все', 'удалить всё', 'удалить все', 'очисти всё', 'очисти все',
            'очисти чат', 'очистить чат', 'удали чат', 'удалить чат', 'очисти переписку', 'удали переписку',
            'сбросить всё', 'удали аккаунт',
            'delete everything', 'delete all', 'wipe my data', 'reset everything', 'clear all',
            'clear chat', 'wipe chat', 'clean chat', 'delete chat',
        ];
        foreach ($patterns as $p) {
            if (str_contains($lower, $p)) {
                return true;
            }
        }
        if (preg_match('/(?:chat\w*|chot\w*|yozishma\w*|tarix\w*|hamma\w*|barcha\w*).{0,25}(?:tozal\w*|o\'?ch[ia]?r\w*|bo\'?shat\w*|tasha\w*|yo\'?qot\w*)/u', $lower) === 1) {
            return true;
        }
        if (preg_match('/(?:tozal\w*|o\'?ch[ia]?r\w*).{0,20}(?:chat\w*|chot\w*|yozishma\w*|hamma\w*|barcha\w*|tarix\w*)/u', $lower) === 1) {
            return true;
        }
        return false;
    }

    private function askConfirmDeleteAll(int $chatId, string $lang, int $replaceMessageId = 0): void
    {
        $this->setState($chatId, 'awaiting_confirm_delete', []);
        $text = match ($lang) {
            'ru' => "⚠️ <b>Удалить чат и все ваши данные полностью?</b>\n\nВаше имя, телефон, лекарства и переписка (за 48 ч.) будут удалены.\nОтветьте <b>«Да»</b> / <b>«Нет»</b> (кнопкой, текстом или голосом):",
            'en' => "⚠️ <b>Delete the chat and all your data completely?</b>\n\nYour name, phone, medicines and recent messages (48h) will be removed.\nReply <b>“Yes”</b> / <b>“No”</b> (button, text, or voice):",
            default => "⚠️ <b>Chatni butunlay o‘chirishni xohlaysizmi?</b>\n\nIsmingiz, telefon raqamingiz, barcha dorilaringiz va yozishmalar (48 soat ichidagi) o‘chiriladi.\n<b>«Ha»</b> yoki <b>«Yo‘q»</b> tugmasini bosing (yoki yozma/ovoz bilan ayting):",
        };
        $markup = [
            'inline_keyboard' => [
                [
                    [
                        'text' => $lang === 'ru' ? '✅ Да' : ($lang === 'en' ? '✅ Yes' : '✅ Ha'),
                        'callback_data' => 'reset_all:confirm',
                    ],
                    [
                        'text' => $lang === 'ru' ? '❌ Нет' : ($lang === 'en' ? '❌ No' : '❌ Yo‘q'),
                        'callback_data' => 'reset_all:cancel',
                    ],
                ],
            ],
        ];
        if ($replaceMessageId > 0) {
            $this->telegram->editMessageText($chatId, $replaceMessageId, $text, $markup);
        } else {
            $this->telegram->sendMessage($chatId, $text, $markup);
        }
    }

    /**
     * Handles text or voice "Ha" / "Yo'q" confirmation for deleting everything.
     *
     * @param array<string, mixed> $user
     */
    private function handleDeleteConfirmReply(array $user, string $text, int $delFromMsgId, int $statusMsgId = 0): void
    {
        $chatId = (int) $user['telegram_chat_id'];
        $lang = $this->userLang($user);
        $lower = mb_strtolower(trim($text), 'UTF-8');
        $lower = str_replace(['‘', '’', 'ʻ', 'ʼ', '`'], "'", $lower);

        $isYes = preg_match('/(?:^|[^\p{L}])(?:ha|xa|xo\'?p|mayli|albatta|o\'?chir\w*|tozal\w*|да|конечно|удал\w*|очист\w*|yes|yeah|yep|confirm|delete)(?=[^\p{L}]|$)/u', $lower) === 1;
        $isNo = preg_match('/(?:^|[^\p{L}])(?:yo\'?q|yoq|kerakmas|bekor|qolsin|to\'?xta|нет|не\s+надо|отмен\w*|оставь|no|nope|cancel|keep)(?=[^\p{L}]|$)/u', $lower) === 1;

        if ($isYes && !$isNo) {
            $this->executeDeleteAllUserData('', $user, $delFromMsgId);
            return;
        }
        if ($isNo && !$isYes) {
            $this->clearState($chatId);
            $kept = $lang === 'ru'
                ? '✅ Хорошо, ваши данные и чат сохранены.'
                : ($lang === 'en' ? '✅ Okay, your data and chat are safe.' : '✅ Yaxshi, ma’lumotlaringiz va chatingiz saqlanib qoldi.');
            if ($statusMsgId > 0) {
                $this->telegram->editMessageText($chatId, $statusMsgId, $kept);
            } else {
                $this->telegram->sendMessage($chatId, $kept, $this->mainMenuKeyboard($lang));
            }
            return;
        }

        $askAgain = $lang === 'ru'
            ? 'Пожалуйста, ответьте <b>«Да»</b> или <b>«Нет»</b> (или нажмите кнопку выше):'
            : ($lang === 'en' ? 'Please reply <b>“Yes”</b> or <b>“No”</b> (or tap a button above):' : 'Iltimos, <b>«Ha»</b> yoki <b>«Yo‘q»</b> deb javob bering (yoki yuqoridagi tugmani bosing):');
        if ($statusMsgId > 0) {
            $this->telegram->editMessageText($chatId, $statusMsgId, $askAgain);
        } else {
            $this->telegram->sendMessage($chatId, $askAgain);
        }
    }

    /**
     * Strictly deletes ONLY this user's data and returns them cleanly to the Start button.
     *
     * @param array<string, mixed> $user
     */
    private function executeDeleteAllUserData(string $callbackId, array $user, int $messageId): void
    {
        $uid = (int) $user['id'];
        $chatId = (int) $user['telegram_chat_id'];
        $lang = $this->userLang($user);

        $this->pdo->beginTransaction();
        try {
            $this->pdo->prepare('DELETE FROM bot_states WHERE telegram_chat_id = :cid')->execute([':cid' => $chatId]);
            $this->pdo->prepare('DELETE FROM users WHERE id = :id AND telegram_chat_id = :cid')
                ->execute([':id' => $uid, ':cid' => $chatId]);
            $this->pdo->commit();
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            if ($callbackId !== '') {
                $this->telegram->answerCallbackQuery($callbackId, 'Xatolik yuz berdi', true);
            }
            throw $e;
        }

        if ($callbackId !== '') {
            $this->telegram->answerCallbackQuery($callbackId, 'O‘chirildi 🗑');
        }

        // Delete up to last 500 sequential private-chat messages (newest first; Telegram API limit is 48h)
        if ($messageId > 0) {
            $fromId = max(1, $messageId - 499);
            $this->telegram->deleteMessages($chatId, range($fromId, $messageId));
        }

        $doneText = match ($lang) {
            'ru' => "🗑 <b>Все данные и переписка (за 48 ч.) удалены!</b>\n\nЧтобы начать заново, нажмите <b>«/start»</b> ниже.",
            'en' => "🗑 <b>All your data and recent chat messages have been deleted!</b>\n\nTap <b>“/start”</b> below to start fresh.",
            default => "🗑 <b>Barcha ma’lumotlaringiz va yozishmalar (48 soat ichidagi) o‘chirildi!</b>\n\nQaytadan boshlash uchun pastdagi <b>«/start»</b> tugmasini bosing.",
        };
        $startBtn = $lang === 'ru' ? '🚀 Начать (/start)' : ($lang === 'en' ? '🚀 Start (/start)' : '🚀 Boshlash (/start)');
        $this->telegram->sendMessage($chatId, $doneText, [
            'keyboard' => [
                [['text' => $startBtn]],
            ],
            'resize_keyboard' => true,
            'one_time_keyboard' => true,
        ]);
    }

    /**
     * @return array<string, mixed>|null
     */
    private function findLatestPendingReminder(int $userId): ?array
    {
        $stmt = $this->pdo->prepare(
            "SELECT * FROM reminder_logs
             WHERE user_id = :uid AND status IN ('sent', 'snoozed')
             ORDER BY id DESC LIMIT 1"
        );
        $stmt->execute([':uid' => $userId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    private function updateUserLanguage(int $userId, string $lang): void
    {
        $safe = in_array($lang, ['uz', 'ru', 'en'], true) ? $lang : 'uz';
        $stmt = $this->pdo->prepare('UPDATE users SET lang = :lang, updated_at = :now WHERE id = :id');
        $stmt->execute([
            ':lang' => $safe,
            ':now' => Support::nowUtc(),
            ':id' => $userId,
        ]);
    }

    /**
     * @param array<string, mixed> $user
     * @param array<string, mixed> $payload
     */
    private function saveMedicationFromPayload(array $user, array $payload): void
    {
        $now = Support::nowUtc();
        $days = Support::normalizeWeekdays($payload['days'] ?? []);
        $rawTimes = is_array($payload['times'] ?? null) ? $payload['times'] : [];
        $times = array_values(array_unique(array_map('strval', $rawTimes)));
        sort($times);

        $this->pdo->beginTransaction();
        try {
            $stockCount = isset($payload['stock_count']) && $payload['stock_count'] !== null && $payload['stock_count'] !== ''
                ? max(0, (int) $payload['stock_count'])
                : null;
            $courseDays = isset($payload['course_days']) && (int) $payload['course_days'] > 0
                ? min(3650, (int) $payload['course_days'])
                : null;
            $endDate = $courseDays !== null
                ? Support::userLocalNow((string) ($user['timezone'] ?? $this->defaultTimezone))->modify('+' . ($courseDays - 1) . ' days')->format('Y-m-d')
                : null;
            $stmt = $this->pdo->prepare(
                'INSERT INTO medications (user_id, title, dose_text, weekdays_csv, stock_count, course_days, end_date, is_active, created_at, updated_at)
                 VALUES (:uid, :title, :dose, :days, :stock, :cdays, :edate, 1, :created, :updated)'
            );
            $stmt->execute([
                ':uid' => $user['id'],
                ':title' => (string) $payload['title'],
                ':dose' => ($payload['dose_text'] ?? '') !== '' ? (string) $payload['dose_text'] : null,
                ':days' => implode(',', $days),
                ':stock' => $stockCount,
                ':cdays' => $courseDays,
                ':edate' => $endDate,
                ':created' => $now,
                ':updated' => $now,
            ]);
            $medId = (int) $this->pdo->lastInsertId();

            $timeStmt = $this->pdo->prepare(
                'INSERT INTO medication_times (medication_id, time_local) VALUES (:mid, :t)'
            );
            foreach ($times as $time) {
                $timeStmt->execute([':mid' => $medId, ':t' => (string) $time]);
            }

            $this->pdo->commit();
        } catch (\Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Handles inline day category + time taps for quick typed/voice medicine entry.
     *
     * @param array<string, mixed> $user
     */
    private function handleQuickScheduleCallback(string $callbackId, array $user, int $messageId, string $kind, string $action): void
    {
        $chatId = (int) $user['telegram_chat_id'];
        $lang = $this->userLang($user);
        $state = $this->getState($chatId);
        if ($state === null || $state['step'] !== 'voice_recipe_times') {
            $this->telegram->answerCallbackQuery($callbackId, $lang === 'ru' ? 'Это действие устарело.' : ($lang === 'en' ? 'This action expired.' : 'Bu amal eskirgan.'));
            return;
        }

        $draft = $state['payload'];
        $meds = is_array($draft['medications'] ?? null) ? $draft['medications'] : [];
        if ($meds === []) {
            $this->telegram->answerCallbackQuery($callbackId);
            return;
        }

        $currentDays = Support::normalizeWeekdays(is_array($meds[0]['weekdays'] ?? null) ? $meds[0]['weekdays'] : [1, 2, 3, 4, 5, 6, 7]);
        if ($currentDays === []) {
            $currentDays = [1, 2, 3, 4, 5, 6, 7];
        }
        $selectedTimes = is_array($draft['selected_times'] ?? null) ? $draft['selected_times'] : [];
        $prevDays = $currentDays;
        $prevTimes = $selectedTimes;

        if ($kind === 'day') {
            if ($action === 'all') {
                $currentDays = [1, 2, 3, 4, 5, 6, 7];
            } elseif ($action === 'workdays') {
                $currentDays = [1, 2, 3, 4, 5];
            } elseif ($action === 'odd') {
                $currentDays = [1, 3, 5];
            } elseif ($action === 'even') {
                $currentDays = [2, 4, 6];
            } elseif ($action === 'weekend') {
                $currentDays = [6, 7];
            } elseif (ctype_digit($action)) {
                $d = (int) $action;
                if ($d >= 1 && $d <= 7) {
                    if ($currentDays === [1, 2, 3, 4, 5, 6, 7]) {
                        $currentDays = [$d];
                    } elseif (in_array($d, $currentDays, true)) {
                        $next = array_values(array_diff($currentDays, [$d]));
                        $currentDays = $next !== [] ? $next : [1, 2, 3, 4, 5, 6, 7];
                    } else {
                        $currentDays[] = $d;
                        $currentDays = Support::normalizeWeekdays($currentDays);
                    }
                }
            }
            foreach ($meds as &$m) {
                $m['weekdays'] = $currentDays;
            }
            unset($m);
            $draft['medications'] = $meds;
        } elseif ($kind === 'time') {
            $timePage = (int) ($draft['time_page'] ?? 6);
            if (str_starts_with($action, 'page:')) {
                $nextPage = (int) substr($action, 5);
                if (in_array($nextPage, [0, 6, 12, 18], true)) {
                    $draft['time_page'] = $nextPage;
                }
                $this->setState($chatId, 'voice_recipe_times', $draft);
                $this->telegram->editAndAnswer(
                    $chatId,
                    $messageId,
                    $this->buildQuickSchedulePrompt($draft, $lang),
                    $this->buildQuickScheduleKeyboard($draft, $lang),
                    $callbackId
                );
                return;
            }
            if ($action === 'save') {
                if ($selectedTimes === []) {
                    $this->telegram->answerCallbackQuery(
                        $callbackId,
                        $lang === 'ru' ? 'Выберите хотя бы 1 время!' : ($lang === 'en' ? 'Select at least 1 time!' : 'Kamida 1 ta vaqt tanlang!'),
                        true
                    );
                    return;
                }
                // For single medication without pre-specified course_days, let user pick/enter 2,3,5,7... or ongoing!
                if (count($meds) === 1 && empty($meds[0]['course_days'])) {
                    $payload = [
                        'title' => (string) ($meds[0]['title'] ?? 'Dori'),
                        'dose_text' => (string) ($meds[0]['dose_text'] ?? ''),
                        'days' => $currentDays,
                        'times' => $selectedTimes,
                        'stock_count' => $meds[0]['stock_count'] ?? null,
                        'course_days' => null,
                    ];
                    $this->setState($chatId, 'med_course', $payload);
                    $this->telegram->answerCallbackQuery($callbackId);
                    $this->telegram->editMessageText(
                        $chatId,
                        $messageId,
                        $this->buildCoursePrompt($payload, $lang),
                        $this->buildCourseKeyboard($lang)
                    );
                    return;
                }
                $this->telegram->answerCallbackQuery($callbackId, 'Saqlandi ✅');
                $this->attachTimesAndSendVoicePreview($user, $draft, $selectedTimes, $messageId);
                return;
            }
            if (str_starts_with($action, 'p:')) {
                $presetTimes = Support::parseTimesInput(substr($action, 2));
                if ($presetTimes !== []) {
                    $selectedTimes = $presetTimes;
                    sort($selectedTimes);
                }
            } elseif ($action === 'clear') {
                $selectedTimes = [];
            } elseif (preg_match('/^\d{2}:\d{2}$/', $action)) {
                if (in_array($action, $selectedTimes, true)) {
                    $selectedTimes = array_values(array_diff($selectedTimes, [$action]));
                } else {
                    $selectedTimes[] = $action;
                    sort($selectedTimes);
                }
            }
            $draft['selected_times'] = $selectedTimes;
            $draft['time_page'] = $timePage;
        }

        $this->setState($chatId, 'voice_recipe_times', $draft);
        if ($currentDays !== $prevDays || $selectedTimes !== $prevTimes) {
            $this->telegram->editAndAnswer(
                $chatId,
                $messageId,
                $this->buildQuickSchedulePrompt($draft, $lang),
                $this->buildQuickScheduleKeyboard($draft, $lang),
                $callbackId
            );
            return;
        }
        $this->telegram->answerCallbackQuery($callbackId);
    }

    /**
     * @param array<string, mixed> $draft
     */
    private function buildQuickSchedulePrompt(array $draft, string $lang = 'uz'): string
    {
        $meds = is_array($draft['medications'] ?? null) ? $draft['medications'] : [];
        $firstTitle = Support::escape((string) ($meds[0]['title'] ?? 'Dori'));
        $transcript = (string) ($draft['transcript'] ?? '');
        $fromVoice = !empty($draft['from_voice']);
        $days = Support::normalizeWeekdays(is_array($meds[0]['weekdays'] ?? null) ? $meds[0]['weekdays'] : [1, 2, 3, 4, 5, 6, 7]);
        if ($days === []) {
            $days = [1, 2, 3, 4, 5, 6, 7];
        }
        $daysLabel = Support::formatWeekdays(implode(',', $days), $lang);
        $times = is_array($draft['selected_times'] ?? null) ? $draft['selected_times'] : [];
        $timesText = $times === []
            ? match ($lang) {
                'ru' => 'Не выбрано',
                'en' => 'Not selected',
                default => 'Hali tanlanmagan',
            }
            : implode(', ', $times);

        $header = ($fromVoice && $transcript !== '')
            ? sprintf("🎙 <i>«%s»</i>\n\n", Support::escape($transcript))
            : '';

        return $header . match ($lang) {
            'ru' => "💊 Лекарство: <b>{$firstTitle}</b>\n"
                . "📅 Дни: <b>" . Support::escape($daysLabel) . "</b>\n"
                . "⏰ Время: <b>" . Support::escape($timesText) . "</b>\n\n"
                . 'Выберите категорию дней и время (или напишите: <code>09:00, 21:00</code>):',
            'en' => "💊 Medicine: <b>{$firstTitle}</b>\n"
                . "📅 Days: <b>" . Support::escape($daysLabel) . "</b>\n"
                . "⏰ Time: <b>" . Support::escape($timesText) . "</b>\n\n"
                . 'Pick a day category and time (or type: <code>09:00, 21:00</code>):',
            default => "💊 Dori: <b>{$firstTitle}</b>\n"
                . "📅 Kunlar: <b>" . Support::escape($daysLabel) . "</b>\n"
                . "⏰ Vaqtlar: <b>" . Support::escape($timesText) . "</b>\n\n"
                . 'Kun kategoriyasini va vaqtni tanlang (yoki yozing: <code>09:00, 21:00</code>):',
        };
    }

    /**
     * @param array<string, mixed> $draft
     * @return array<string, mixed>
     */
    private function buildQuickScheduleKeyboard(array $draft, string $lang = 'uz'): array
    {
        $meds = is_array($draft['medications'] ?? null) ? $draft['medications'] : [];
        $days = Support::normalizeWeekdays(is_array($meds[0]['weekdays'] ?? null) ? $meds[0]['weekdays'] : [1, 2, 3, 4, 5, 6, 7]);
        if ($days === []) {
            $days = [1, 2, 3, 4, 5, 6, 7];
        }
        $times = is_array($draft['selected_times'] ?? null) ? $draft['selected_times'] : [];

        $isAll = $days === [1, 2, 3, 4, 5, 6, 7];
        $isWork = $days === [1, 2, 3, 4, 5];
        $isOdd = $days === [1, 3, 5];
        $isEven = $days === [2, 4, 6];
        $isWeekend = $days === [6, 7];
        $isCustom = !$isAll && !$isWork && !$isOdd && !$isEven && !$isWeekend;

        $shortDays = match ($lang) {
            'ru' => [1 => 'Пн', 2 => 'Вт', 3 => 'Ср', 4 => 'Чт', 5 => 'Пт', 6 => 'Сб', 7 => 'Вс'],
            'en' => [1 => 'Mo', 2 => 'Tu', 3 => 'We', 4 => 'Th', 5 => 'Fr', 6 => 'Sa', 7 => 'Su'],
            default => [1 => 'Du', 2 => 'Se', 3 => 'Ch', 4 => 'Pa', 5 => 'Ju', 6 => 'Sh', 7 => 'Ya'],
        };
        $dayRow = [];
        foreach ($shortDays as $d => $label) {
            $mark = ($isCustom && in_array($d, $days, true)) ? '✓' : '';
            $dayRow[] = ['text' => $mark . $label, 'callback_data' => 'vday:' . $d];
        }

        $tBtn = static function (string $t) use ($times): array {
            return ['text' => (in_array($t, $times, true) ? '✅ ' : '') . $t, 'callback_data' => 'vtime:' . $t];
        };

        $timePage = (int) ($draft['time_page'] ?? 6);
        $rows = [
            [
                ['text' => ($isAll ? '✅ ' : '') . ($lang === 'ru' ? 'Каждый день' : ($lang === 'en' ? 'Every day' : 'Har kuni')), 'callback_data' => 'vday:all'],
                ['text' => ($isWork ? '✅ ' : '') . ($lang === 'ru' ? 'Пн–Пт' : ($lang === 'en' ? 'Mon–Fri' : 'Dush–Jum')), 'callback_data' => 'vday:workdays'],
            ],
            [
                ['text' => ($isOdd ? '✅ ' : '') . ($lang === 'ru' ? 'Нечёт' : ($lang === 'en' ? 'Odd' : 'Toq kunlar')), 'callback_data' => 'vday:odd'],
                ['text' => ($isEven ? '✅ ' : '') . ($lang === 'ru' ? 'Чёт' : ($lang === 'en' ? 'Even' : 'Juft kunlar')), 'callback_data' => 'vday:even'],
                ['text' => ($isWeekend ? '✅ ' : '') . ($lang === 'ru' ? 'Выходн.' : ($lang === 'en' ? 'Weekend' : 'Dam olish')), 'callback_data' => 'vday:weekend'],
            ],
            $dayRow,
        ];

        foreach ($this->buildTimePeriodRows($times, $timePage, 'vtime') as $tr) {
            $rows[] = $tr;
        }

        $footer = [];
        if ($times !== []) {
            $footer[] = ['text' => $lang === 'ru' ? '🧹 Сбросить' : ($lang === 'en' ? '🧹 Clear' : '🧹 Tozalash'), 'callback_data' => 'vtime:clear'];
        }
        $cnt = count($times);
        $nextLabel = $lang === 'ru'
            ? ($cnt > 0 ? "➡️ Далее ({$cnt})" : '➡️ Далее')
            : ($lang === 'en'
                ? ($cnt > 0 ? "➡️ Next ({$cnt})" : '➡️ Next')
                : ($cnt > 0 ? "➡️ Keyingi ({$cnt} ta)" : '➡️ Keyingi'));
        $footer[] = ['text' => $nextLabel, 'callback_data' => 'vtime:save'];
        $rows[] = $footer;

        return ['inline_keyboard' => $rows];
    }

    /**
     * Parses explicit weekdays or schedule presets from free text (UZ/RU/EN).
     * Returns empty array when no weekday is explicitly mentioned.
     *
     * @return array<int, int>
     */
    private function parseWeekdaysFromText(string $text): array
    {
        $lower = mb_strtolower(trim($text), 'UTF-8');
        if ($lower === '') {
            return [];
        }
        if (preg_match('/(?:^|[^\p{L}])(?:har\s+kuni|kundalik|каждый\s+день|ежедневно|every\s*day|daily)(?=[^\p{L}]|$)/u', $lower) === 1) {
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

        $patterns = [
            1 => '/(?:^|[^\p{L}])(?:dush[ao]n(?:ba|cha|ga)|dushamba|dush|понедельник\w*|пн|monday|mon)(?=[^\p{L}]|$)/u',
            2 => '/(?:^|[^\p{L}])(?:sey?shan(?:ba|cha|ga)|seshamba|sesh|вторник\w*|вт|tuesday|tue)(?=[^\p{L}]|$)/u',
            3 => '/(?:^|[^\p{L}])(?:chorshan(?:ba|cha|ga)|chorshamba|chor|сред[ауы]|ср|wednesday|wed)(?=[^\p{L}]|$)/u',
            4 => '/(?:^|[^\p{L}])(?:payshan(?:ba|cha|ga)|payshamba|pay|четверг\w*|чт|thursday|thu)(?=[^\p{L}]|$)/u',
            5 => '/(?:^|[^\p{L}])(?:juma|jum|пятниц\w*|пт|friday|fri)(?=[^\p{L}]|$)/u',
            6 => '/(?:^|[^\p{L}])(?:shan(?:ba|cha|ga)|shan|суббот\w*|сб|saturday|sat)(?=[^\p{L}]|$)/u',
            7 => '/(?:^|[^\p{L}])(?:yakshan(?:ba|cha|ga)|yakshamba|yak|воскресень\w*|вс|sunday|sun)(?=[^\p{L}]|$)/u',
        ];
        $found = [];
        foreach ($patterns as $iso => $regex) {
            if (preg_match($regex, $lower) === 1) {
                $found[] = $iso;
            }
        }
        return Support::normalizeWeekdays($found);
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function buildWeekdaysPrompt(array $payload, string $lang = 'uz'): string
    {
        $days = Support::normalizeWeekdays($payload['days'] ?? []);
        $selectedText = $days === []
            ? match ($lang) {
                'ru' => 'Не выбрано',
                'en' => 'Not selected',
                default => 'Hali tanlanmagan',
            }
            : Support::formatWeekdays(implode(',', $days), $lang);

        return match ($lang) {
            'ru' => "📅 <b>Выберите дни приёма</b>\n\n"
                . sprintf("💊 Лекарство: <b>%s</b>\n", Support::escape((string) ($payload['title'] ?? '')))
                . sprintf("✅ Выбрано: <b>%s</b>\n\n", Support::escape($selectedText))
                . 'Нажмите кнопки ниже или напишите дни (например: <code>пн ср пт</code>):',
            'en' => "📅 <b>Choose days</b>\n\n"
                . sprintf("💊 Medicine: <b>%s</b>\n", Support::escape((string) ($payload['title'] ?? '')))
                . sprintf("✅ Selected: <b>%s</b>\n\n", Support::escape($selectedText))
                . 'Tap buttons below or type days (e.g. <code>mon wed fri</code>):',
            default => "📅 <b>Kunlarni tanlang</b>\n\n"
                . sprintf("💊 Dori: <b>%s</b>\n", Support::escape((string) ($payload['title'] ?? '')))
                . sprintf("✅ Tanlangan: <b>%s</b>\n\n", Support::escape($selectedText))
                . 'Tugmalardan belgilang yoki yozing (masalan: <code>dush chor jum</code>):',
        };
    }

    /**
     * @param array<int, int> $selectedDays
     * @return array<string, mixed>
     */
    private function buildWeekdaysKeyboard(array $selectedDays, string $lang = 'uz'): array
    {
        $labels = Support::weekdayLabels($lang);
        $btn = static function (int $d) use ($labels, $selectedDays): array {
            $prefix = in_array($d, $selectedDays, true) ? '✅ ' : '';
            return ['text' => $prefix . $labels[$d], 'callback_data' => 'wday:' . $d];
        };

        return [
            'inline_keyboard' => [
                [$btn(1), $btn(2), $btn(3)],
                [$btn(4), $btn(5), $btn(6)],
                [$btn(7)],
                [
                    ['text' => $lang === 'ru' ? '📅 Каждый день' : ($lang === 'en' ? '📅 Every day' : '📅 Har kuni'), 'callback_data' => 'wday:all'],
                    ['text' => $lang === 'ru' ? '📆 Пн–Пт' : ($lang === 'en' ? '📆 Mon–Fri' : '📆 Dush–Jum'), 'callback_data' => 'wday:workdays'],
                ],
                [
                    ['text' => $lang === 'ru' ? 'Нечёт (Пн,Ср,Пт)' : ($lang === 'en' ? 'Odd (M,W,F)' : 'Toq (Du,Ch,Ju)'), 'callback_data' => 'wday:odd'],
                    ['text' => $lang === 'ru' ? 'Чёт (Вт,Чт,Сб)' : ($lang === 'en' ? 'Even (T,T,S)' : 'Juft (Se,Pa,Sh)'), 'callback_data' => 'wday:even'],
                ],
                [
                    ['text' => $lang === 'ru' ? '🌴 Выходные (Сб,Вс)' : ($lang === 'en' ? '🌴 Weekends (S,S)' : '🌴 Dam olish (Sh,Ya)'), 'callback_data' => 'wday:weekend'],
                ],
                [
                    ['text' => $lang === 'ru' ? '🧹 Сбросить' : ($lang === 'en' ? '🧹 Clear' : '🧹 Tozalash'), 'callback_data' => 'wday:clear'],
                    ['text' => $lang === 'ru' ? '✅ Готово' : ($lang === 'en' ? '✅ Done' : '✅ Tayyor'), 'callback_data' => 'wday:next'],
                ],
            ],
        ];
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function buildTimesPrompt(array $payload, string $lang = 'uz'): string
    {
        $times = is_array($payload['times'] ?? null) ? $payload['times'] : [];
        $timesText = $times === []
            ? match ($lang) {
                'ru' => 'пока не выбрано',
                'en' => 'not selected yet',
                default => 'hali tanlanmagan',
            }
            : implode(', ', $times);
        $days = Support::normalizeWeekdays($payload['days'] ?? [1, 2, 3, 4, 5, 6, 7]);
        $daysCsv = implode(',', $days !== [] ? $days : [1, 2, 3, 4, 5, 6, 7]);
        $daysLabel = Support::formatWeekdays($daysCsv, $lang);
        $title = Support::escape((string) ($payload['title'] ?? ''));

        return match ($lang) {
            'ru' => "⏰ <b>Во сколько принимать? · 2/3</b>\n\n"
                . "💊 <b>{$title}</b>  •  📅 <b>" . Support::escape($daysLabel) . "</b>\n"
                . '🕒 Выбрано: <b>' . Support::escape($timesText) . "</b>\n\n"
                . 'Нажмите время ниже или напишите (<code>08:30, 20:30</code>):',
            'en' => "⏰ <b>What time? · 2/3</b>\n\n"
                . "💊 <b>{$title}</b>  •  📅 <b>" . Support::escape($daysLabel) . "</b>\n"
                . '🕒 Selected: <b>' . Support::escape($timesText) . "</b>\n\n"
                . 'Tap a time below or type (<code>08:30, 20:30</code>):',
            default => "⏰ <b>Qaysi soatlarda ichiladi? · 2/3</b>\n\n"
                . "💊 <b>{$title}</b>  •  📅 <b>" . Support::escape($daysLabel) . "</b>\n"
                . '🕒 Tanlangan: <b>' . Support::escape($timesText) . "</b>\n\n"
                . 'Kerakli vaqtga bosing yoki yozing (<code>08:30, 20:30</code>):',
        };
    }

    /**
     * @param array<int, string> $selectedTimes
     * @return array<string, mixed>
     */
    private function buildTimesKeyboard(array $selectedTimes, string $lang = 'uz', int $pageStart = 6): array
    {
        $rows = $this->buildTimePeriodRows($selectedTimes, $pageStart, 'wtime');

        $daysBtn = [
            'text' => $lang === 'ru' ? '📅 Изменить дни' : ($lang === 'en' ? '📅 Change days' : '📅 Kunlarni o‘zgartirish'),
            'callback_data' => 'wtime:days',
        ];
        if ($selectedTimes !== []) {
            $rows[] = [
                $daysBtn,
                ['text' => $lang === 'ru' ? '🧹 Сброс' : ($lang === 'en' ? '🧹 Clear' : '🧹 Tozalash'), 'callback_data' => 'wtime:clear'],
            ];
        } else {
            $rows[] = [$daysBtn];
        }

        $cnt = count($selectedTimes);
        $nextLabel = $lang === 'ru'
            ? ($cnt > 0 ? "➡️ Далее ({$cnt}) →" : '➡️ Далее')
            : ($lang === 'en'
                ? ($cnt > 0 ? "➡️ Next ({$cnt}) →" : '➡️ Next')
                : ($cnt > 0 ? "➡️ Keyingi ({$cnt} ta) →" : '➡️ Keyingi'));

        $rows[] = [
            ['text' => $nextLabel, 'callback_data' => 'wtime:save'],
        ];

        return ['inline_keyboard' => $rows];
    }

    /**
     * Builds a clean 4x3 24-hour (00:00–23:30, 30-min steps) tabbed time picker + 2x/3x quick presets.
     *
     * @param array<int, string> $selectedTimes
     * @return array<int, array<int, array<string, string>>>
     */
    private function buildTimePeriodRows(array $selectedTimes, int $pageStart, string $prefix): array
    {
        if (!in_array($pageStart, [0, 6, 12, 18], true)) {
            $pageStart = 6;
        }
        $periods = [
            0 => ['🌃', '00–05'],
            6 => ['🌅', '06–11'],
            12 => ['☀️', '12–17'],
            18 => ['🌙', '18–23'],
        ];
        $tabRow = [];
        foreach ($periods as $start => [$icon, $label]) {
            $hasSelected = false;
            foreach ($selectedTimes as $st) {
                $h = (int) substr($st, 0, 2);
                if ($h >= $start && $h <= $start + 5) {
                    $hasSelected = true;
                    break;
                }
            }
            $txt = ($pageStart === $start ? '● ' : "{$icon} ") . $label . ($hasSelected ? '•' : '');
            $tabRow[] = ['text' => $txt, 'callback_data' => "{$prefix}:page:{$start}"];
        }

        $rows = [$tabRow];
        $chunk = [];
        for ($h = $pageStart; $h <= $pageStart + 5; $h++) {
            foreach ([0, 30] as $m) {
                $time = sprintf('%02d:%02d', $h, $m);
                $chunk[] = [
                    'text' => (in_array($time, $selectedTimes, true) ? '✓ ' : '') . $time,
                    'callback_data' => "{$prefix}:{$time}",
                ];
                if (count($chunk) === 4) {
                    $rows[] = $chunk;
                    $chunk = [];
                }
            }
        }
        if ($chunk !== []) {
            $rows[] = $chunk;
        }

        $rows[] = [
            ['text' => '⚡️ 2× 09/21', 'callback_data' => "{$prefix}:p:09:00,21:00"],
            ['text' => '⚡️ 3× 08/14/20', 'callback_data' => "{$prefix}:p:08:00,14:00,20:00"],
            ['text' => '⚡️ 3× 09/15/21', 'callback_data' => "{$prefix}:p:09:00,15:00,21:00"],
        ];

        return $rows;
    }

    /**
     * Parses custom course duration input (e.g. "2", "5 kun", "2 hafta", "1 oy", "muntazam").
     *
     * @return array{days: ?int}|null
     */
    private function parseCourseDaysInput(string $text): ?array
    {
        $clean = mb_strtolower(trim($text), 'UTF-8');
        if ($clean === '') {
            return null;
        }
        if (preg_match('/^(?:0|muntazam|doimiy|cheksiz|har\s+doim|постоянно|бессрочно|ongoing|forever|always)$/u', $clean) === 1) {
            return ['days' => null];
        }
        if (preg_match('/^(\d{1,3})\s*(?:hafta\w*|недел\w*|weeks?)$/u', $clean, $m) === 1) {
            $n = max(1, min(3650, (int) $m[1] * 7));
            return ['days' => $n];
        }
        if (preg_match('/^(\d{1,2})\s*(?:oy\w*|месяц\w*|months?)$/u', $clean, $m) === 1) {
            $n = max(1, min(3650, (int) $m[1] * 30));
            return ['days' => $n];
        }
        if (preg_match('/^(\d{1,4})(?:\s*(?:kun\w*|дн(?:я|ей)|день|days?))?$/u', $clean, $m) === 1) {
            $n = (int) $m[1];
            if ($n >= 1 && $n <= 3650) {
                return ['days' => $n];
            }
        }
        return null;
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function buildCoursePrompt(array $payload, string $lang = 'uz'): string
    {
        $days = Support::normalizeWeekdays($payload['days'] ?? [1, 2, 3, 4, 5, 6, 7]);
        $daysCsv = implode(',', $days !== [] ? $days : [1, 2, 3, 4, 5, 6, 7]);
        $daysLabel = Support::formatWeekdays($daysCsv, $lang);
        $times = is_array($payload['times'] ?? null) ? $payload['times'] : [];
        $timesText = implode(', ', $times);
        $title = Support::escape((string) ($payload['title'] ?? ''));

        return match ($lang) {
            'ru' => "📆 <b>Сколько дней принимать? (3/3)</b>\n\n"
                . "💊 <b>{$title}</b>\n📅 " . Support::escape($daysLabel) . " • ⏰ " . Support::escape($timesText) . "\n\n"
                . 'Выберите кнопку или введите своё число (например: <code>4</code>, <code>12</code>, <code>45</code>, <code>2 недели</code> или <code>постоянно</code>):',
            'en' => "📆 <b>For how many days? (3/3)</b>\n\n"
                . "💊 <b>{$title}</b>\n📅 " . Support::escape($daysLabel) . " • ⏰ " . Support::escape($timesText) . "\n\n"
                . 'Tap a button or type any number (e.g. <code>4</code>, <code>12</code>, <code>45</code>, <code>2 weeks</code>, or <code>ongoing</code>):',
            default => "📆 <b>Necha kun ichiladi? (3/3)</b>\n\n"
                . "💊 <b>{$title}</b>\n📅 " . Support::escape($daysLabel) . " • ⏰ " . Support::escape($timesText) . "\n\n"
                . 'Tugmadan tanlang yoki necha kun ichishini o‘zingiz yozing (masalan: <code>4</code>, <code>12</code>, <code>45</code>, <code>2 hafta</code> yoki <code>muntazam</code>):',
        };
    }

    /**
     * @return array<string, mixed>
     */
    private function buildCourseKeyboard(string $lang = 'uz'): array
    {
        $u = $lang === 'ru' ? ' дн.' : ($lang === 'en' ? 'd' : ' kun');
        $ong = $lang === 'ru' ? '♾ Постоянно' : ($lang === 'en' ? '♾ Ongoing' : '♾ Muntazam (doimiy)');
        return [
            'inline_keyboard' => [
                [
                    ['text' => "2{$u}", 'callback_data' => 'wcourse:2'],
                    ['text' => "3{$u}", 'callback_data' => 'wcourse:3'],
                    ['text' => "5{$u}", 'callback_data' => 'wcourse:5'],
                    ['text' => "7{$u}", 'callback_data' => 'wcourse:7'],
                ],
                [
                    ['text' => "10{$u}", 'callback_data' => 'wcourse:10'],
                    ['text' => "14{$u}", 'callback_data' => 'wcourse:14'],
                    ['text' => "21{$u}", 'callback_data' => 'wcourse:21'],
                    ['text' => "30{$u}", 'callback_data' => 'wcourse:30'],
                ],
                [
                    ['text' => $ong, 'callback_data' => 'wcourse:0'],
                ],
            ],
        ];
    }

    /**
     * Parses strict HH:MM times first, falling back to natural phrases like "ertalab 9 da" / "утром в 9".
     *
     * @return array<int, string>
     */
    private function extractTimesWithAiFallback(string $text, string $lang): array
    {
        $direct = Support::parseTimesInput($text);
        if ($direct !== []) {
            return $direct;
        }
        $parsed = $this->recipeParser->parse('Paratsetamol ' . $text, $lang, false);
        $times = $parsed['medications'][0]['times'] ?? [];
        if (!is_array($times) || $times === []) {
            return [];
        }
        $clean = array_values(array_unique(array_filter(array_map('strval', $times), static fn (string $t): bool => preg_match('/^\d{2}:\d{2}$/', $t) === 1)));
        sort($clean);
        return $clean;
    }

    private function afterSaveHint(string $lang): string
    {
        return match ($lang) {
            'ru' => 'Добавить ещё — <b>💊 Добавить лекарство</b> · Список — <b>📋 Моё расписание</b>',
            'en' => 'Add another — <b>💊 Add medicine</b> · List — <b>📋 My schedule</b>',
            default => 'Yana qo‘shish — <b>💊 Dori qo‘shish</b> · Ko‘rish — <b>📋 Jadvalim</b>',
        };
    }

    /**
     * @param array<string, mixed> $user
     * @param array<string, mixed> $payload
     */
    private function buildSavedSummary(array $user, array $payload, ?int $courseDays, string $lang = 'uz'): string
    {
        $daysCsv = implode(',', Support::normalizeWeekdays($payload['days'] ?? [1, 2, 3, 4, 5, 6, 7]));
        $times = is_array($payload['times'] ?? null) ? $payload['times'] : [];
        $timesCount = count($times);
        $courseText = $courseDays !== null && $courseDays > 0
            ? ($courseDays . ($lang === 'ru' ? ' дн.' : ($lang === 'en' ? ' days' : ' kun')))
            : ($lang === 'ru' ? 'Постоянно' : ($lang === 'en' ? 'Ongoing' : 'Muntazam (doimiy)'));

        if ($lang === 'ru') {
            return "✅ <b>Лекарство сохранено!</b>\n\n"
                . sprintf("👤 <b>Пациент:</b> %s\n", Support::escape((string) ($user['patient_name'] ?? '')))
                . sprintf("💊 <b>Лекарство:</b> %s\n", Support::escape((string) ($payload['title'] ?? '')))
                . (!empty($payload['dose_text']) ? sprintf("📝 <b>Доза:</b> %s\n", Support::escape((string) $payload['dose_text'])) : '')
                . sprintf("📅 <b>Дни:</b> %s\n", Support::escape(Support::formatWeekdays($daysCsv, $lang)))
                . sprintf("⏰ <b>Время (%d р./день):</b> %s\n", $timesCount, Support::escape(implode(', ', $times)))
                . (isset($payload['stock_count']) && $payload['stock_count'] !== null ? sprintf("📦 <b>Остаток:</b> %d шт.\n", (int) $payload['stock_count']) : '')
                . sprintf("📆 <b>Курс:</b> %s", Support::escape($courseText));
        }

        if ($lang === 'en') {
            return "✅ <b>Medicine saved!</b>\n\n"
                . sprintf("👤 <b>Patient:</b> %s\n", Support::escape((string) ($user['patient_name'] ?? '')))
                . sprintf("💊 <b>Medicine:</b> %s\n", Support::escape((string) ($payload['title'] ?? '')))
                . (!empty($payload['dose_text']) ? sprintf("📝 <b>Dose:</b> %s\n", Support::escape((string) $payload['dose_text'])) : '')
                . sprintf("📅 <b>Days:</b> %s\n", Support::escape(Support::formatWeekdays($daysCsv, $lang)))
                . sprintf("⏰ <b>Times (%dx/day):</b> %s\n", $timesCount, Support::escape(implode(', ', $times)))
                . (isset($payload['stock_count']) && $payload['stock_count'] !== null ? sprintf("📦 <b>Stock:</b> %d pcs\n", (int) $payload['stock_count']) : '')
                . sprintf("📆 <b>Course:</b> %s", Support::escape($courseText));
        }

        return "✅ <b>Dori muvaffaqiyatli saqlandi!</b>\n\n"
            . sprintf("👤 <b>Bemor:</b> %s\n", Support::escape((string) ($user['patient_name'] ?? '')))
            . sprintf("💊 <b>Dori:</b> %s\n", Support::escape((string) ($payload['title'] ?? '')))
            . (!empty($payload['dose_text']) ? sprintf("📝 <b>Doza:</b> %s\n", Support::escape((string) $payload['dose_text'])) : '')
            . sprintf("📅 <b>Kunlar:</b> %s\n", Support::escape(Support::formatWeekdays($daysCsv, $lang)))
            . sprintf("⏰ <b>Vaqtlar (%d mahal):</b> %s\n", $timesCount, Support::escape(implode(', ', $times)))
            . (isset($payload['stock_count']) && $payload['stock_count'] !== null ? sprintf("📦 <b>Qoldiq:</b> %d dona\n", (int) $payload['stock_count']) : '')
            . sprintf("📆 <b>Kurs muddati:</b> %s", Support::escape($courseText));
    }

    /**
     * @return array<string, mixed>
     */
    private function mainMenuKeyboard(string $lang = 'uz'): array
    {
        if ($lang === 'ru') {
            return [
                'keyboard' => [
                    [['text' => '💊 Добавить лекарство'], ['text' => '📋 Моё расписание']],
                    [['text' => '🎙 Голосом'], ['text' => '⚙️ Настройки']],
                ],
                'resize_keyboard' => true,
            ];
        }
        if ($lang === 'en') {
            return [
                'keyboard' => [
                    [['text' => '💊 Add medicine'], ['text' => '📋 My schedule']],
                    [['text' => '🎙 By voice'], ['text' => '⚙️ Settings']],
                ],
                'resize_keyboard' => true,
            ];
        }
        return [
            'keyboard' => [
                [['text' => '💊 Dori qo‘shish'], ['text' => '📋 Jadvalim']],
                [['text' => '🎙 Ovoz bilan'], ['text' => '⚙️ Sozlamalar']],
            ],
            'resize_keyboard' => true,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function cancelKeyboard(string $lang = 'uz'): array
    {
        $label = $lang === 'ru' ? '❌ Отмена' : ($lang === 'en' ? '❌ Cancel' : '❌ Bekor qilish');
        return [
            'keyboard' => [
                [['text' => $label]],
            ],
            'resize_keyboard' => true,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function ensureUser(int $chatId, ?string $username): array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM users WHERE telegram_chat_id = :cid');
        $stmt->execute([':cid' => $chatId]);
        $user = $stmt->fetch();

        $now = Support::nowUtc();
        if (!$user) {
            $ins = $this->pdo->prepare(
                'INSERT INTO users (telegram_chat_id, telegram_username, patient_name, timezone, is_active, created_at, updated_at)
                 VALUES (:cid, :uname, NULL, :tz, 1, :created, :updated)'
            );
            $ins->execute([
                ':cid' => $chatId,
                ':uname' => $username,
                ':tz' => $this->defaultTimezone,
                ':created' => $now,
                ':updated' => $now,
            ]);
            $stmt->execute([':cid' => $chatId]);
            return (array) $stmt->fetch();
        }

        if (($username !== null && $username !== $user['telegram_username']) || (int) ($user['is_active'] ?? 1) === 0) {
            $nextUname = $username !== null ? $username : $user['telegram_username'];
            $upd = $this->pdo->prepare('UPDATE users SET telegram_username = :uname, is_active = 1, last_seen_at = :now, updated_at = :now WHERE id = :id');
            $upd->execute([':uname' => $nextUname, ':now' => $now, ':id' => $user['id']]);
            $user['telegram_username'] = $nextUname;
            $user['is_active'] = 1;
            $user['last_seen_at'] = $now;
        } else {
            // Update last_seen_at at most once every 5 minutes so admin panel shows real activity without extra DB writes
            $lastSeenTs = !empty($user['last_seen_at']) ? (strtotime((string) $user['last_seen_at'] . ' UTC') ?: 0) : 0;
            if ((time() - $lastSeenTs) >= 300) {
                $upd = $this->pdo->prepare('UPDATE users SET last_seen_at = :now WHERE id = :id');
                $upd->execute([':now' => $now, ':id' => $user['id']]);
                $user['last_seen_at'] = $now;
            }
        }

        return $user;
    }

    /**
     * @return array{step: string, payload: array<string, mixed>}|null
     */
    private function getState(int $chatId): ?array
    {
        $stmt = $this->pdo->prepare('SELECT step, payload_json FROM bot_states WHERE telegram_chat_id = :cid');
        $stmt->execute([':cid' => $chatId]);
        $row = $stmt->fetch();
        if (!$row) {
            return null;
        }
        $payload = json_decode((string) $row['payload_json'], true);
        return [
            'step' => (string) $row['step'],
            'payload' => is_array($payload) ? $payload : [],
        ];
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function setState(int $chatId, string $step, array $payload): void
    {
        $json = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '{}';
        $now = Support::nowUtc();

        $existsStmt = $this->pdo->prepare('SELECT 1 FROM bot_states WHERE telegram_chat_id = :cid');
        $existsStmt->execute([':cid' => $chatId]);
        if ($existsStmt->fetchColumn()) {
            $upd = $this->pdo->prepare(
                'UPDATE bot_states SET step = :step, payload_json = :json, updated_at = :now WHERE telegram_chat_id = :cid'
            );
            $upd->execute([':step' => $step, ':json' => $json, ':now' => $now, ':cid' => $chatId]);
            return;
        }

        $ins = $this->pdo->prepare(
            'INSERT INTO bot_states (telegram_chat_id, step, payload_json, updated_at) VALUES (:cid, :step, :json, :now)'
        );
        $ins->execute([':cid' => $chatId, ':step' => $step, ':json' => $json, ':now' => $now]);
    }

    private function clearState(int $chatId): void
    {
        $stmt = $this->pdo->prepare('DELETE FROM bot_states WHERE telegram_chat_id = :cid');
        $stmt->execute([':cid' => $chatId]);
    }
}
