# Dori Vaqti — Telegram Bot, Web Admin Panel & Flutter Mobil Ilova

Bemorlarga belgilangan kun va vaqtlarda ismini aytib dori eslatuvchi to‘liq tizim: **Telegram bot (`@dori_time_bot`)**, **umumiy REST API**, **React.js Admin Panel**, **Flutter Mobil Ilova** va **tayyor jonli Web Dashboard**.

## Tuzilma

- `bot.php` / `src/BotHandler.php` / `src/ReminderScheduler.php` — Telegram bot (`@dori_time_bot`), o‘zbek/rus tillarida ovozli xabar (STT) va AI retsept tushunish (`SpeechToTextService`, `AiRecipeParser`).
- `api.php` / `src/ApiController.php` — Web Admin va Flutter mobil ilova uchun umumiy JSON REST API.
- `index.php` / `start_web.bat` — hoziroq brauzerda ishlaydigan jonli Admin Panel va **Mobil ko‘rinish** (`http://127.0.0.1:8080/`).
- `admin-web/` — alohida **React.js (Vite)** Admin Panel loyihasi.
- `mobile-app/` — alohida **Flutter** mobil ilova loyihasi (ustma-ust emerald kartalar, yumaloq tezkor tugmalar, chiziqli progress indikator, haftalik ustunli grafik va suzuvchi pill menyu).
- `database/schema.sql` — MySQL 8 / MariaDB 10.11 sxemasi (standartda `SQLite` `storage/dori.sqlite` avtomatik ishlaydi).

## Ishga tushirish

1. **Botni yoqish:** `start_bot.bat` ni ishga tushiring.
2. **Web Admin Panel va API ni yoqish:** `start_web.bat` ni ishga tushiring va brauzerda `http://127.0.0.1:8080/` ni oching.
3. **React.js (`admin-web/`)** (Node.js o‘rnatilgach):
   ```powershell
   cd admin-web
   npm install
   npm run dev
   ```
4. **Flutter (`mobile-app/`)** (Flutter SDK o‘rnatilgach):
   ```powershell
   cd mobile-app
   flutter pub get
   flutter run
   ```
   *(Android emulyatorda `http://10.0.2.2:8080/api.php`, haqiqiy telefonda esa kompyuterning lokal IP manzilidan foydalaning.)*

## Sozlamalar (`.env`)

- `TELEGRAM_BOT_TOKEN` — BotFather tokeni
- `APP_TIMEZONE` — standart `Asia/Tashkent`
- `UZBEKVOICE_API_KEY`, `GEMINI_API_KEY`, `OPENAI_API_KEY` — ovozli xabar (STT) va AI retsept tahlili uchun
