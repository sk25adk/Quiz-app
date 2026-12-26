-- Profile & Progress migration (idempotent — safe to re-run)
ALTER TABLE users
    ADD COLUMN IF NOT EXISTS display_name VARCHAR(60) DEFAULT NULL,
    ADD COLUMN IF NOT EXISTS bio VARCHAR(300) DEFAULT NULL,
    ADD COLUMN IF NOT EXISTS avatar_url VARCHAR(500) DEFAULT NULL,
    ADD COLUMN IF NOT EXISTS favorite_category_id INT UNSIGNED DEFAULT NULL;

CREATE TABLE IF NOT EXISTS question_bookmarks (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    question_id INT UNSIGNED NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_user_question (user_id, question_id),
    CONSTRAINT fk_bm_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_bm_question FOREIGN KEY (question_id) REFERENCES questions(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
