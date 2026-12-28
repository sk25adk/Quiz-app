-- ============================================================
-- QuizVerse — Full Idempotent Migration (safe to re-run)
--
-- Applies/repairs every table and column used by the app.
-- Compatible with MariaDB 10.3+ / MySQL 8 (uses IF NOT EXISTS guards).
-- Import via phpMyAdmin or run:  mysql -u USER -p DB < full_migration.sql
--
-- Order:
--   1. users columns (admin, gamification, profile)
--   2. categories / questions / quiz_attempt_answers columns
--   3. app settings
--   4. new tables (badges, bookmarks, reports, challenges, mode scores)
--   5. seed data (idempotent)
-- ============================================================

-- ------------------------------------------------------------
-- 1. users table: ensure all columns exist
-- ------------------------------------------------------------
ALTER TABLE users
    ADD COLUMN IF NOT EXISTS role ENUM('user','admin') NOT NULL DEFAULT 'user' AFTER password_hash;

ALTER TABLE users
    ADD COLUMN IF NOT EXISTS is_suspended TINYINT(1) NOT NULL DEFAULT 0 AFTER role;

ALTER TABLE users
    ADD COLUMN IF NOT EXISTS xp INT UNSIGNED NOT NULL DEFAULT 0 AFTER is_suspended;

ALTER TABLE users
    ADD COLUMN IF NOT EXISTS level INT UNSIGNED NOT NULL DEFAULT 1 AFTER xp;

ALTER TABLE users
    ADD COLUMN IF NOT EXISTS current_streak INT UNSIGNED NOT NULL DEFAULT 0 AFTER level;

ALTER TABLE users
    ADD COLUMN IF NOT EXISTS longest_streak INT UNSIGNED NOT NULL DEFAULT 0 AFTER current_streak;

ALTER TABLE users
    ADD COLUMN IF NOT EXISTS last_played_date DATE DEFAULT NULL AFTER longest_streak;

ALTER TABLE users
    ADD COLUMN IF NOT EXISTS display_name VARCHAR(60) DEFAULT NULL AFTER last_played_date;

ALTER TABLE users
    ADD COLUMN IF NOT EXISTS bio VARCHAR(300) DEFAULT NULL AFTER display_name;

ALTER TABLE users
    ADD COLUMN IF NOT EXISTS avatar_url VARCHAR(500) DEFAULT NULL AFTER bio;

ALTER TABLE users
    ADD COLUMN IF NOT EXISTS favorite_category_id INT UNSIGNED DEFAULT NULL AFTER avatar_url;

-- ------------------------------------------------------------
-- 2. categories / questions / quiz_attempt_answers
-- ------------------------------------------------------------
ALTER TABLE categories
    ADD COLUMN IF NOT EXISTS is_active TINYINT(1) NOT NULL DEFAULT 1 AFTER sort_order;

ALTER TABLE questions
    ADD COLUMN IF NOT EXISTS question_type ENUM('mcq','multi','true_false','short_answer') NOT NULL DEFAULT 'mcq' AFTER difficulty;

ALTER TABLE questions
    ADD COLUMN IF NOT EXISTS code_snippet TEXT DEFAULT NULL AFTER question_text;

ALTER TABLE questions
    ADD COLUMN IF NOT EXISTS code_language VARCHAR(20) DEFAULT NULL AFTER code_snippet;

ALTER TABLE questions
    ADD COLUMN IF NOT EXISTS media_type ENUM('none','image','video') NOT NULL DEFAULT 'none' AFTER code_language;

ALTER TABLE questions
    ADD COLUMN IF NOT EXISTS media_url VARCHAR(500) DEFAULT NULL AFTER media_type;

ALTER TABLE questions
    ADD COLUMN IF NOT EXISTS media_alt VARCHAR(255) DEFAULT NULL AFTER media_url;

ALTER TABLE questions
    ADD COLUMN IF NOT EXISTS math_latex TEXT DEFAULT NULL AFTER media_alt;

ALTER TABLE questions
    MODIFY COLUMN media_type ENUM('none','image','video','audio') NOT NULL DEFAULT 'none' AFTER code_language;

ALTER TABLE questions
    ADD COLUMN IF NOT EXISTS correct_answer VARCHAR(255) DEFAULT NULL AFTER correct_option;

ALTER TABLE questions
    ADD COLUMN IF NOT EXISTS report_count INT UNSIGNED NOT NULL DEFAULT 0 AFTER correct_answer;

ALTER TABLE quiz_attempt_answers
    MODIFY COLUMN selected_option VARCHAR(255) DEFAULT NULL;

-- ------------------------------------------------------------
-- 3. app settings
-- ------------------------------------------------------------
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

-- ------------------------------------------------------------
-- 4. New tables
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS badges (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    slug VARCHAR(40) NOT NULL UNIQUE,
    name VARCHAR(60) NOT NULL,
    description VARCHAR(160) NOT NULL,
    icon VARCHAR(20) NOT NULL,
    accent_color VARCHAR(20) NOT NULL DEFAULT '#6366f1'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS user_badges (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    badge_id INT UNSIGNED NOT NULL,
    unlocked_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uniq_user_badge (user_id, badge_id),
    CONSTRAINT fk_user_badges_user
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_user_badges_badge
        FOREIGN KEY (badge_id) REFERENCES badges(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS question_bookmarks (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    question_id INT UNSIGNED NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_user_question (user_id, question_id),
    CONSTRAINT fk_bm_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_bm_question FOREIGN KEY (question_id) REFERENCES questions(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS question_reports (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    question_id INT UNSIGNED NOT NULL,
    user_id INT UNSIGNED NOT NULL,
    reason VARCHAR(20) NOT NULL,
    comment VARCHAR(500) DEFAULT NULL,
    status ENUM('open','resolved','dismissed') NOT NULL DEFAULT 'open',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_report_user_question (user_id, question_id),
    CONSTRAINT fk_report_question FOREIGN KEY (question_id) REFERENCES questions(id) ON DELETE CASCADE,
    CONSTRAINT fk_report_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS challenges (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    token CHAR(32) NOT NULL UNIQUE,
    sender_id INT UNSIGNED NOT NULL,
    question_ids TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_challenge_sender FOREIGN KEY (sender_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS challenge_attempts (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    challenge_id INT UNSIGNED NOT NULL,
    user_id INT UNSIGNED NOT NULL,
    score INT UNSIGNED NOT NULL DEFAULT 0,
    total_questions INT UNSIGNED NOT NULL DEFAULT 0,
    percentage DECIMAL(5,2) NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_chal_attempt_challenge FOREIGN KEY (challenge_id) REFERENCES challenges(id) ON DELETE CASCADE,
    CONSTRAINT fk_chal_attempt_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS quiz_mode_scores (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    mode ENUM('daily','survival','blitz','custom','practice') NOT NULL,
    challenge_date DATE DEFAULT NULL,
    score INT UNSIGNED NOT NULL DEFAULT 0,
    total_answered INT UNSIGNED NOT NULL DEFAULT 0,
    lives_allowed TINYINT UNSIGNED DEFAULT NULL,
    time_taken_seconds INT UNSIGNED NOT NULL DEFAULT 0,
    meta_label VARCHAR(120) DEFAULT '',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_mode_scores_user
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_mode_daily (mode, challenge_date, score DESC, time_taken_seconds ASC),
    INDEX idx_mode_board (mode, score DESC, time_taken_seconds ASC)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 5. Seed data (idempotent)
-- ------------------------------------------------------------
INSERT INTO badges (slug, name, description, icon, accent_color) VALUES
('first_quiz', 'First Steps', 'Complete your very first category quiz.', '1st', '#38bdf8'),
('perfect_score', 'Perfect 100%', 'Achieve a flawless 100% score on any quiz.', '100', '#facc15'),
('js_ninja', 'JS Ninja', 'Score 80% or higher on a JavaScript quiz.', 'JS', '#fbbf24'),
('html_master', 'HTML5 Pro', 'Score 80% or higher on an HTML5 quiz.', '</>', '#f97316'),
('speed_demon', 'Speed Demon', 'Score 80%+ in under 60 seconds.', 'FAST', '#f472b6'),
('streak_3', '3-Day Streak', 'Play quizzes on 3 consecutive days.', '3D', '#34d399'),
('streak_7', '7-Day Streak', 'Play quizzes on 7 consecutive days.', '7D', '#22c55e'),
('quiz_veteran', '10 Quizzes Completed', 'Complete 10 category quizzes.', '10X', '#a78bfa')
ON DUPLICATE KEY UPDATE
    name = VALUES(name),
    description = VALUES(description),
    icon = VALUES(icon),
    accent_color = VALUES(accent_color);

-- ------------------------------------------------------------
-- 6. Reproducibility, answer timings, indexes, and phase-2 tables (idempotent)
-- ------------------------------------------------------------
ALTER TABLE quiz_attempts
    ADD COLUMN IF NOT EXISTS seed INT UNSIGNED NULL AFTER time_taken_seconds;

ALTER TABLE quiz_attempt_answers
    ADD COLUMN IF NOT EXISTS time_seconds INT UNSIGNED NULL AFTER is_correct,
    ADD COLUMN IF NOT EXISTS answered_at DATETIME NULL AFTER time_seconds;

ALTER TABLE users
    ADD COLUMN IF NOT EXISTS two_factor_secret VARCHAR(255) NULL,
    ADD COLUMN IF NOT EXISTS two_factor_enabled TINYINT(1) NOT NULL DEFAULT 0,
    ADD COLUMN IF NOT EXISTS two_factor_backup_codes TEXT NULL;

CREATE TABLE IF NOT EXISTS rate_limits (
    cache_key VARCHAR(191) NOT NULL PRIMARY KEY,
    attempts INT NOT NULL DEFAULT 0,
    window_start INT NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS password_resets (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    token_hash CHAR(64) NOT NULL,
    expires_at DATETIME NOT NULL,
    used_at DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE INDEX idx_pr_token (token_hash),
    INDEX idx_pr_user (user_id),
    INDEX idx_pr_expires (expires_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS share_links (
    id INT AUTO_INCREMENT PRIMARY KEY,
    token CHAR(64) NOT NULL,
    user_id INT NOT NULL,
    attempt_id INT NOT NULL,
    payload TEXT NOT NULL,
    expires_at DATETIME NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE INDEX idx_sh_token (token),
    INDEX idx_sh_attempt (attempt_id),
    INDEX idx_sh_user (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE INDEX IF NOT EXISTS idx_attempts_user_created
    ON quiz_attempts (user_id, created_at);
CREATE INDEX IF NOT EXISTS idx_questions_category_difficulty
    ON questions (category_id, difficulty);
CREATE INDEX IF NOT EXISTS idx_answers_question_time
    ON quiz_attempt_answers (question_id, time_seconds);
CREATE INDEX IF NOT EXISTS idx_users_role_status
    ON users (role, is_suspended);

-- ------------------------------------------------------------
-- 7. Quiz catalog (category + difficulty entries)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS quizzes (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    category_id INT UNSIGNED NOT NULL,
    difficulty ENUM('easy', 'medium', 'hard', 'all') NOT NULL DEFAULT 'all',
    title VARCHAR(120) NOT NULL,
    description VARCHAR(255) NOT NULL DEFAULT '',
    level ENUM('beginner', 'intermediate', 'advanced', 'mixed') NOT NULL DEFAULT 'beginner',
    tags VARCHAR(255) NOT NULL DEFAULT '',
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    sort_order INT UNSIGNED NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_quizzes_category
        FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE CASCADE,
    UNIQUE KEY uq_quiz_category_diff (category_id, difficulty),
    INDEX idx_quizzes_catalog (is_active, difficulty, level, sort_order)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO quizzes (category_id, difficulty, title, description, level, tags, sort_order)
SELECT c.id, d.difficulty,
    CONCAT(c.name, ' — ', CASE d.difficulty
        WHEN 'all' THEN 'Mixed'
        WHEN 'easy' THEN 'Easy'
        WHEN 'medium' THEN 'Medium'
        ELSE 'Hard'
    END),
    CASE d.difficulty
        WHEN 'all' THEN CONCAT('Mixed questions from the ', c.name, ' category.')
        ELSE CONCAT('Focused ', d.difficulty, ' questions from the ', c.name, ' category.')
    END,
    CASE d.difficulty
        WHEN 'all' THEN 'mixed'
        WHEN 'easy' THEN 'beginner'
        WHEN 'medium' THEN 'intermediate'
        ELSE 'advanced'
    END,
    CASE c.slug
        WHEN 'html' THEN 'html, semantic, forms, accessibility'
        WHEN 'css' THEN 'css, flexbox, grid, responsive'
        WHEN 'javascript' THEN 'javascript, es6, dom, async'
        WHEN 'php' THEN 'php, pdo, sessions, security'
        WHEN 'mysql' THEN 'sql, joins, indexes, queries'
        ELSE c.slug
    END,
    c.sort_order * 10 + CASE d.difficulty
        WHEN 'all' THEN 0
        WHEN 'easy' THEN 1
        WHEN 'medium' THEN 2
        ELSE 3
    END
FROM categories c
CROSS JOIN (
    SELECT 'all' AS difficulty
    UNION ALL SELECT 'easy'
    UNION ALL SELECT 'medium'
    UNION ALL SELECT 'hard'
) d
WHERE c.is_active = 1;

-- ------------------------------------------------------------
-- 8. Certificates v2 (unique public code + verification)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS certificates (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    certificate_code VARCHAR(32) NOT NULL,
    attempt_id INT UNSIGNED NOT NULL,
    user_id INT UNSIGNED NOT NULL,
    category_id INT UNSIGNED NOT NULL,
    issued_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    is_revoked TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_certificate_code (certificate_code),
    UNIQUE KEY uq_certificate_attempt (attempt_id),
    KEY idx_certificate_user (user_id, issued_at),
    CONSTRAINT fk_certificate_attempt
        FOREIGN KEY (attempt_id) REFERENCES quiz_attempts(id) ON DELETE CASCADE,
    CONSTRAINT fk_certificate_user
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_certificate_category
        FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Done. Verify with:
--   SHOW TABLES;
--   DESCRIBE users;
-- ============================================================
