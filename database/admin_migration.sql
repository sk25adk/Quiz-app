-- QuizVerse Admin & Settings Migration
-- Run this in phpMyAdmin if your database was created before adding admin features.

ALTER TABLE users
    ADD COLUMN IF NOT EXISTS role ENUM('user', 'admin') NOT NULL DEFAULT 'user' AFTER password_hash;

ALTER TABLE users
    ADD COLUMN IF NOT EXISTS is_suspended TINYINT(1) NOT NULL DEFAULT 0 AFTER role;

ALTER TABLE categories
    ADD COLUMN IF NOT EXISTS is_active TINYINT(1) NOT NULL DEFAULT 1 AFTER sort_order;

CREATE TABLE IF NOT EXISTS app_settings (
    setting_key VARCHAR(60) PRIMARY KEY,
    setting_value TEXT NOT NULL,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO app_settings (setting_key, setting_value) VALUES
('default_question_count', '10'),
('default_time_limit_seconds', '300'),
('registration_open', '1'),
('leaderboard_visible', '1'),
('announcement_enabled', '0'),
('announcement_text', ''),
('announcement_type', 'info');

-- Promote an existing account to admin (replace with your actual email or username):
-- UPDATE users SET role = 'admin' WHERE email = 'you@example.com';
-- UPDATE users SET role = 'admin' WHERE username = 'your_username';
