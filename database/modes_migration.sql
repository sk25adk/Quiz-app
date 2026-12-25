-- QuizVerse New Quiz Modes Migration
-- Adds quiz_mode_scores for Daily Challenge leaderboard, Survival streaks, and Blitz high scores.

CREATE TABLE IF NOT EXISTS quiz_mode_scores (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    mode ENUM('daily', 'survival', 'blitz', 'custom', 'practice') NOT NULL,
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
