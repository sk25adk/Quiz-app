-- QuizVerse Gamification & Progression Migration
-- Adds XP, levels, daily streaks, badges, and user_badges.

ALTER TABLE users
    ADD COLUMN IF NOT EXISTS xp INT UNSIGNED NOT NULL DEFAULT 0 AFTER is_suspended,
    ADD COLUMN IF NOT EXISTS level INT UNSIGNED NOT NULL DEFAULT 1 AFTER xp,
    ADD COLUMN IF NOT EXISTS current_streak INT UNSIGNED NOT NULL DEFAULT 0 AFTER level,
    ADD COLUMN IF NOT EXISTS longest_streak INT UNSIGNED NOT NULL DEFAULT 0 AFTER current_streak,
    ADD COLUMN IF NOT EXISTS last_played_date DATE DEFAULT NULL AFTER longest_streak;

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
