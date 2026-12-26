-- QuizVerse Richer Question Types Migration
-- Adds support for code snippets, images/videos, multi-select, true/false, and short-answer questions.

ALTER TABLE questions
    ADD COLUMN IF NOT EXISTS question_type ENUM('mcq', 'multi', 'true_false', 'short_answer') NOT NULL DEFAULT 'mcq' AFTER difficulty,
    ADD COLUMN IF NOT EXISTS code_snippet TEXT DEFAULT NULL AFTER question_text,
    ADD COLUMN IF NOT EXISTS code_language VARCHAR(20) DEFAULT NULL AFTER code_snippet,
    ADD COLUMN IF NOT EXISTS media_type ENUM('none', 'image', 'video', 'audio') NOT NULL DEFAULT 'none' AFTER code_language,
    ADD COLUMN IF NOT EXISTS media_url VARCHAR(500) DEFAULT NULL AFTER media_type,
    ADD COLUMN IF NOT EXISTS media_alt VARCHAR(255) DEFAULT NULL AFTER media_url,
    ADD COLUMN IF NOT EXISTS math_latex TEXT DEFAULT NULL AFTER media_alt,
    ADD COLUMN IF NOT EXISTS correct_answer VARCHAR(255) DEFAULT NULL AFTER correct_option;

ALTER TABLE questions
    MODIFY COLUMN media_type ENUM('none','image','video','audio') NOT NULL DEFAULT 'none' AFTER code_language;

-- Widen selected_option so multi-select ('A,C'), true/false ('TRUE'), and short answers fit cleanly
ALTER TABLE quiz_attempt_answers
    MODIFY COLUMN selected_option VARCHAR(255) DEFAULT NULL;
