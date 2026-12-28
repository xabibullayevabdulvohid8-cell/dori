-- MySQL 8 / MariaDB 10.11 schema for Dori Vaqti Telegram Bot (@dori_time_bot)

CREATE TABLE IF NOT EXISTS users (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    telegram_chat_id BIGINT NOT NULL UNIQUE,
    telegram_username VARCHAR(100) NULL,
    patient_name VARCHAR(120) NULL,
    first_name VARCHAR(80) NULL,
    last_name VARCHAR(80) NULL,
    phone VARCHAR(32) NULL,
    call_enabled TINYINT(1) NOT NULL DEFAULT 1,
    auth_token CHAR(64) NULL UNIQUE,
    voice_gender VARCHAR(12) NOT NULL DEFAULT 'auto',
    lang VARCHAR(8) NOT NULL DEFAULT 'uz',
    timezone VARCHAR(64) NOT NULL DEFAULT 'Asia/Tashkent',
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    last_seen_at DATETIME NULL,
    caregiver_chat_id BIGINT NULL,
    quiet_start VARCHAR(5) NULL,
    quiet_end VARCHAR(5) NULL,
    created_at DATETIME NOT NULL,
    updated_at DATETIME NOT NULL,
    INDEX idx_users_active (is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS bot_states (
    telegram_chat_id BIGINT PRIMARY KEY,
    step VARCHAR(64) NOT NULL,
    payload_json TEXT NOT NULL,
    updated_at DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS medications (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED NOT NULL,
    title VARCHAR(200) NOT NULL,
    dose_text VARCHAR(255) NULL,
    weekdays_csv VARCHAR(32) NOT NULL COMMENT 'Comma-separated ISO weekday numbers 1..7 (1=Mon..7=Sun)',
    stock_count INT UNSIGNED NULL,
    course_days INT UNSIGNED NULL,
    end_date DATE NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL,
    updated_at DATETIME NOT NULL,
    INDEX idx_medications_user_active (user_id, is_active),
    CONSTRAINT fk_medications_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS medication_times (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    medication_id BIGINT UNSIGNED NOT NULL,
    time_local CHAR(5) NOT NULL COMMENT 'HH:MM in user timezone',
    INDEX idx_med_times_med (medication_id),
    INDEX idx_med_times_time (time_local),
    CONSTRAINT fk_med_times_med FOREIGN KEY (medication_id) REFERENCES medications (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS reminder_logs (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED NOT NULL,
    scheduled_date CHAR(10) NOT NULL COMMENT 'YYYY-MM-DD in user timezone',
    scheduled_time CHAR(5) NOT NULL COMMENT 'HH:MM in user timezone',
    scheduled_at_utc DATETIME NOT NULL,
    medications_snapshot TEXT NOT NULL COMMENT 'JSON list of medication titles and doses',
    status VARCHAR(24) NOT NULL DEFAULT 'sent' COMMENT 'sent, snoozed, taken, skipped, missed',
    attempt_no TINYINT UNSIGNED NOT NULL DEFAULT 1,
    snooze_count TINYINT UNSIGNED NOT NULL DEFAULT 0,
    next_retry_at_utc DATETIME NULL,
    telegram_message_id BIGINT NULL,
    confirmed_at_utc DATETIME NULL,
    created_at_utc DATETIME NOT NULL,
    updated_at_utc DATETIME NOT NULL,
    UNIQUE KEY uniq_user_slot (user_id, scheduled_date, scheduled_time),
    INDEX idx_reminder_retry (status, next_retry_at_utc),
    INDEX idx_reminder_date_status (scheduled_date, status),
    INDEX idx_reminder_user_date (user_id, scheduled_date, status),
    CONSTRAINT fk_reminder_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS call_logs (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED NOT NULL,
    reminder_log_id BIGINT UNSIGNED NULL,
    phone VARCHAR(32) NULL,
    script_text TEXT NOT NULL,
    provider VARCHAR(32) NOT NULL DEFAULT 'preview',
    provider_call_sid VARCHAR(120) NULL,
    status VARCHAR(24) NOT NULL DEFAULT 'completed',
    attempt_no TINYINT UNSIGNED NOT NULL DEFAULT 1,
    next_retry_at_utc DATETIME NULL,
    audio_url VARCHAR(255) NULL,
    error_text VARCHAR(255) NULL,
    duration_sec INT UNSIGNED NOT NULL DEFAULT 0,
    created_at_utc DATETIME NOT NULL,
    updated_at_utc DATETIME NULL,
    INDEX idx_call_logs_user (user_id),
    INDEX idx_call_logs_status_retry (status, next_retry_at_utc),
    CONSTRAINT fk_call_logs_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS bot_meta (
    meta_key VARCHAR(64) PRIMARY KEY,
    meta_value VARCHAR(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
