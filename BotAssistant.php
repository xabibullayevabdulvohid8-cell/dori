<?php

declare(strict_types=1);

namespace DoriBot;

use Throwable;

/**
 * Friendly conversational responder & general OTC health-info guide for @dori_time_bot (UZ / RU / EN).
 * Always credits Abdulvohid as the creator and includes a clear doctor/103 safety disclaimer.
 */
final class BotAssistant
{
    /**
     * Strictly blocks 18+ / NSFW / sexual / pornographic content while keeping legitimate medical terms allowed.
     */
    public static function isAdultContent(string $text): bool
    {
        $lower = mb_strtolower(trim($text), 'UTF-8');
        $lower = str_replace(['‘', '’', 'ʻ', 'ʼ', '`'], "'", $lower);
        if ($lower === '') {
            return false;
        }
        $patterns = [
            '/(?:^|[^\p{L}])(?:18\+|nsfw|porno\w*|porn\w*|sex|seks\w*|erotik\w*|erotic\w*|xxx|hentai|nude\w*|naked|strip\w*|intim\w*|jinsiy\s+aloqa|fohisha\w*|prostitut\w*|escort|eskort|onlyfans|brazzers|xvideos|pornhub|onani\w*|masturb\w*|orgazm\w*|orgasm\w*|boobs|tits|pussy|dick|cock|penis\s+size|vibrator)(?=[^\p{L}]|$)/ui',
            '/(?:^|[^\p{L}])(?:порно\w*|секс\w*|эротик\w*|голая|голые|интим\w*|минет|шлюх\w*|проститут\w*|эскорт\w*|мастурб\w*|оргазм\w*|дроч\w*|хентай|трах\w*|ебат\w*|хуй\w*|пизд\w*|бляд\w*)(?=[^\p{L}]|$)/ui',
            '/(?:^|[^\p{L}])(?:sikish|sikay|siktir|qotoq|amliq|jalab|fohisha|ko\'?t\s*ber)(?=[^\p{L}]|$)/ui',
        ];
        foreach ($patterns as $rx) {
            if (preg_match($rx, $lower) === 1) {
                return true;
            }
        }
        return false;
    }

    public static function adultRefusal(string $lang = 'uz'): string
    {
        return match ($lang) {
            'ru' => "🚫 <b>Темы 18+ здесь ограничены.</b>\n\nЯ могу поболтать на добрые темы, рассказать шутку или интересный факт, подсказать по здоровью или напомнить о лекарствах! 😊",
            'en' => "🚫 <b>18+ topics are restricted here.</b>\n\nI’m happy to chat about friendly topics, share a joke or fun fact, give general health tips, or manage your medicine reminders! 😊",
            default => "🚫 <b>18+ mavzular bu botda cheklangan.</b>\n\nKeling, foydali va qiziqarli mavzularda gaplashamiz! Xohlasangiz <b>latifa</b>, <b>qiziqarli fakt</b>, <b>topishmoq</b> aytib beraman yoki dori va salomatlik bo‘yicha yordam beraman. 😊",
        };
    }

    public static function reply(string $text, string $patientName = '', string $lang = 'uz', string $timezone = 'Asia/Tashkent'): string
    {
        $clean = trim($text);
        $lower = mb_strtolower($clean, 'UTF-8');
        $lower = str_replace(['‘', '’', 'ʻ', 'ʼ', '`'], "'", $lower);
        $name = trim($patientName) !== '' ? Support::escape(trim($patientName)) : ($lang === 'ru' ? 'друг' : ($lang === 'en' ? 'friend' : 'do‘stim'));

        // 0) Strict 18+ content guard
        if (self::isAdultContent($clean)) {
            return self::adultRefusal($lang);
        }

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
                'ru' => "Здравствуйте, <b>{$name}</b>! 👋\n\nЧем могу помочь? Можете написать название лекарства, отправить 🎙 голосовое сообщение или описать самочувствие.",
                'en' => "Hello, <b>{$name}</b>! 👋\n\nHow can I help? Type a medicine, send a 🎙 voice message, or describe how you feel.",
                default => "Assalomu alaykum, <b>{$name}</b>! 👋\n\nQanday yordam bera olaman? Dori qo‘shishingiz, 🎙 ovozli xabar yuborishingiz yoki kasallik/alomatlaringizni yozishingiz mumkin.",
            };
        }

        // 3) Thanks / praise
        if (self::matchesAny($lower, [
            'rahmat', 'raxmat', 'tashakkur', 'barakalla', 'zor', "zo'r", 'ajoyib', "gap yo'q", 'yaxshi bot', 'malades',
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
            'what time', 'what day', "today's date",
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

        // 5) Comprehensive illness / symptom OTC reference guide (28 common conditions + urgent 103 warnings)
        $advice = self::matchSymptomAdvice($clean, $lang);
        if ($advice !== null) {
            return $advice;
        }

        // 6) Generic "what medicine should I take" prompt
        if (self::matchesAny($lower, [
            'qaysi dori', 'nima ichay', 'qanaqa dori', 'davola', 'tashxis', 'maslahat ber', 'kasal',
            'какое лекарство', 'что выпить', 'лечение', 'диагноз', 'болею',
            'what medicine', 'which drug', 'diagnose', 'prescribe', 'sick',
        ])) {
            $llmHealth = self::tryLlmReply($clean, $name, $lang, true);
            if ($llmHealth !== null) {
                return $llmHealth . self::disclaimer($lang);
            }
            return match ($lang) {
                'ru' => "🩺 Напишите, что именно беспокоит — например: <i>«у меня грипп»</i>, <i>«болит голова»</i>, <i>«кашель»</i>, <i>«аллергия»</i>, <i>«болит горло»</i>, <i>«болит живот»</i>, <i>«давление»</i>.\n\nЯ подскажу общие популярные средства и меры ухода." . self::disclaimer($lang),
                'en' => "🩺 Tell me what’s bothering you — e.g. <i>“I have the flu”</i>, <i>“headache”</i>, <i>“cough”</i>, <i>“allergy”</i>, <i>“sore throat”</i>, <i>“stomach ache”</i>.\n\nI’ll share common OTC options and home care tips." . self::disclaimer($lang),
                default => "🩺 Aynan nima bezovta qilayotganini yozing yoki ovoz bilan ayting — masalan:\n<i>«Men gripp bo‘lib qoldim»</i>, <i>«Boshim og‘riyapti»</i>, <i>«Tomog‘im og‘riyapti»</i>, <i>«Yo‘tal»</i>, <i>«Allergiya»</i>, <i>«Oshqozonim og‘riyapti»</i>, <i>«Qon bosimi»</i>.\n\nO‘sha holat bo‘yicha umumiy ma’lumot va ko‘p qo‘llaniladigan dorilarni ko‘rsataman." . self::disclaimer($lang),
            };
        }

        // 7) How to use / capabilities / help
        if (self::matchesAny($lower, [
            'nima qila olasan', 'sen kimsan', 'kimsan', 'qanday ishlaydi', "qanday qo'shaman", 'qanday qosh', 'yordam', "qo'llanma", 'funksiyalar', 'nimalar bor', 'mini ilova', 'sayt',
            'что ты умеешь', 'кто ты', 'как работает', 'как добавить', 'помощь', 'инструкция', 'мини приложение', 'сайт',
            'what can you do', 'who are you', 'how does it work', 'how to add', 'help', 'guide', 'mini app',
        ])) {
            return match ($lang) {
                'ru' => "🤖 <b>Я — Dori Vaqti!</b> Вот чем я помогаю:\n\n"
                    . "• <b>💊 Добавить лекарство</b> — дни (Har kuni/Пн–Пт/Нечёт/Чёт/Выходные), время 24ч (+30 мин), 2×/3× и свой курс (2,3,5,7… или постоянно)\n"
                    . "• <b>🎙 Голосом или текстом</b> — скажите рецепт или <i>«у меня грипп»</i> / <i>«очисти чат»</i>\n"
                    . "• <b>📋 Моё расписание</b> — смотреть, менять дни/время/курс, пополнить остаток (+10)\n"
                    . "• <b>🩺 Справка по симптомам</b> — общие советы при простуде, головной боли, аллергии и др.\n"
                    . "• <b>🔔 Умные напоминания</b> — текстом и AI-голосом по имени",
                'en' => "🤖 <b>I’m Dori Vaqti!</b> Here’s how I help:\n\n"
                    . "• <b>💊 Add medicine</b> — day categories, 24h (:30) picker, 2×/3× presets & custom course\n"
                    . "• <b>🎙 Voice or text</b> — speak a recipe, <i>“I have flu”</i>, or <i>“clear chat”</i>\n"
                    . "• <b>📋 My schedule</b> — view, edit days/times/course, restock (+10)\n"
                    . "• <b>🩺 Symptom guide</b> — common OTC info for flu, headache, allergy, etc.\n"
                    . "• <b>🔔 Smart reminders</b> — text + AI voice calling you by name",
                default => "🤖 <b>Men — Dori Vaqti botman!</b> Sizga shunday yordam beraman:\n\n"
                    . "• <b>💊 Dori qo‘shish</b> — kun kategoriyalari, 24 soatlik (+yarim soat), 2×/3× mahal va istalgan kurs (2,3,5,7… yoki muntazam)\n"
                    . "• <b>🎙 Ovoz yoki yozma</b> — retsept ayting, <i>«Men gripp bo‘lib qoldim»</i> deng yoki <i>«Chatni tozala»</i> deng\n"
                    . "• <b>📋 Jadvalim</b> — ko‘rish, kun/vaqt/kursni tahrirlash va qoldiq (+10)\n"
                    . "• <b>🩺 Kasalliklar bo‘yicha ma’lumot</b> — gripp, bosh og‘rig‘i, yo‘tal, allergiya va boshqa 25+ holatlar\n"
                    . "• <b>🔔 AI ovozli eslatma</b> — vaqti kelganda ismingizni aytib eslatish",
            };
        }

        // 8) Entertaining, warm everyday conversation (keeps users engaged & never bored!)
        if (self::matchesAny($lower, ['latifa', 'hazil', 'anekdot', 'kulgi', 'kulguli', 'анекдот', 'шутк', 'рассмеш', 'joke', 'funny'])) {
            return self::randomJoke($lang);
        }
        if (self::matchesAny($lower, ['qiziqarli fakt', 'fakt', 'bilasizmi', 'foydali fakt', 'факт', 'интересн', 'fact'])) {
            return self::randomFact($lang);
        }
        if (self::matchesAny($lower, ['topishmoq', 'jumboq', 'загадк', 'riddle'])) {
            return self::randomRiddle($lang);
        }
        if (self::matchesAny($lower, ['zerikdim', 'zerikarli', 'zerik', 'nima qilay', 'bir narsa ayt', 'gaplashaylik', 'suhbat', 'скучно', 'поговори', 'развлеки', 'bored', 'talk to me', 'chat with me'])) {
            return match ($lang) {
                'ru' => "Не скучайте, <b>{$name}</b>! 😊\n\n" . self::randomFact('ru') . "\n\nЯ прежде всего бот для напоминаний о лекарствах — если нужно добавить приём или спросить о здоровье, я всегда рядом!",
                'en' => "Take care, <b>{$name}</b>! 😊\n\n" . self::randomFact('en') . "\n\nI’m mainly here to help you stay on top of your medicines and health!",
                default => "Zerikmang, <b>{$name}</b>! 😊\n\n" . self::randomFact('uz') . "\n\nMen asosan <b>dori eslatuvchi botman</b> — dori qo‘shish yoki salomatlik bo‘yicha savolingiz bo‘lsa, bemalol yozing!",
            };
        }
        if (self::matchesAny($lower, ['charchadim', 'xafaman', 'yolgizman', "yolg'izman", 'tushkun', 'kayfiyat yo', 'устал', 'грустно', 'плохое настроение', 'tired', 'sad', 'lonely'])) {
            return match ($lang) {
                'ru' => "Держитесь, <b>{$name}</b>! 💙\n\nСделайте глубокий вдох, выпейте стакан воды и отдохните 10 минут. Вы справляетесь отлично! Если хотите, напишите <b>«шутка»</b> — подниму настроение.",
                'en' => "Hang in there, <b>{$name}</b>! 💙\n\nTake a deep breath, drink a glass of water, and rest for 10 minutes. Want a <b>“joke”</b> to brighten your mood?",
                default => "Bardam bo‘ling, <b>{$name}</b>! 💙\n\nChuqur nafas oling, bir stakan suv iching va ozgina dam oling. Har bir qiyin kun o‘tadi! Kayfiyat ko‘tarish uchun <b>«latifa»</b> deb yozishingiz mumkin. 😊",
            };
        }
        if (self::matchesAny($lower, ['xayrli tong', 'ertadan', 'доброе утро', 'good morning'])) {
            return match ($lang) {
                'ru' => "Доброе утро, <b>{$name}</b>! ☀️ Отличного и здорового дня! Не забудьте стакан воды и утренние лекарства.",
                'en' => "Good morning, <b>{$name}</b>! ☀️ Wishing you a bright, healthy day!",
                default => "Xayrli tong, <b>{$name}</b>! ☀️ Kuningiz barakali va sog‘lom o‘tsin! Ertalabki bir stakan suvni ham unutmang!",
            };
        }
        if (self::matchesAny($lower, ['xayrli tun', 'xayrli kech', 'uxlayman', 'спокойной ночи', 'добрый вечер', 'good night', 'good evening'])) {
            return match ($lang) {
                'ru' => "Спокойной ночи, <b>{$name}</b>! 🌙 Крепкого сна — завтра снова буду рядом.",
                'en' => "Good night, <b>{$name}</b>! 🌙 Sweet dreams — see you tomorrow!",
                default => "Xayrli tun, <b>{$name}</b>! 🌙 Shirin tushlar ko‘ring, yaxshi dam oling — ertaga yana xizmatingizdaman!",
            };
        }
        if (self::matchesAny($lower, ['isming nima', 'yoshin nech', 'qayerdansan', 'nima qilyapsan', 'nima yangilik', 'uylanganmisan', 'robotmisan', 'как тебя зовут', 'чем занимаешься', 'сколько тебе лет', 'what is your name', 'how old are you', 'what are you doing'])) {
            return match ($lang) {
                'ru' => "Меня зовут <b>Dori Vaqti</b>! 🤖\nЖиву в облаке, работаю 24/7, не сплю и слежу, чтобы все вовремя пили лекарства. А как у вас дела, <b>{$name}</b>?",
                'en' => "I’m <b>Dori Vaqti</b>! 🤖\nI live in the cloud, work 24/7 without coffee, and keep your health on schedule. How’s your day going, <b>{$name}</b>?",
                default => "Mening ismim <b>Dori Vaqti</b>! 🤖\nBulutli serverda yashayman, uxlamayman, charchamayman va 24/7 salomatligingiz haqida qayg‘uraman! O‘zingizda nima gaplar, <b>{$name}</b>? 😊",
            };
        }
        if (self::matchesAny($lower, ['choy', 'ovqat', 'osh', 'qorin och', 'kofe', 'кофе', 'чай', 'еда', 'обед', 'coffee', 'tea', 'hungry', 'food'])) {
            return match ($lang) {
                'ru' => "Приятного аппетита, <b>{$name}</b>! 🍵 Главное — не забывайте запивать лекарства чистой водой, а не чаем или кофе.",
                'en' => "Enjoy your meal, <b>{$name}</b>! 🍵 Tip: take medicines with plain water rather than tea or coffee.",
                default => "Yoqimli ishtaha, <b>{$name}</b>! 🍵 Kichik maslahat: dorilarni choy yoki kofe emas, oddiy iliq suv bilan ichish eng foydalisi!",
            };
        }

        // 9) Optional LLM reply if GEMINI_API_KEY is configured in .env
        $llmReply = self::tryLlmReply($clean, $name, $lang, false);
        if ($llmReply !== null) {
            return $llmReply;
        }

        // 10) Warm, concise, on-topic fallback (centered on medicine reminders & health)
        return match ($lang) {
            'ru' => "Я понял вас, <b>{$name}</b>! 😊\n\n"
                . "Я прежде всего бот <b>Dori Vaqti</b> — помогаю со здоровьем и приёмом лекарств.\n"
                . "• Напишите название лекарства (например: <i>«Аспирин 09:00»</i>)\n"
                . "• Или опишите симптом (<i>«у меня грипп»</i>, <i>«болит голова»</i>)\n"
                . "• Отправьте 🎙 голосовое или нажмите <b>💊 Добавить лекарство</b>",
            'en' => "Got it, <b>{$name}</b>! 😊\n\n"
                . "I’m mainly <b>Dori Vaqti</b> — focused on your medicines and health.\n"
                . "• Send a medicine (e.g. <i>“Aspirin 09:00”</i>)\n"
                . "• Or describe a symptom (<i>“I have the flu”</i>, <i>“headache”</i>)\n"
                . "• Or tap <b>💊 Add medicine</b>",
            default => "Tushundim, <b>{$name}</b>! 😊\n\n"
                . "Men asosan <b>Dori Vaqti — dori eslatuvchi botman</b>.\n"
                . "• Dori qo‘shish uchun nomini yozing yoki 🎙 ovoz bilan ayting\n"
                . "• Sog‘lig‘ingiz bezovta qilsa yozing (<i>«men gripp bo‘ldim»</i>, <i>«boshim og‘riyapti»</i>)\n"
                . "• Yoki <b>💊 Dori qo‘shish</b> / <b>📋 Jadvalim</b> tugmasini bosing!",
        };
    }

    private static function randomJoke(string $lang): string
    {
        $uz = [
            "😄 — Shifokor, men hammaga ishonmay qo‘ydim.\n— Rostdanmi?\n— Sizga ham ishonmayapman!",
            "😄 — Men parhezga o‘tdim: soat 18:00 dan keyin ovqat yemayman!\n— Zo‘r! Soat necha?\n— 17:59… tezroq oshni uzating!",
            "😄 — Qon bosimim yaxshimi, doktor?\n— Juda yaxshi! Agar kosmonavt bo‘lmaganingizda edi, hozir dori yozardim.",
            "😄 Bemor: «Doktor, kechasi uxlay olmayapman!»\nShifokor: «Uchta qadimgi son sanang.»\nBemor: «1000 ga yetdim — qo‘ylar endi menga qarz bermoqchi!»",
            "😄 — Nega ko‘p suv ichyapsan?\n— Bot aytdi: «Sog‘lom bo‘lasan». Mana endi choynak bilan do‘stlashdim!",
            "😄 — Menga dori yozing, eslab qolishim yomon!\n— Qanaqa dori?\n— Siz hozir nima degandingiz?",
        ];
        $ru = [
            "😄 — Доктор, я всё забываю!\n— И давно это у вас?\n— Что давно?",
            "😄 — Я на диете: после 18:00 не ем!\n— А сколько сейчас?\n— 17:59, подайте плов побыстрее!",
            "😄 — Доктор, меня все игнорируют.\n— Следующий!",
            "😄 Врач: «Пейте больше воды!»\nПациент: «Теперь у меня кулер — лучший друг.»",
        ];
        $en = [
            "😄 Doctor: “You need more water.”\nPatient: “Great, now I’m a houseplant with Wi-Fi.”",
            "😄 Patient: “Doctor, I keep forgetting things!”\nDoctor: “How long has this been happening?”\nPatient: “How long has what been happening?”",
            "😄 Why did the pill go to school? To become a little smarter capsule!",
        ];
        $pool = match ($lang) { 'ru' => $ru, 'en' => $en, default => $uz };
        return $pool[random_int(0, count($pool) - 1)];
    }

    private static function randomFact(string $lang): string
    {
        $uz = [
            "🧠 <b>Fakt:</b> Inson miyasining taxminan 75% qismi suvdan iborat — shuning uchun suv ichish xotira va kayfiyatni tez ko‘taradi!",
            "❤️ <b>Fakt:</b> Yuragingiz bir kunda o‘rtacha 100 000 marta uradi — hech qanday tanaffussiz!",
            "😴 <b>Fakt:</b> 7–8 soatlik sifatli uyqu immunitetni 3 barobarga kuchaytirishga yordam beradi.",
            "🚶 <b>Fakt:</b> Kuniga atigi 20 daqiqa piyoda yurish stress gormonlarini sezilarli pasaytiradi.",
            "😊 <b>Fakt:</b> Chin dildan kulish 15–20 daqiqa yengil mashq qilgandek yurakka foyda beradi!",
            "💊 <b>Fakt:</b> Dorilarni doim oddiy suv bilan ichgan ma’qul — choy, kofe yoki sharbat ularning ta’sirini o‘zgartirishi mumkin.",
        ];
        $ru = [
            "🧠 <b>Факт:</b> Мозг на ~75% состоит из воды — стакан воды помогает концентрации.",
            "❤️ <b>Факт:</b> Сердце делает около 100 000 ударов в день без выходных!",
            "😴 <b>Факт:</b> Сон 7–8 часов заметно укрепляет иммунитет.",
            "💊 <b>Факт:</b> Запивайте лекарства простой водой, а не чаем или кофе.",
        ];
        $en = [
            "🧠 <b>Fact:</b> Your brain is about 75% water — hydration boosts focus!",
            "❤️ <b>Fact:</b> Your heart beats around 100,000 times every single day.",
            "😴 <b>Fact:</b> Getting 7–8 hours of sleep strongly supports your immune system.",
            "💊 <b>Fact:</b> Always take pills with plain water rather than tea or coffee.",
        ];
        $pool = match ($lang) { 'ru' => $ru, 'en' => $en, default => $uz };
        return $pool[random_int(0, count($pool) - 1)];
    }

    private static function randomRiddle(string $lang): string
    {
        $uz = [
            "🤔 <b>Topishmoq:</b> Ko‘zi yo‘q, lekin ko‘rsatadi; oyog‘i yo‘q, lekin yuradi. U nima?\nJavob: <tg-spoiler>Soat</tg-spoiler>",
            "🤔 <b>Topishmoq:</b> Qancha ko‘p olsang, shuncha katta bo‘ladi. U nima?\nJavob: <tg-spoiler>Chuqur</tg-spoiler>",
            "🤔 <b>Topishmoq:</b> Ertalab 4 oyoqda, kunduzi 2 oyoqda, kechqurun 3 oyoqda yuradigan kim?\nJavob: <tg-spoiler>Inson</tg-spoiler>",
            "🤔 <b>Topishmoq:</b> Og‘zi yo‘q, lekin hamma savolga javob beradi. U nima?\nJavob: <tg-spoiler>Kitob</tg-spoiler>",
        ];
        $ru = [
            "🤔 <b>Загадка:</b> Без рук, без ног, а всё время идёт. Что это?\nОтвет: <tg-spoiler>Часы</tg-spoiler>",
            "🤔 <b>Загадка:</b> Чем больше из неё берёшь, тем больше она становится.\nОтвет: <tg-spoiler>Яма</tg-spoiler>",
        ];
        $en = [
            "🤔 <b>Riddle:</b> What has hands, but can’t clap?\nAnswer: <tg-spoiler>A clock</tg-spoiler>",
            "🤔 <b>Riddle:</b> The more you take, the more you leave behind. What is it?\nAnswer: <tg-spoiler>Footsteps</tg-spoiler>",
        ];
        $pool = match ($lang) { 'ru' => $ru, 'en' => $en, default => $uz };
        return $pool[random_int(0, count($pool) - 1)];
    }

    /**
     * Detects 28+ common illnesses & symptoms (UZ/RU/EN + typos like "girep", "shomolladim", "yotal")
     * and returns safe general OTC options + care tips + doctor/103 disclaimer.
     * Checked BEFORE recipe parsing so "men girep bolib qoldim" is never saved as a medicine name.
     */
    public static function matchSymptomAdvice(string $text, string $lang = 'uz'): ?string
    {
        $lower = mb_strtolower(trim($text), 'UTF-8');
        $lower = str_replace(['‘', '’', 'ʻ', 'ʼ', '`'], "'", $lower);
        if ($lower === '') {
            return null;
        }

        // Skip ONLY if the user is clearly entering a scheduled medication (e.g. "Paratsetamol 09:00 har kuni 7 kun")
        $looksLikeRecipe = preg_match('/\b\d{1,2}[:.]\d{2}\b|\b(?:dush|sesh|chorsh|paysh|juma|shanba|yaksh|har\s+kuni|toq\s+kun|juft\s+kun|dam\s+olish|ertalab\s+\d|kechqurun\s+\d|soat\s+\d|tabletka|dona|понед|вторн|сред|четв|пятн|субб|воскр|каждый\s+день|daily)\b/ui', $lower) === 1;
        if ($looksLikeRecipe && !preg_match('/(?:qarshi|to\'?plam|toplam|qaysi\s+dori|nima\s+ich|tavsiya|против|какие\s+лекарств)/ui', $lower)) {
            return null;
        }

        // Broad check: normalize doubled consonants / swapped vowels for Uzbek typos (e.g. "giribman" -> matches "girib")
        $fuzzy = preg_replace('/(.)\1+/u', '$1', $lower) ?? $lower;
        $fuzzy = str_replace(['p', 'e'], ['b', 'i'], $fuzzy);

        $catalog = self::symptomCatalog();
        foreach ($catalog as $entry) {
            $matched = self::matchesAny($lower, $entry['keywords']);
            if (!$matched) {
                $normKws = array_map(static function (string $kw): string {
                    $k = preg_replace('/(.)\1+/u', '$1', mb_strtolower($kw, 'UTF-8')) ?? $kw;
                    return str_replace(['p', 'e'], ['b', 'i'], $k);
                }, $entry['keywords']);
                // Only match multi-letter (4+) stems fuzzily to avoid false positives
                $normKws = array_values(array_filter($normKws, static fn (string $k): bool => mb_strlen($k, 'UTF-8') >= 4));
                if ($normKws !== []) {
                    $matched = self::matchesAny($fuzzy, $normKws);
                }
            }
            if (!$matched) {
                continue;
            }
            $loc = $entry[$lang] ?? $entry['uz'];
            $urgent = !empty($entry['urgent']);
            $lines = [
                $loc['title'],
                '',
            ];
            if ($urgent) {
                $lines[] = $loc['urgent_note'];
            } else {
                $medHeader = match ($lang) {
                    'ru' => '💊 <b>Часто применяемые безрецептурные средства:</b>',
                    'en' => '💊 <b>Commonly used OTC options:</b>',
                    default => '💊 <b>Ko‘p qo‘llaniladigan umumiy dorilar:</b>',
                };
                $careHeader = match ($lang) {
                    'ru' => '🏠 <b>Полезные меры дома:</b>',
                    'en' => '🏠 <b>Helpful home care:</b>',
                    default => '🏠 <b>Uyda foydali maslahatlar:</b>',
                };
                $lines[] = $medHeader;
                foreach ($loc['meds'] as $m) {
                    $lines[] = '• ' . $m;
                }
                $lines[] = '';
                $lines[] = $careHeader;
                foreach ($loc['care'] as $c) {
                    $lines[] = '• ' . $c;
                }
            }
            $lines[] = self::disclaimer($lang);
            $lines[] = match ($lang) {
                'ru' => '💡 <i>Когда врач выпишет рецепт — просто напишите или скажите название лекарства, я напомню вовремя!</i>',
                'en' => '💡 <i>Once your doctor prescribes a medicine, send it here and I’ll remind you on time!</i>',
                default => '💡 <i>Shifokor yozib bergan dorini nomini yozing yoki ovoz bilan ayting — o‘z vaqtida eslatib turaman!</i>',
            };
            return implode("\n", $lines);
        }

        return null;
    }

    private static function disclaimer(string $lang): string
    {
        return match ($lang) {
            'ru' => "\n\n⚠️ <i>Это общая информация, а не назначение врача. Дозу и противопоказания уточняйте у врача или фармацевта. В тяжёлых случаях звоните <b>103</b>!</i>",
            'en' => "\n\n⚠️ <i>General info only, not a prescription. Confirm dosage and safety with a doctor or pharmacist. Call <b>103</b> for emergencies!</i>",
            default => "\n\n⚠️ <i>Bu umumiy ma’lumot, shifokor retsepti emas. Doza va qarshi ko‘rsatmalarni shifokor yoki dorixonachi bilan tasdiqlang. Og‘ir holatda <b>103</b> ga qo‘ng‘iroq qiling!</i>",
        };
    }

    /**
     * 28 common illness & symptom categories covering everyday pharmacy questions (UZ/RU/EN).
     *
     * @return array<int, array<string, mixed>>
     */
    private static function symptomCatalog(): array
    {
        return [
            // URGENT / HIGH-RISK FIRST (never suggest self-medication!)
            [
                'urgent' => true,
                'keywords' => [
                    'yuragim', 'yurak og', 'kokrak og', "ko'krak og", 'yurak sanch', 'yurak tez ur', 'aritmiya', 'infarkt', 'insult',
                    'болит сердце', 'боль в груди', 'инфаркт', 'инсульт', 'сердцебиение',
                    'chest pain', 'heart attack', 'stroke', 'heart pain',
                ],
                'uz' => [
                    'title' => '🚑 <b>Yurak / ko‘krak sohasida og‘riq — SHOSHILINCH!</b>',
                    'urgent_note' => "Bu jiddiy alomat bo‘lishi mumkin — o‘zicha dori ichmang!\n\n• Darhol <b>103</b> tez yordamga qo‘ng‘iroq qiling.\n• Tinch o‘tiring yoki yarim yotgan holatga keling, qisuvchi kiyimlarni bo‘shating.\n• Xonaga toza havo kiriting va yolg‘iz qolmang.",
                ],
                'ru' => [
                    'title' => '🚑 <b>Боль в сердце / груди — СРОЧНО!</b>',
                    'urgent_note' => "Не занимайтесь самолечением!\n\n• Немедленно звоните <b>103</b>.\n• Сядьте или полулягте, расстегните тесную одежду, откройте окно.",
                ],
                'en' => [
                    'title' => '🚑 <b>Heart / Chest Pain — URGENT!</b>',
                    'urgent_note' => "Do not self-medicate!\n\n• Call <b>103</b> immediately.\n• Sit or lie semi-upright, loosen tight clothing, and get fresh air.",
                ],
            ],
            [
                'urgent' => true,
                'keywords' => [
                    'nafas ololma', 'nafas qis', "bo'g'ilib", 'bogilib', 'astma', 'xirillab',
                    'задыхаюсь', 'не хватает воздуха', 'одышка', 'астма', 'удушье',
                    'can\'t breathe', 'shortness of breath', 'asthma', 'choking',
                ],
                'uz' => [
                    'title' => '🚑 <b>Nafas qisilishi / astma xuruji</b>',
                    'urgent_note' => "• Og‘ir nafas qisilishi bo‘lsa, darhol <b>103</b> ga qo‘ng‘iroq qiling.\n• Shifokor buyurgan ingalyatoringiz bo‘lsa, o‘sha ko‘rsatma bo‘yicha foydalaning.\n• O‘tirgan holatda oldinga sal engashib, xonani shamollating.",
                ],
                'ru' => [
                    'title' => '🚑 <b>Одышка / приступ астмы</b>',
                    'urgent_note' => "• При сильной одышке немедленно звоните <b>103</b>.\n• Используйте назначенный врачом ингалятор. Сядьте ровно и обеспечьте свежий воздух.",
                ],
                'en' => [
                    'title' => '🚑 <b>Shortness of breath / Asthma</b>',
                    'urgent_note' => "• Call <b>103</b> immediately if breathing is difficult.\n• Use only your doctor-prescribed inhaler and sit upright with fresh air.",
                ],
            ],
            [
                'urgent' => true,
                'keywords' => [
                    'homilador', 'emizikli', 'chaqaloq isit', 'bolam isit', 'yosh bola',
                    'беременн', 'грудное вскармливание', 'температура у ребенка', 'грудничок',
                    'pregnant', 'pregnancy', 'breastfeeding', 'baby fever',
                ],
                'uz' => [
                    'title' => '🤰👶 <b>Homiladorlik / emizikli ona / kichik bola</b>',
                    'urgent_note' => "Bu holatlarda ko‘p dorilar mumkin emas — o‘zicha dori tanlamang!\n\n• Darhol shifokor (pediatr yoki ginekolog) bilan bog‘laning.\n• Chaqaloqda 38°C+ isitma yoki behollik bo‘lsa, <b>103</b> ga qo‘ng‘iroq qiling.",
                ],
                'ru' => [
                    'title' => '🤰👶 <b>Беременность / кормление / маленький ребёнок</b>',
                    'urgent_note' => "Не выбирайте лекарства самостоятельно — многие препараты противопоказаны!\n\n• Обратитесь к врачу (педиатру/гинекологу), при высокой температуре у младенца звоните <b>103</b>.",
                ],
                'en' => [
                    'title' => '🤰👶 <b>Pregnancy / Breastfeeding / Baby</b>',
                    'urgent_note' => "Do not self-medicate — many medicines are unsafe.\n\n• Consult your doctor/pediatrician immediately (call <b>103</b> for high fever in infants).",
                ],
            ],

            // 1) Gripp / Shamollash / ORVI (covers all Uzbek/Russian/English typos like girib, girip, grib, girep, gireb, giribman!)
            [
                'keywords' => [
                    'gripp', 'girep', 'gireb', 'girip', 'girib', 'grib', 'grip', 'grepp', 'gerip', 'gerep', 'gribb', 'grpp',
                    'orvi', 'shamol', 'shomol', 'sovuq otdi', "sovuq o'tdi", 'tumov', 'maza yo', 'mazam yo', 'ogrib qol', "og'rib qol",
                    'грипп', 'орви', 'простуд', 'насморк', 'гриип', 'грип', 'заболел',
                    'flu', 'cold', 'influenza', 'runny nose', 'sick',
                ],
                'uz' => [
                    'title' => '🤧 <b>Gripp / Shamollash (ORVI)</b>',
                    'meds' => [
                        '<b>Paratsetamol</b> yoki <b>Ibuprofen</b> — isitma va tana og‘rig‘ida',
                        '<b>Teraflu / Koldreks / Ferveks</b> — kompleks simptomlarni yengillashtirish (birga Paratsetamol ichmang!)',
                        '<b>Akva Maris / tuzli eritma</b> — burunni yuvish uchun',
                        '<b>Ksilen / Otrivin / Nazivin</b> — burun bitsa (3–5 kundan ortiq emas!)',
                        '<b>Vitamin C / Sink</b> — tiklanishni qo‘llab-quvvatlash',
                    ],
                    'care' => [
                        'Ko‘proq iliq suyuqlik (choy, limon, asal, sho‘rva) iching',
                        'Yaxshi dam oling va xonani tez-tez shamollating',
                        'Isitma 39°C+ bo‘lsa yoki 3 kundan ortiq tushmasa — shifokorga boring',
                    ],
                ],
                'ru' => [
                    'title' => '🤧 <b>Грипп / Простуда (ОРВИ)</b>',
                    'meds' => [
                        '<b>Парацетамол</b> или <b>Ибупрофен</b> — от температуры и ломоты',
                        '<b>Терафлю / Колдрекс / Фервекс</b> — комплексные (не сочетать с парацетамолом!)',
                        '<b>Аква Марис / физраствор</b> — промывание носа',
                        '<b>Отривин / Називин</b> — при заложенности (не более 3–5 дней!)',
                        '<b>Витамин C / Цинк</b> — поддержка восстановления',
                    ],
                    'care' => [
                        'Пейте больше тёплой жидкости и отдыхайте',
                        'Проветривайте комнату; если температура держится >3 дней — к врачу',
                    ],
                ],
                'en' => [
                    'title' => '🤧 <b>Flu / Common Cold</b>',
                    'meds' => [
                        '<b>Paracetamol</b> or <b>Ibuprofen</b> — for fever & body aches',
                        '<b>Theraflu / Coldrex</b> — symptom relief (avoid doubling paracetamol!)',
                        '<b>Saline nasal spray</b> — gentle nasal rinse',
                        '<b>Vitamin C / Zinc</b> — recovery support',
                    ],
                    'care' => ['Rest, drink warm fluids, and ventilate the room', 'See a doctor if fever lasts over 3 days'],
                ],
            ],

            // 2) Fever / Isitma
            [
                'keywords' => ['isitma', 'istima', 'harorat', 'harorati', 'temp', 'tempratura', 'qizib ket', 'issiq chiq', 'температура', 'жар', 'лихорадка', 'fever', 'high temp'],
                'uz' => [
                    'title' => '🌡 <b>Isitma (yuqori harorat)</b>',
                    'meds' => [
                        '<b>Paratsetamol</b> (500 mg kattalar uchun — odatda 38.5°C dan yuqorida)',
                        '<b>Ibuprofen</b> (oshqozon kasalligi bo‘lmasa)',
                        '<b>Nimesil</b> (faqat kattalar va shifokor ruxsati bilan)',
                    ],
                    'care' => ['Suv va iliq choy ko‘p iching', 'O‘ranib yotmang, yengil kiyim kiying', '39.5°C+ yoki tutqanoq/xushdan ketish — darhol <b>103</b>!'],
                ],
                'ru' => [
                    'title' => '🌡 <b>Температура / Жар</b>',
                    'meds' => ['<b>Парацетамол</b> (обычно при 38.5°C+)', '<b>Ибупрофен</b> (если нет проблем с желудком)'],
                    'care' => ['Обильное тёплое питьё, лёгкая одежда', 'При 39.5°C+ или ухудшении — звоните <b>103</b>'],
                ],
                'en' => [
                    'title' => '🌡 <b>Fever</b>',
                    'meds' => ['<b>Paracetamol</b> (commonly above 38.5°C)', '<b>Ibuprofen</b> (if stomach tolerates it)'],
                    'care' => ['Hydrate well and rest in light clothing', 'Seek urgent care (<b>103</b>) if 39.5°C+ or worsening'],
                ],
            ],

            // 3) Sore throat / Angina
            [
                'keywords' => ['tomog', 'tomoq', 'angina', 'yutolma', 'yutganda og', 'горло', 'ангина', 'больно глотать', 'sore throat', 'tonsillitis'],
                'uz' => [
                    'title' => '🗣 <b>Tomoq og‘rig‘i / Angina</b>',
                    'meds' => [
                        '<b>Strepsils / Septolete / Lizobakt</b> — shimiladigan tabletkalar',
                        '<b>Geksoral / Tantum Verde / Ingalipt</b> — tomoq spreyi',
                        '<b>Furatsilin</b> — iliq suvda chayish uchun',
                        '<b>Ibuprofen</b> yoki <b>Paratsetamol</b> — kuchli og‘riq/isitma bo‘lsa',
                    ],
                    'care' => ['Kuniga 3–4 marta iliq tuz-soda yoki romashka bilan chaying', 'Achchiq, juda issiq yoki sovuq ovqatdan saqlaning', 'Yiringli angina bo‘lsa, antibiotikni faqat shifokor buyuradi!'],
                ],
                'ru' => [
                    'title' => '🗣 <b>Боль в горле / Ангина</b>',
                    'meds' => ['<b>Стрепсилс / Септолете / Лизобакт</b> — рассасывание', '<b>Тантум Верде / Гексорал</b> — спрей', '<b>Фурацилин</b> — полоскание'],
                    'care' => ['Тёплые полоскания 3–4 раза в день', 'При гнойной ангине антибиотик назначает только врач!'],
                ],
                'en' => [
                    'title' => '🗣 <b>Sore Throat</b>',
                    'meds' => ['<b>Throat lozenges (Strepsils)</b>', '<b>Antiseptic throat spray</b>', '<b>Paracetamol / Ibuprofen</b> for pain'],
                    'care' => ['Warm salt-water gargles 3–4× daily', 'See a doctor for white spots or persistent fever'],
                ],
            ],

            // 4) Cough / Yo‘tal
            [
                'keywords' => ['yotal', "yo'tal", 'yutal', 'balgam', "balg'am", 'quruq yotal', 'кашель', 'мокрота', 'сухой кашель', 'cough'],
                'uz' => [
                    'title' => '😮‍💨 <b>Yo‘tal</b>',
                    'meds' => [
                        '<b>Balg‘amli (nam) yo‘talda:</b> <b>Ambroksol / Lazolvan / Bromgeksin / ACC (Atsetilsistein)</b>',
                        '<b>Quruq yo‘talda:</b> <b>Sinekod / Libeksin / Herbion</b> (yo‘talni yumshatadi — balg‘am bo‘lsa ichmang!)',
                        '<b>O‘simlik siroplari:</b> <b>Doktor Mom / Prospan / Pertussin</b>',
                    ],
                    'care' => ['Iliq suyuqlik ko‘p iching va xona havosini namlang', 'Yo‘tal 1 haftadan uzoq davom etsa yoki qon aralashsa — shifokorga boring'],
                ],
                'ru' => [
                    'title' => '😮‍💨 <b>Кашель</b>',
                    'meds' => ['<b>Влажный кашель:</b> Амброксол / Лазолван / АЦЦ', '<b>Сухой кашель:</b> Синекод / Либексин / Гербион', '<b>Травяные сиропы:</b> Доктор Мом / Проспан'],
                    'care' => ['Тёплое питьё и увлажнение воздуха', 'Если кашель длится >7 дней — к врачу'],
                ],
                'en' => [
                    'title' => '😮‍💨 <b>Cough</b>',
                    'meds' => ['<b>Wet cough:</b> Ambroxol / Acetylcysteine (mucolytics)', '<b>Dry cough:</b> soothing syrup / honey'],
                    'care' => ['Stay hydrated and humidify room air', 'See a doctor if lasting >7 days'],
                ],
            ],

            // 5) Headache / Migraine
            [
                'keywords' => ['boshim', 'bosh og', 'boshogri', 'migren', 'miya og', 'болит голова', 'головная боль', 'мигрень', 'headache', 'migraine'],
                'uz' => [
                    'title' => '🤕 <b>Bosh og‘rig‘i / Migren</b>',
                    'meds' => [
                        '<b>Paratsetamol</b> yoki <b>Ibuprofen / Nurofen</b>',
                        '<b>Tsitramon</b> (agar qon bosimingiz past yoki normal bo‘lsa)',
                        '<b>Spazmalgon</b> — spazm/siqilish og‘rig‘ida',
                        '<b>Sumatriptan</b> — faqat shifokor tasdiqlagan migrenda',
                    ],
                    'care' => ['Bir stakan suv iching, qorong‘i va tinch xonada dam oling', 'Qon bosimingizni o‘lchab ko‘ring', 'To‘satdan juda kuchli og‘riq, ko‘rish xiralashishi yoki nutq buzilishi — darhol <b>103</b>!'],
                ],
                'ru' => [
                    'title' => '🤕 <b>Головная боль / Мигрень</b>',
                    'meds' => ['<b>Парацетамол</b> или <b>Ибупрофен / Нурофен</b>', '<b>Цитрамон</b> (при нормальном/низком давлении)', '<b>Спазмалгон</b>'],
                    'care' => ['Выпейте воды, отдохните в тишине и измерьте давление', 'Внезапная сильнейшая боль — <b>103</b>!'],
                ],
                'en' => [
                    'title' => '🤕 <b>Headache / Migraine</b>',
                    'meds' => ['<b>Paracetamol</b> or <b>Ibuprofen</b>'],
                    'care' => ['Drink water, rest in a quiet dark room, check blood pressure', 'Sudden severe headache — call <b>103</b>'],
                ],
            ],

            // 6) Allergy
            [
                'keywords' => ['allergiya', 'alergiya', 'qichish', 'toshma', 'eshakemi', 'chayon', 'ari chaq', 'аллергия', 'сыпь', 'зуд', 'крапивница', 'allergy', 'rash', 'itch'],
                'uz' => [
                    'title' => '🌿 <b>Allergiya / Teri qichishishi</b>',
                    'meds' => [
                        '<b>Setirizin (Zirtek) / Loratadin / Feksofenadin / Erius</b> — uyqu chaqirmaydigan antigistamin',
                        '<b>Suprastin / Diazolin</b> — kuchli qichishishda (uyqu keltirishi mumkin!)',
                        '<b>Fenistil gel</b> — hasharot chaqishi / yengil teri qichishishida',
                    ],
                    'care' => ['Allergen manbasidan (chang, ovqat, hayvon) uzoqlashing', 'Yuz, lab, til yoki tomoq shishib ketsa / nafas qisilsa — DARHOL <b>103</b>!'],
                ],
                'ru' => [
                    'title' => '🌿 <b>Аллергия / Зуд / Сыпь</b>',
                    'meds' => ['<b>Цетиризин (Зиртек) / Лоратадин / Эриус</b>', '<b>Супрастин / Диазолин</b> (вызывает сонливость)', '<b>Фенистил гель</b> — местно'],
                    'care' => ['Уберите контакт с аллергеном', 'Отёк лица/горла или одышка — СРОЧНО <b>103</b>!'],
                ],
                'en' => [
                    'title' => '🌿 <b>Allergy / Rash / Itching</b>',
                    'meds' => ['<b>Cetirizine / Loratadine / Fexofenadine</b>', '<b>Hydrocortisone / soothing gel</b> (minor skin itch)'],
                    'care' => ['Avoid the trigger', 'Swelling of face/throat or breathing trouble — call <b>103</b>!'],
                ],
            ],

            // 7) Stomach ache / Gastritis / Heartburn
            [
                'keywords' => ['oshqozon', 'gastrit', 'jigildon', "jig'ildon", 'kislota', 'qorin og', 'qornim', 'meda og', 'желудок', 'гастрит', 'изжога', 'болит живот', 'stomach', 'heartburn', 'gastritis'],
                'uz' => [
                    'title' => '🔥 <b>Oshqozon og‘rig‘i / Gastrit / Jig‘ildon qaynashi</b>',
                    'meds' => [
                        '<b>Almagel / Maaloks / Rennie / Gaviscon</b> — jig‘ildon va achishishda',
                        '<b>Omeprazol / Nolpaza / Emanera</b> — kislotani kamaytirish uchun',
                        '<b>No-Shpa (Drotaverin)</b> — spazm/siqilish og‘rig‘ida',
                        '<b>Mezim / Kreon / Festal</b> — og‘irlik va hazm qiynalganda',
                    ],
                    'care' => ['Yog‘li, achchiq, gazli va qahvadan vaqtincha voz keching', 'Qora/qonli axlat, kuchli chidab bo‘lmas og‘riq — darhol <b>103</b>!'],
                ],
                'ru' => [
                    'title' => '🔥 <b>Боль в желудке / Изжога / Гастрит</b>',
                    'meds' => ['<b>Альмагель / Маалокс / Ренни / Гевискон</b>', '<b>Омепразол / Нольпаза</b>', '<b>Но-Шпа</b> (спазмы)', '<b>Мезим / Креон</b> (тяжесть)'],
                    'care' => ['Исключите жирное, острое и газировку', 'Резкая боль или кровь — <b>103</b>!'],
                ],
                'en' => [
                    'title' => '🔥 <b>Stomach Ache / Heartburn</b>',
                    'meds' => ['<b>Antacids (Maalox / Gaviscon / Rennie)</b>', '<b>Omeprazole</b>', '<b>Digestive enzymes</b>'],
                    'care' => ['Avoid spicy/fatty food & caffeine', 'Severe pain or bleeding — call <b>103</b>'],
                ],
            ],

            // 8) Diarrhea / Food poisoning
            [
                'keywords' => ['diareya', 'ich ket', 'ichim ket', 'zaharlan', 'ovqatdan zahar', 'понос', 'диарея', 'отравление', 'diarrhea', 'food poisoning'],
                'uz' => [
                    'title' => '💧 <b>Ich ketish (Diareya) / Yengil zaharlanish</b>',
                    'meds' => [
                        '<b>Regidron / ORS</b> — ENG MUHIM (suvsizlanishni to‘xtatadi!)',
                        '<b>Smekta / Faollashtirilgan ko‘mir / Enterosgel / Polisorb</b> — toksinlarni yutadi',
                        '<b>Lineks / Enterol / Bifiform</b> — ichak florasini tiklash',
                        '<b>Loperamid</b> — faqat isitma va qon bo‘lmasa',
                    ],
                    'care' => ['Oz-ozdan, tez-tez suyuqlik iching', 'Sut, meva, yog‘li taomlardan saqlaning', 'Qon aralashsa, yuqori isitma yoki suvsizlanish — shifokor/<b>103</b>!'],
                ],
                'ru' => [
                    'title' => '💧 <b>Диарея / Лёгкое отравление</b>',
                    'meds' => ['<b>Регидрон</b> — главное (против обезвоживания!)', '<b>Смекта / Энтеросгель / Полисорб / Уголь</b>', '<b>Энтерол / Линекс</b>'],
                    'care' => ['Пейте раствор часто и маленькими глотками', 'Кровь или высокая температура — <b>103</b>!'],
                ],
                'en' => [
                    'title' => '💧 <b>Diarrhea / Mild Food Poisoning</b>',
                    'meds' => ['<b>Oral Rehydration Salts (ORS / Regidron)</b> — most important', '<b>Smecta / Activated charcoal</b>', '<b>Probiotics</b>'],
                    'care' => ['Sip fluids frequently', 'Seek care for blood, high fever, or dehydration'],
                ],
            ],

            // 9) Constipation / Ich qotishi
            [
                'keywords' => ['ich qot', 'ichim qot', 'qabziyat', 'запор', 'constipation'],
                'uz' => [
                    'title' => '🌿 <b>Ich qotishi (Qabziyat)</b>',
                    'meds' => ['<b>Dyufalak (Laktuloza)</b> — yumshoq va xavfsiz', '<b>Glitserin shamchalari</b> — tez yengillashtirish', '<b>Guttalaks / Mikrolaks</b> — vaqtinchalik yordam'],
                    'care' => ['Kuniga 1.5–2 litr suv, ko‘proq sabzavot va olma/olxo‘ri', 'Ko‘proq piyoda yuring'],
                ],
                'ru' => [
                    'title' => '🌿 <b>Запор</b>',
                    'meds' => ['<b>Дюфалак (Лактулоза)</b>', '<b>Глицериновые свечи</b>', '<b>Микролакс</b>'],
                    'care' => ['Больше воды (1.5–2 л/день), клетчатки и движения'],
                ],
                'en' => [
                    'title' => '🌿 <b>Constipation</b>',
                    'meds' => ['<b>Lactulose (Duphalac)</b>', '<b>Glycerin suppositories</b>'],
                    'care' => ['Drink plenty of water, eat fiber, walk daily'],
                ],
            ],

            // 10) Nausea / Vomiting
            [
                'keywords' => ['kongil ayni', "ko'ngil ayni", 'qusyap', 'qusdim', 'qusiq', 'qusish', 'qayt qil', 'тошнота', 'рвота', 'тошнит', 'nausea', 'vomit'],
                'uz' => [
                    'title' => '🤢 <b>Ko‘ngil aynishi / Qusish</b>',
                    'meds' => ['<b>Regidron</b> — suyuqlikni tiklash', '<b>Motilium (Domperidon)</b> yoki <b>Tserukal</b> (shifokor maslahati bilan)', '<b>Enterosgel / Smekta</b> — zaharlanish gumoni bo‘lsa'],
                    'care' => ['Oz-ozdan sovuq suv/choy ho‘plang', 'To‘xtovsiz qusish yoki qon aralashsa — darhol <b>103</b>!'],
                ],
                'ru' => [
                    'title' => '🤢 <b>Тошнота / Рвота</b>',
                    'meds' => ['<b>Регидрон</b>', '<b>Энтеросгель / Смекта</b>', '<b>Мотилиум</b> (по совету врача)'],
                    'care' => ['Пейте маленькими глотками; при неукротимой рвоте — <b>103</b>!'],
                ],
                'en' => [
                    'title' => '🤢 <b>Nausea / Vomiting</b>',
                    'meds' => ['<b>ORS / Regidron</b> for hydration', '<b>Smecta</b> if mild upset stomach'],
                    'care' => ['Sip fluids slowly; seek care if persistent or bloody'],
                ],
            ],

            // 11) Toothache
            [
                'keywords' => ['tishim', 'tish og', 'milk og', 'болит зуб', 'зубная боль', 'toothache', 'tooth pain'],
                'uz' => [
                    'title' => '🦷 <b>Tish og‘rig‘i</b>',
                    'meds' => ['<b>Ibuprofen / Nurofen</b> — og‘riq va yallig‘lanishga', '<b>Ketanov / Ketorol</b> — kuchli og‘riqda (faqat vaqtinchalik!)', '<b>Nimesil</b> — qisqa muddatga'],
                    'care' => ['Iliq tuz-soda eritmasi bilan chaying', 'Og‘riq qoldiruvchi faqat vaqtincha — albatta stomatologga boring!'],
                ],
                'ru' => [
                    'title' => '🦷 <b>Зубная боль</b>',
                    'meds' => ['<b>Ибупрофен / Нурофен</b>', '<b>Кеторол / Нимесил</b> (временно!)'],
                    'care' => ['Полоскание тёплой солёной водой и визит к стоматологу'],
                ],
                'en' => [
                    'title' => '🦷 <b>Toothache</b>',
                    'meds' => ['<b>Ibuprofen</b> or <b>Paracetamol</b> (temporary relief)'],
                    'care' => ['Warm salt-water rinse and see a dentist promptly'],
                ],
            ],

            // 12) Back / Joint / Muscle pain
            [
                'keywords' => ['belim', 'bel og', 'bogim', "bo'g'im", 'tizza og', 'mushak og', 'boyin og', "bo'yin og", 'болит спина', 'поясница', 'сустав', 'мышц', 'back pain', 'joint pain', 'muscle pain'],
                'uz' => [
                    'title' => '🦴 <b>Bel / Bo‘g‘im / Mushak og‘rig‘i</b>',
                    'meds' => [
                        '<b>Surtma / gellar:</b> <b>Diklofenak gel / Voltaren / Fastum gel / Dolgit / Nise gel</b>',
                        '<b>Og‘riq qoldiruvchi:</b> <b>Ibuprofen / Movalis / Diklofenak / Nimesil</b> (ovqatdan keyin!)',
                    ],
                    'care' => ['Og‘ir ko‘tarmang, issiq saqlang', 'Oyoq uvishib qolsa yoki siydik tutilsa — darhol shifokorga murojaat qiling!'],
                ],
                'ru' => [
                    'title' => '🦴 <b>Боль в спине / суставах / мышцах</b>',
                    'meds' => ['<b>Гели:</b> Вольтарен / Диклофенак / Фастум / Найз гель', '<b>Внутрь:</b> Ибупрофен / Нимесил (после еды)'],
                    'care' => ['Избегайте нагрузок; при онемении ног — срочно к врачу'],
                ],
                'en' => [
                    'title' => '🦴 <b>Back / Joint / Muscle Pain</b>',
                    'meds' => ['<b>Topical gels:</b> Diclofenac / Voltaren / Ibuprofen gel', '<b>Oral:</b> Ibuprofen (with food)'],
                    'care' => ['Rest, gentle heat/ice; see a doctor for numbness or weakness'],
                ],
            ],

            // 13) Blood pressure (high / low)
            [
                'keywords' => ['qon bosim', 'bosimim osh', 'davleniya', 'davlenya', 'gipertoniya', 'bosimim tush', 'давление', 'гипертония', 'pressure', 'hypertension'],
                'uz' => [
                    'title' => '❤️‍🩹 <b>Qon bosimi (oshishi / tushishi)</b>',
                    'meds' => [
                        'Qon bosimi dorilari (<b>Kapoten, Kaptopril, Amlodipin, Enap, Lozap, Bisoprolol</b> va b.) <b>faqat shifokor tayinloviga ko‘ra</b> ichiladi — o‘zicha almashtirmang!',
                        'Agar sizga shifokor favqulodda holat uchun dori yozgan bo‘lsa, faqat o‘shani iching.',
                    ],
                    'care' => ['Tinch o‘tirib 5–10 daqiqadan keyin qayta o‘lchang', 'Bosim <b>180/110+</b> bo‘lsa yoki bosh aylanish/ko‘krak og‘rig‘i/nutq buzilishi bo‘lsa — DARHOL <b>103</b>!'],
                ],
                'ru' => [
                    'title' => '❤️‍🩹 <b>Артериальное давление</b>',
                    'meds' => ['Препараты от давления принимаются <b>только по назначению врача</b> — не меняйте дозу самостоятельно!'],
                    'care' => ['Отдохните 5–10 мин и перемерьте. При <b>180/110+</b> или боли в груди — СРОЧНО <b>103</b>!'],
                ],
                'en' => [
                    'title' => '❤️‍🩹 <b>Blood Pressure</b>',
                    'meds' => ['Take blood pressure medicines <b>only as prescribed by your doctor</b>.'],
                    'care' => ['Rest 5–10 min and re-check. If <b>180/110+</b> or with chest pain/dizziness — call <b>103</b>!'],
                ],
            ],

            // 14) Insomnia / Stress / Anxiety
            [
                'keywords' => ['uyqusiz', 'uxlolma', 'asabiy', 'stress', 'xavotir', 'tinchlan', 'бессонница', 'стресс', 'нервы', 'тревога', 'insomnia', 'stress', 'anxiety'],
                'uz' => [
                    'title' => '😴 <b>Uyqusizlik / Stress / Asabiylashish</b>',
                    'meds' => [
                        '<b>Valeriana / Pustirnik / Persen / Novopassit / Afobazol</b> — yengil tinchlantiruvchi',
                        '<b>Melatonin</b> — uyqu rejimini tiklash uchun',
                        '<b>Magniy B6</b> — asab va charchoqni qo‘llab-quvvatlash',
                    ],
                    'care' => ['Yotishdan 1 soat oldin telefonni qo‘ying va qahva ichmang', 'Bir xil vaqtda uxlashga yoting', 'Doimiy stress yoki tushkunlik bo‘lsa — shifokor/psixologga murojaat qiling'],
                ],
                'ru' => [
                    'title' => '😴 <b>Бессонница / Стресс</b>',
                    'meds' => ['<b>Валериана / Пустырник / Персен / Ново-Пассит</b>', '<b>Мелатонин</b> (режим сна)', '<b>Магний B6</b>'],
                    'care' => ['Меньше экранов и кофеина перед сном, прохладная комната'],
                ],
                'en' => [
                    'title' => '😴 <b>Insomnia / Stress</b>',
                    'meds' => ['<b>Melatonin</b> (sleep cycle)', '<b>Valerian / Magnesium B6</b>'],
                    'care' => ['Limit screens and caffeine before bed, keep a steady schedule'],
                ],
            ],

            // 15) Eye irritation / Dry eyes / Conjunctivitis
            [
                'keywords' => ['kozim qiz', "ko'zim qiz", 'kozim og', "ko'zim og", 'konyunktivit', 'koz yoshlan', 'глаза красн', 'болят глаза', 'конъюнктивит', 'red eye', 'eye pain', 'pink eye'],
                'uz' => [
                    'title' => '👁 <b>Ko‘z qizarishi / Qurishi / Qichishishi</b>',
                    'meds' => [
                        '<b>Quruq ko‘zda:</b> <b>Sisteyn / Vizomitin / Sun’iy ko‘z yoshi</b>',
                        '<b>Yengil allergiyada:</b> <b>Lekrolin / Opatanol</b> (shifokor/dorixonachi bilan)',
                        '<b>Yiringli konyunktivitda:</b> antibakterial tomchi (<b>Tobreks / Levomitsetin</b>) — faqat shifokor ko‘rigidan keyin!',
                    ],
                    'care' => ['Ko‘zingizni qo‘l bilan ishqalamang', 'Ko‘rish xiralashsa yoki kuchli og‘riq bo‘lsa — darhol oftalmologga boring!'],
                ],
                'ru' => [
                    'title' => '👁 <b>Покраснение / сухость глаз</b>',
                    'meds' => ['<b>Искусственная слеза / Систейн</b>', 'При гнойных выделениях — только после осмотра офтальмолога!'],
                    'care' => ['Не трите глаза руками; при снижении зрения — срочно к врачу'],
                ],
                'en' => [
                    'title' => '👁 <b>Eye Irritation / Dry Eyes</b>',
                    'meds' => ['<b>Lubricating eye drops (artificial tears)</b>'],
                    'care' => ['Do not rub eyes; see a doctor for discharge, severe pain, or vision changes'],
                ],
            ],

            // 16) Ear pain / Otitis
            [
                'keywords' => ['qulogim og', "qulog'im og", 'quloq og', 'otit', 'болит ухо', 'отит', 'ear pain', 'earache'],
                'uz' => [
                    'title' => '👂 <b>Quloq og‘rig‘i</b>',
                    'meds' => ['<b>Otipaks</b> — og‘riq qoldiruvchi tomchi (faqat parda butun bo‘lsa!)', '<b>Ibuprofen / Paratsetamol</b> — og‘riq/isitma uchun'],
                    'care' => ['Quloqdan suyuqlik/yiring oqayotgan bo‘lsa — TOMCHI TOMIZMANG, darhol LOR shifokorga boring!'],
                ],
                'ru' => [
                    'title' => '👂 <b>Боль в ухе</b>',
                    'meds' => ['<b>Отипакс</b> (только если нет выделений!)', '<b>Ибупрофен / Парацетамол</b>'],
                    'care' => ['При выделениях из уха капли НЕ капать — сразу к ЛОР-врачу!'],
                ],
                'en' => [
                    'title' => '👂 <b>Ear Pain</b>',
                    'meds' => ['<b>Ibuprofen / Paracetamol</b> for pain'],
                    'care' => ['Do not put drops if fluid drains from the ear; see a doctor'],
                ],
            ],

            // 17) Minor cuts / burns / wounds
            [
                'keywords' => ['kuyib qol', 'kuydir', 'kesib ol', 'yara', 'tirnal', 'ожог', 'порез', 'рана', 'burn', 'cut', 'wound'],
                'uz' => [
                    'title' => '🩹 <b>Yengil kuyish / Kesilish / Yara</b>',
                    'meds' => [
                        '<b>Tozalash uchun:</b> <b>Xlorgeksidin / Perekis vodoroda (3%)</b>',
                        '<b>Yengil kuyishda:</b> <b>Pantenol sprey / Bepanten</b> (yog‘, tish pastasi SURMANG!)',
                        '<b>Bitishini tezlatish:</b> <b>Levomekol</b> (iflos/yiringli yaralarda)',
                    ],
                    'care' => ['Yengil kuyishni 10–15 daqiqa salqin (muz emas!) suv ostida tuting', 'Katta kuyish, chuqur yara yoki to‘xtamaydigan qon ketish — DARHOL <b>103</b>!'],
                ],
                'ru' => [
                    'title' => '🩹 <b>Лёгкий ожог / Порез / Рана</b>',
                    'meds' => ['<b>Хлоргексидин</b> (обработка)', '<b>Пантенол / Бепантен</b> (ожог — без масла!)', '<b>Левомеколь</b>'],
                    'care' => ['При лёгком ожоге — прохладная вода 10–15 мин. Глубокая рана/сильный ожог — <b>103</b>!'],
                ],
                'en' => [
                    'title' => '🩹 <b>Minor Burn / Cut / Wound</b>',
                    'meds' => ['<b>Antiseptic wash (Chlorhexidine)</b>', '<b>Panthenol</b> for minor burns (no oil/butter!)'],
                    'care' => ['Cool minor burns under running water 10–15 min; call <b>103</b> for severe burns or heavy bleeding'],
                ],
            ],

            // 18) UTI / Cystitis / Kidney
            [
                'keywords' => ['sistit', 'siydik', 'buyrak', 'peshob', 'achishib', 'цистит', 'почки', 'мочеиспускание', 'cystitis', 'uti', 'kidney'],
                'uz' => [
                    'title' => '💧 <b>Siydik yo‘li yallig‘lanishi (Sistit) / Buyrak og‘rig‘i</b>',
                    'meds' => ['<b>Kanefron / Urolesan / Fitolizin</b> — o‘simlik asosidagi yordamchi vositalar', '<b>No-Shpa</b> — yengil spazmda'],
                    'care' => ['Ko‘proq iliq suv iching va sovuqdan saqlaning', 'Sistit va buyrak yallig‘lanishida antibiotikni <b>faqat shifokor</b> tahlildan keyin buyuradi! Isitma/bel og‘rig‘i bo‘lsa tezda shifokorga boring.'],
                ],
                'ru' => [
                    'title' => '💧 <b>Цистит / Боль в почках</b>',
                    'meds' => ['<b>Канефрон / Уролесан / Фитолизин</b>', 'Антибиотики назначает только врач!'],
                    'care' => ['Тёплое питьё и обращение к врачу (особенно при температуре или боли в пояснице)'],
                ],
                'en' => [
                    'title' => '💧 <b>UTI / Kidney Discomfort</b>',
                    'meds' => ['<b>Herbal support (Canephron)</b> — antibiotics require a doctor!'],
                    'care' => ['Drink plenty of water; see a doctor promptly, especially with fever or back pain'],
                ],
            ],

            // 19) Fatigue / Anemia / Vitamins
            [
                'keywords' => ['holsiz', 'charchoq', 'anemiya', 'kamqon', 'gemoglobin', 'vitamin yetish', 'avitaminoz', 'bosh aylan', 'слабость', 'усталость', 'анемия', 'гемоглобин', 'авитаминоз', 'fatigue', 'anemia', 'weakness'],
                'uz' => [
                    'title' => '⚡ <b>Holsizlik / Charchoq / Vitamin yetishmasligi</b>',
                    'meds' => [
                        '<b>Temir (Sorbifer, Ferrum Lek, Tardiferon)</b> — faqat qon tahlilida (gemoglobin/ferritin) yetishmovchilik chiqsa!',
                        '<b>Vitamin D3 / Magniy B6 / B12</b> — shifokor tavsiyasi bo‘yicha',
                    ],
                    'care' => ['Avval umumiy qon tahlili, ferritin va Vitamin D topshiring', 'Yaxshi uyqu, oqsilga boy ovqat va suv ichishga e’tibor bering'],
                ],
                'ru' => [
                    'title' => '⚡ <b>Слабость / Усталость / Анемия</b>',
                    'meds' => ['<b>Железо</b> — только после анализа крови!', '<b>Витамин D3 / Магний B6 / B12</b>'],
                    'care' => ['Сдайте общий анализ крови, ферритин и витамин D'],
                ],
                'en' => [
                    'title' => '⚡ <b>Fatigue / Low Energy / Anemia</b>',
                    'meds' => ['<b>Iron</b> — only after a blood test!', '<b>Vitamin D3 / Magnesium / B12</b>'],
                    'care' => ['Get a CBC, ferritin, and Vitamin D test first'],
                ],
            ],

            // 20) Diabetes note
            [
                'keywords' => ['qand kasal', 'diabet', 'saxar', 'qandim osh', 'диабет', 'сахар', 'diabetes', 'blood sugar'],
                'uz' => [
                    'title' => '🩸 <b>Qandli diabet / Qand miqdori</b>',
                    'meds' => ['Qand tushiruvchi dorilar (<b>Metformin, Insulin</b> va b.) <b>qat’iy shifokor nazorati</b> ostida ichiladi!'],
                    'care' => ['Qand juda tushib ketsa (titroq, ter, hushdan ketish) — tezda shirin suv/konfet bering va <b>103</b> chaqiring', 'Qand juda oshsa (300+/kusish/chanqash) — darhol shifokor/<b>103</b>!'],
                ],
                'ru' => [
                    'title' => '🩸 <b>Сахарный диабет</b>',
                    'meds' => ['Сахароснижающие препараты и инсулин — строго по схеме врача!'],
                    'care' => ['При резком падении/подъёме сахара и плохом самочувствии — <b>103</b>!'],
                ],
                'en' => [
                    'title' => '🩸 <b>Diabetes / Blood Sugar</b>',
                    'meds' => ['Follow your doctor’s prescribed insulin/medication plan strictly.'],
                    'care' => ['Severe low/high sugar or confusion — call <b>103</b> immediately!'],
                ],
            ],

            // 21) Sinusitis / Nasal congestion
            [
                'keywords' => ['burun bit', 'burnim bit', 'gaymorit', 'sinusit', 'заложен нос', 'гайморит', 'синусит', 'stuffy nose', 'sinusitis'],
                'uz' => [
                    'title' => '👃 <b>Burun bitishi / Gaymorit gumoni</b>',
                    'meds' => ['<b>Akva Maris / tuzli eritma</b> — yuvish uchun', '<b>Otrivin / Nazivin / Ksilen</b> — faqat 3–5 kun!', '<b>Sinupret</b> — shilliqni suyultirish'],
                    'care' => ['Peshona/yanoqda og‘riq, isitma va yiringli oqindi 5+ kun davom etsa — LOR shifokorga boring!'],
                ],
                'ru' => [
                    'title' => '👃 <b>Заложенность носа / Гайморит</b>',
                    'meds' => ['<b>Аква Марис / физраствор</b>', '<b>Отривин / Називин</b> (макс. 3–5 дней!)', '<b>Синупрет</b>'],
                    'care' => ['Боль в пазухах и температура >5 дней — к ЛОР-врачу!'],
                ],
                'en' => [
                    'title' => '👃 <b>Nasal Congestion / Sinusitis</b>',
                    'meds' => ['<b>Saline nasal spray</b>', '<b>Decongestant spray</b> (max 3–5 days!)'],
                    'care' => ['See a doctor if facial pain/fever lasts >5 days'],
                ],
            ],

            // 22) Herpes / Cold sores
            [
                'keywords' => ['gerpes', 'labga tosh', 'uchuqa', 'uchuq', 'герпес', 'простуда на губе', 'herpes', 'cold sore'],
                'uz' => [
                    'title' => '💋 <b>Uchuq (Gerpes)</b>',
                    'meds' => ['<b>Atsiklovir krem / Zoviraks / Fenistil Pentsivir</b> — birinchi qichishishdayoq surting!'],
                    'care' => ['Pufakchalarni yormang, alohida sochiq/idish ishlating'],
                ],
                'ru' => [
                    'title' => '💋 <b>Герпес на губе</b>',
                    'meds' => ['<b>Ацикловир крем / Зовиракс</b> (нанести как можно раньше)'],
                    'care' => ['Не сдирайте пузырьки, используйте отдельное полотенце'],
                ],
                'en' => [
                    'title' => '💋 <b>Cold Sore (Herpes)</b>',
                    'meds' => ['<b>Acyclovir cream (Zovirax)</b> applied early'],
                    'care' => ['Avoid touching/popping and sharing utensils'],
                ],
            ],

            // 23) Gas / Bloating
            [
                'keywords' => ['qorin dam', 'dam bo', 'gaz yig', 'meteori', 'вздутие', 'газы', 'bloating', 'gas'],
                'uz' => [
                    'title' => '💨 <b>Qorin dam bo‘lishi</b>',
                    'meds' => ['<b>Espumizan (Simetikon)</b>', '<b>Mezim / Pankreatin</b>', '<b>Ukrop suvi / Moychechak (romashka) choyi</b>'],
                    'care' => ['Gazli ichimlik va shoshilib ovqatlanishdan saqlaning'],
                ],
                'ru' => [
                    'title' => '💨 <b>Вздутие / Газы</b>',
                    'meds' => ['<b>Эспумизан (Симетикон)</b>', '<b>Мезим / Панкреатин</b>'],
                    'care' => ['Избегайте газировки и ешьте не спеша'],
                ],
                'en' => [
                    'title' => '💨 <b>Bloating / Gas</b>',
                    'meds' => ['<b>Simethicone (Espumisan)</b>'],
                    'care' => ['Avoid fizzy drinks and eat slowly'],
                ],
            ],
        ];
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

    private static function tryLlmReply(string $text, string $name, string $lang, bool $healthMode): ?string
    {
        $geminiKey = trim(Env::get('GEMINI_API_KEY', ''));
        if ($geminiKey === '') {
            return null;
        }
        try {
            $model = Env::get('GEMINI_MODEL', 'gemini-2.5-flash');
            $url = 'https://generativelanguage.googleapis.com/v1beta/models/' . rawurlencode($model) . ':generateContent?key=' . rawurlencode($geminiKey);
            $sys = $healthMode
                ? "You are Dori Vaqti, created by Abdulvohid. Strictly refuse any 18+/NSFW/sexual/adult topics politely. Answer in {$lang} briefly (max 6 short bullet lines): list commonly used OTC options and safe home care for the user's symptom. Do NOT prescribe prescription-only drugs or exact pediatric doses. Mention 103 for red flags."
                : "You are Dori Vaqti, a warm, polite medicine-reminder Telegram bot created by Abdulvohid. Strictly refuse any 18+/NSFW/sexual/adult topics. Stay focused mainly on medicine reminders and health care (do not drift into unrelated topics). If asked who created you, say: 'Abdulvohid meni yaratgan!' (in the user's language). Respond concisely (max 4 short lines), in {$lang}.";
            $body = json_encode([
                'systemInstruction' => ['parts' => [['text' => $sys]]],
                'contents' => [['parts' => [['text' => "User ({$name}): {$text}"]]]],
                'generationConfig' => ['temperature' => 0.35, 'maxOutputTokens' => 280],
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
