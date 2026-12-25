# Dori Vaqti — 24/7 Serverga joylashtirish qo‘llanmasi

Kompyuter o‘chiq bo‘lganda ham **`@dori_time_bot`** va Admin Panel **24/7** ishlashi uchun loyihani doim yonib turadigan serverga (VPS yoki Cloud) joylashtirish kerak.

## 1-variant: Eng oson — Railway / Render / Fly.io (Docker bilan)
1. Loyihani **GitHub** (Private repo) ga yuklang (`.env` va `storage/*.sqlite` fayllari `.gitignore` tufayli yuklanmaydi — xavfsiz).
2. **Railway.app** (yoki **Render.com**) ga kirib, o‘sha repo’ni tanlang — u avtomatik [Dockerfile](../Dockerfile) ni ishlatadi.
3. **Environment Variables** bo‘limiga `.env` dagi kalitlarni qo‘shing (`TELEGRAM_BOT_TOKEN`, `TELEGRAM_WEBHOOK_SECRET`, `APP_TIMEZONE=Asia/Tashkent`, `DB_DRIVER=sqlite`, ixtiyoriy `UZBEKVOICE_API_KEY`, `GEMINI_API_KEY`, `ADMIN_API_TOKEN`).
4. **Volume** ulang: `/app/storage` (foydalanuvchilar va dorilar bazasi restartdan keyin yo‘qolmasligi uchun).
5. **Deploy** — shundan keyin kompyuteringizni o‘chirib qo‘ysangiz ham bot **24/7** ishlaydi!

## 2-variant: Eng ishonchli va arzon — Ubuntu VPS (Hetzner / Contabo / Eskiz / Billur)
1. Serverga SSH bilan kiring va loyihani `/var/www/dori` ga joylang.
2. Zarur paketlarni o‘rnating:
   ```bash
   sudo apt update && sudo apt install -y php-cli php-curl php-mbstring php-sqlite3 php-mysql python3 python3-venv ffmpeg
   python3 -m venv /opt/venv
   /opt/venv/bin/pip install edge-tts SpeechRecognition imageio-ffmpeg
   ```
3. `.env` faylini to‘ldiring (`PYTHON_BIN=/opt/venv/bin/python`).
4. `bot.php` ni doimiy xizmat (`systemd`) sifatida yoqing:
   ```bash
   sudo cp /var/www/dori/deploy/doribot.service /etc/systemd/system/
   sudo systemctl daemon-reload
   sudo systemctl enable --now doribot
   sudo systemctl status doribot
   ```
5. Yoki Docker bilan bitta buyruq:
   ```bash
   docker compose up -d --build
   ```

## Eslatma
- **O‘zbekcha bot tokeni:** omma oldida ulashishdan oldin `@BotFather` da tokenni yangilab (`/revoke`), yangi tokenni faqat server `.env` ga kiriting.
- **Bir vaqtda bitta joyda ishlatish:** bot serverda ishga tushgach, kompyuteringizdagi `bot.php` ni to‘xtatib qo‘ying (aks holda `409 Conflict` bo‘ladi).
