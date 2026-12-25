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

RUN mkdir -p /app/storage/tts /app/storage/tmp && chmod -R 775 /app/storage

EXPOSE 8080

# Starts both web/API server (if PORT is set) and Telegram bot polling daemon
CMD ["/bin/sh", "-c", "php -S 0.0.0.0:${PORT:-8080} router.php & exec php bot.php"]
