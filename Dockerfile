FROM php:8.2-cli

# Install PHP extensions deps + Python 3 + ffmpeg for free Neural TTS & Voice STT
RUN apt-get update && apt-get install -y --no-install-recommends \
    python3 \
    python3-venv \
    python3-pip \
    ffmpeg \
    libcurl4-openssl-dev \
    libsqlite3-dev \
    libonig-dev \
    && docker-php-ext-install curl mbstring pdo pdo_sqlite pdo_mysql \
    && rm -rf /var/lib/apt/lists/*

# Create isolated Python venv for edge-tts + SpeechRecognition + imageio-ffmpeg
RUN python3 -m venv /opt/venv \
    && /opt/venv/bin/pip install --no-cache-dir edge-tts SpeechRecognition imageio-ffmpeg

ENV PYTHON_BIN=/opt/venv/bin/python
ENV APP_TIMEZONE=Asia/Tashkent
ENV DB_DRIVER=sqlite
ENV SQLITE_PATH=storage/dori.sqlite

WORKDIR /app
COPY . /app

# Auto-organize files if repository was uploaded flat via GitHub web UI
RUN mkdir -p /app/src /app/database /app/deploy /app/admin-web/src/styles /app/storage/tts /app/storage/tmp \
    && for f in AiRecipeParser.php ApiController.php BotAssistant.php BotHandler.php Database.php Env.php MedicineDictionary.php ReminderScheduler.php SpeechToTextService.php Support.php TelegramAuth.php TelegramClient.php VoiceCallService.php bootstrap.php stt_helper.py tts_helper.py; do \
         if [ -f "/app/$f" ] && [ ! -f "/app/src/$f" ]; then mv "/app/$f" "/app/src/$f"; fi; \
       done \
    && if [ -f "/app/schema.sql" ] && [ ! -f "/app/database/schema.sql" ]; then mv "/app/schema.sql" "/app/database/schema.sql"; fi \
    && if [ -f "/app/theme.css" ] && [ ! -f "/app/admin-web/src/styles/theme.css" ]; then mv "/app/theme.css" "/app/admin-web/src/styles/theme.css"; fi \
    && for f in DEPLOY.md doribot.service; do \
         if [ -f "/app/$f" ] && [ ! -f "/app/deploy/$f" ]; then mv "/app/$f" "/app/deploy/$f"; fi; \
       done \
    && chmod -R 775 /app/storage

EXPOSE 8080

# Starts resilient auto-restarting Telegram bot loop + web/API server bound to Render $PORT
CMD ["/bin/sh", "-c", "(while true; do php /app/bot.php; echo '[DoriBot] restarted in 3s'; sleep 3; done) & exec php -S 0.0.0.0:${PORT:-8080} /app/router.php"]
