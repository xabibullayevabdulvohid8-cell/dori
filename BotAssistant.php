<?php

declare(strict_types=1);

namespace DoriBot;

use Throwable;

/**
 * Friendly conversational responder for free-text questions in @dori_time_bot (UZ / RU / EN).
 * Always credits Abdulvohid as the creator and stays medically safe (no prescribing).
 */
final class BotAssistant
{
    public static function reply(string $text, string $patientName = '', string $lang = 'uz', string $timezone = 'Asia/Tashkent'): string
    {
        $clean = trim($text);
        $lower = mb_strtolower($clean, 'UTF-8');
        $lower = str_replace(['‘', '’', 'ʻ', 'ʼ', '`'], "'", $lower);
        $name = trim($patientName) !== '' ? Support::escape(trim($patientName)) : ($lang === 'ru' ? 'друг' : ($lang === 'en' ? 'friend' : 'do‘stim'));

        // 1) Creator questions
        if (self::matchesAny($lower, [
            'kim yaratgan', 'kim yasagan', 'kim qilgan', 'kim tuzgan', 'muallif', 'yaratuvch', 'egasi kim', 'dasturchi',
            'кто тебя создал', 'кто создал', 'кто сделал', 'автор', 'разработчик', 'создатель',
            'who created', 'who made', 'who built', 'creator', 'author', 'developer',
        ])) {
            return match ($lang) {
                'ru' => "😊 <b>Меня создал Abdulvohid!</b>\n\nЯ бот <b>Dori Vaqti</b> — помогаю вовремя принимать лекарства и беречь здоровье.",
                'en' => "😊 <b>Abdulvohid created me!</b>\n\nI’m <b>Dori Vaqti</b> — here to remind you to take your medicines on time.",
                default => "😊 <b>Abdulvohid meni yaratgan!</b>\n\nMen <b>Dori Vaqti</b> botman — sizga va yaqinlaringizga dorilarni o‘z vaqtida ichishga yordam berish uchun yaratilganman.",
            };
        }

        // 2) Greetings
        if (self::matchesAny($lower, [
            'assalomu alaykum', 'assalom', 'salom', 'qalaysiz', 'qandaysiz', 'yaxshimisiz',
            'привет', 'здравствуйте', 'добрый день', 'доброе утро', 'добрый вечер', 'как дела',
            'hello', 'hi', 'hey', 'good morning', 'good evening', 'how are you',
        ]) && mb_strlen($lower, 'UTF-8') <= 40) {
            return match ($lang) {
                'ru' => "Здравствуйте, <b>{$name}</b>! 👋\n\nЧем могу помочь? Можете написать название лекарства, отправить 🎙 голосовое сообщение или задать вопрос.",
                'en' => "Hello, <b>{$name}</b>! 👋\n\nHow can I help? Type a medicine, send a 🎙 voice message, or ask me a question.",
                default => "Assalomu alaykum, <b>{$name}</b>! 👋\n\nQanday yordam bera olaman? Dori qo‘shishingiz, 🎙 ovozli xabar yuborishingiz yoki menga savol yozishingiz mumkin.",
            };
        }

        // 3) Thanks / praise
        if (self::matchesAny($lower, [
            'rahmat', 'raxmat', 'tashakkur', 'barakalla', 'zor', 'zo\'r', 'ajoyib', 'gap yo\'q', 'yaxshi bot', 'malades',
            'спасибо', 'благодарю', 'молодец', 'круто', 'отлично', 'класс', 'хороший бот',
            'thank', 'thanks', 'awesome', 'great', 'good job', 'nice',
        ]) && mb_strlen($lower, 'UTF-8') <= 45) {
            return match ($lang) {
                'ru' => "Пожалуйста, <b>{$name}</b>! 🌟\n\nБудьте всегда здоровы! Если понадобится напомнить о лекарстве — я рядом.",
                'en' => "You’re welcome, <b>{$name}</b>! 🌟\n\nStay healthy! I’m always here when you need a reminder.",
                default => "Arzimaydi, <b>{$name}</b>! 🌟\n\nSog‘-salomat bo‘ling! Qachon dori eslatmasi kerak bo‘lsa, men doim xizmatingizdaman.",
            };
        }

        // 4) Time / date questions
        if (self::matchesAny($lower, [
            'soat necha', 'soat qancha', 'vaqt qancha', 'bugun qaysi kun', 'bugun sana', 'nechanchi sana',
            'который час', 'сколько времени', 'какой сегодня день', 'какая дата',
            'what time', 'what day', 'today\'s date',
        ])) {
            $now = Support::userLocalNow($timezone);
            $dayName = Support::weekdayLabels($lang)[(int) $now->format('N')];
            $t = $now->format('H:i');
            $d = $now->format('d.m.Y');
            return match ($lang) {
                'ru' => "🕐 Сейчас: <b>{$t}</b>\n📅 Сегодня: <b>{$d} ({$dayName})</b>",
                'en' => "🕐 Time now: <b>{$t}</b>\n📅 Today: <b>{$d} ({$dayName})</b>",
                default => "🕐 Hozir soat: <b>{$t}</b>\n📅 Bugun: <b>{$d} ({$dayName})</b>",
            };
        }

        // 5) Medical symptoms / prescribing safety check
        if (self::matchesAny($lower, [
            'qaysi dori', 'nima ichay', 'qanaqa dori', 'boshim og', 'oshqozon', 'isitma', 'harorat', 'bosim', 'tomog\'im', 'yo\'tal', 'shamolladim', 'davola', 'tashxis', 'maslahat ber',
            'какое лекарство', 'что выпить', 'болит голова', 'температура', 'давление', 'кашель', 'простуда', 'лечение', 'диагноз',
            'what medicine', 'which drug', 'headache', 'fever', 'blood pressure', 'cough', 'cold', 'diagnose', 'prescribe',
        ])) {
            return match ($lang) {
                'ru' => "🩺 <b>Я не могу назначать лекарства или ставить диагноз.</b>\n\nОбратитесь к врачу (в экстренной ситуации звоните <b>103</b>).\n\nА когда врач выпишет рецепт — отправьте его мне текстом или 🎙 голосом, и я буду напоминать вовремя!",
                'en' => "🩺 <b>I cannot prescribe medicines or give medical diagnoses.</b>\n\nPlease consult a doctor (call <b>103</b> in emergencies).\n\nOnce prescribed, send it here by text or 🎙 voice and I’ll remind you on time!",
                default => "🩺 <b>Men shifokor emasman — dori tavsiya qila olmayman yoki tashxis qo‘ya olmayman.</b>\n\nSog‘lig‘ingiz bezovta qilsa, shifokorga murojaat qiling (shoshilinch holatda <b>103</b> ga qo‘ng‘iroq qiling).\n\nShifokor yozib bergan dorilarni menga yozma yoki 🎙 ovozli yuborsangiz, o‘z vaqtida eslatib turaman!",
            };
        }

        // 6) How to use / capabilities / help
        if (self::matchesAny($lower, [
            'nima qila olasan', 'sen kimsan', 'kimsan', 'qanday ishlaydi', 'qanday qo\'shaman', 'qanday qosh', 'yordam', 'qo\'llanma', 'funksiyalar', 'nimalar bor', 'mini ilova', 'sayt',
            'что ты умеешь', 'кто ты', 'как работает', 'как добавить', 'помощь', 'инструкция', 'мини приложение', 'сайт',
            'what can you do', 'who are you', 'how does it work', 'how to add', 'help', 'guide', 'mini app',
        ])) {
            return match ($lang) {
                'ru' => "🤖 <b>Я — Dori Vaqti!</b> Вот чем я помогаю:\n\n"
                    . "• <b>💊 Добавить лекарство</b> — выбрать дни, время и срок\n"
                    . "• <b>🎙 Голосом или текстом</b> — напишите/скажите: <i>«Во вторник Кардиомагнил утром в 9 на 14 дней»</i>\n"
                    . "• <b>📋 Моё расписание</b> — посмотреть, изменить, пополнить остаток (+10)\n"
                    . "• <b>🔔 Умные напоминания</b> — текстом и голосом AI, называя вас по имени\n"
                    . "• <b>⚙️ Настройки</b> — язык (UZ/RU/EN), пол голоса, тихие часы и близкий человек",
                'en' => "🤖 <b>I’m Dori Vaqti!</b> Here’s how I help:\n\n"
                    . "• <b>💊 Add medicine</b> — pick days, times & course\n"
                    . "• <b>🎙 Voice or text</b> — say/type: <i>“Tuesday Aspirin morning at 9 for 14 days”</i>\n"
                    . "• <b>📋 My schedule</b> — view, edit, pause or restock (+10)\n"
                    . "• <b>🔔 Smart reminders</b> — text + AI voice calling you by name\n"
                    . "• <b>⚙️ Settings</b> — language (UZ/RU/EN), voice gender, quiet hours & caregiver",
                default => "🤖 <b>Men — Dori Vaqti botman!</b> Sizga shunday yordam beraman:\n\n"
                    . "• <b>💊 Dori qo‘shish</b> — kun, soat va necha kun ichishni tanlash\n"
                    . "• <b>🎙 Ovoz yoki yozma</b> — masalan: <i>«Seshanba Kardiomagnil ertalab 9 da 14 kun»</i>\n"
                    . "• <b>📋 Jadvalim</b> — ko‘rish, tahrirlash, to‘xtatish va qoldiq qo‘shish (+10)\n"
                    . "• <b>🔔 AI ovozli eslatma</b> — vaqti kelganda ismingizni aytib eslatish\n"
                    . "• <b>⚙️ Sozlamalar</b> — til (UZ/RU/EN), erkak/ayol ovozi, jim soatlar va yaqin inson",
            };
        }

        // 7) Optional LLM reply if GEMINI_API_KEY / OPENAI_API_KEY is configured in .env
        $llmReply = self::tryLlmReply($clean, $name, $lang);
        if ($llmReply !== null) {
            return $llmReply;
        }

        // 8) Polite, helpful fallback (never leaves the user stuck!)
        return match ($lang) {
            'ru' => "Я понял вас, <b>{$name}</b>! 😊\n\n"
                . "Вы можете:\n"
                . "• Написать лекарство прямо сюда (например: <i>«Аспирин каждый день утром в 9 на 14 дней»</i>)\n"
                . "• Отправить 🎙 <b>голосовое сообщение</b>\n"
                . "• Или задать вопрос (например: <i>«Кто тебя создал?»</i>, <i>«Что ты умеешь?»</i>)",
            'en' => "Got it, <b>{$name}</b>! 😊\n\n"
                . "You can:\n"
                . "• Type a medicine right here (e.g. <i>“Aspirin daily at 9 for 14 days”</i>)\n"
                . "• Send a 🎙 <b>voice message</b>\n"
                . "• Or ask a question (e.g. <i>“Who created you?”</i>, <i>“What can you do?”</i>)",
            default => "Tushundim, <b>{$name}</b>! 😊\n\n"
                . "Menga bemalol yozishingiz mumkin:\n"
                . "• Dori jadvalini yozing: <i>«Kardiomagnil har kuni ertalab 9 da 14 kun»</i>\n"
                . "• Yoki 🎙 <b>ovozli xabar</b> yuboring\n"
                . "• Yoki savol bering: <i>«Seni kim yaratgan?»</i>, <i>«Nima qila olasan?»</i>",
        };
    }

    /**
     * @param array<int, string> $keywords
     */
    private static function matchesAny(string $lower, array $keywords): bool
    {
        foreach ($keywords as $kw) {
            if (mb_strlen($kw, 'UTF-8') <= 4) {
                if (preg_match('/(?:^|[^\p{L}])' . preg_quote($kw, '/') . '(?:[^\p{L}]|$)/ui', $lower)) {
                    return true;
                }
            } elseif (str_contains($lower, $kw)) {
                return true;
            }
        }
        return false;
    }

    private static function tryLlmReply(string $text, string $name, string $lang): ?string
    {
        $geminiKey = trim(Env::get('GEMINI_API_KEY', ''));
        if ($geminiKey === '') {
            return null;
        }
        try {
            $model = Env::get('GEMINI_MODEL', 'gemini-2.5-flash');
            $url = 'https://generativelanguage.googleapis.com/v1beta/models/' . rawurlencode($model) . ':generateContent?key=' . rawurlencode($geminiKey);
            $sys = "You are Dori Vaqti, a friendly medicine reminder Telegram bot created by Abdulvohid. "
                . "If asked who created you, say: 'Abdulvohid meni yaratgan!' (in the user's language). "
                . "Respond warmly, concisely (max 4 short lines), in {$lang}. Never prescribe medicines or diagnose illnesses.";
            $body = json_encode([
                'systemInstruction' => ['parts' => [['text' => $sys]]],
                'contents' => [['parts' => [['text' => "User ({$name}): {$text}"]]]],
                'generationConfig' => ['temperature' => 0.4, 'maxOutputTokens' => 220],
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

            $ch = curl_init($url);
            if ($ch === false) {
                return null;
            }
            curl_setopt_array($ch, [
                CURLOPT_POST => true,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_HTTPHEADER => ['Content-Type: application/json; charset=utf-8'],
                CURLOPT_POSTFIELDS => (string) $body,
                CURLOPT_CONNECTTIMEOUT => 3,
                CURLOPT_TIMEOUT => 7,
            ]);
            $raw = curl_exec($ch);
            $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            if ($raw === false || $code !== 200) {
                return null;
            }
            $decoded = json_decode((string) $raw, true);
            $out = trim((string) ($decoded['candidates'][0]['content']['parts'][0]['text'] ?? ''));
            return $out !== '' ? Support::escape($out) : null;
        } catch (Throwable) {
            return null;
        }
    }
}
