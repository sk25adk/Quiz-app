-- QuizVerse Database Schema & Seed Data
-- Compatible with MySQL 5.7+ / MariaDB 10.3+ (InfinityFree ready)
-- Import this file directly into your selected database in phpMyAdmin.

SET NAMES utf8mb4;
SET time_zone = '+00:00';

-- --------------------------------------------------------
-- Users table
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(40) NOT NULL UNIQUE,
    email VARCHAR(120) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('user', 'admin') NOT NULL DEFAULT 'user',
    is_suspended TINYINT(1) NOT NULL DEFAULT 0,
    xp INT UNSIGNED NOT NULL DEFAULT 0,
    level INT UNSIGNED NOT NULL DEFAULT 1,
    current_streak INT UNSIGNED NOT NULL DEFAULT 0,
    longest_streak INT UNSIGNED NOT NULL DEFAULT 0,
    last_played_date DATE DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Categories table
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS categories (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    slug VARCHAR(40) NOT NULL UNIQUE,
    name VARCHAR(60) NOT NULL,
    description VARCHAR(200) NOT NULL,
    icon VARCHAR(20) NOT NULL,
    accent_color VARCHAR(20) NOT NULL DEFAULT '#6366f1',
    time_limit_seconds INT UNSIGNED NOT NULL DEFAULT 300,
    sort_order INT UNSIGNED NOT NULL DEFAULT 0,
    is_active TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Quizzes table (category + difficulty catalog)
-- --------------------------------------------------------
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

-- --------------------------------------------------------
-- Questions table
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS questions (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    category_id INT UNSIGNED NOT NULL,
    difficulty ENUM('easy', 'medium', 'hard') NOT NULL DEFAULT 'easy',
    question_type ENUM('mcq', 'multi', 'true_false', 'short_answer') NOT NULL DEFAULT 'mcq',
    question_text TEXT NOT NULL,
    code_snippet TEXT DEFAULT NULL,
    code_language VARCHAR(20) DEFAULT NULL,
    media_type ENUM('none', 'image', 'video', 'audio') NOT NULL DEFAULT 'none',
    media_url VARCHAR(500) DEFAULT NULL,
    media_alt VARCHAR(255) DEFAULT NULL,
    math_latex TEXT DEFAULT NULL,
    option_a VARCHAR(255) NOT NULL,
    option_b VARCHAR(255) NOT NULL,
    option_c VARCHAR(255) NOT NULL,
    option_d VARCHAR(255) NOT NULL,
    correct_option ENUM('A', 'B', 'C', 'D') NOT NULL DEFAULT 'A',
    correct_answer VARCHAR(255) DEFAULT NULL,
    explanation VARCHAR(400) DEFAULT '',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_questions_category
        FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Quiz attempts table
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS quiz_attempts (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    category_id INT UNSIGNED NOT NULL,
    score INT UNSIGNED NOT NULL,
    total_questions INT UNSIGNED NOT NULL,
    percentage DECIMAL(5,2) NOT NULL,
    time_taken_seconds INT UNSIGNED NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_attempts_user
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_attempts_category
        FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE CASCADE,
    INDEX idx_attempts_user (user_id, created_at),
    INDEX idx_attempts_leaderboard (category_id, percentage DESC, time_taken_seconds ASC)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Per-question answers for each attempt
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS quiz_attempt_answers (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    attempt_id INT UNSIGNED NOT NULL,
    question_id INT UNSIGNED NOT NULL,
    selected_option VARCHAR(255) DEFAULT NULL,
    is_correct TINYINT(1) NOT NULL DEFAULT 0,
    CONSTRAINT fk_attempt_answers_attempt
        FOREIGN KEY (attempt_id) REFERENCES quiz_attempts(id) ON DELETE CASCADE,
    CONSTRAINT fk_attempt_answers_question
        FOREIGN KEY (question_id) REFERENCES questions(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Certificates (v2: unique public code, verification, share link)
-- --------------------------------------------------------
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

-- --------------------------------------------------------
-- App settings table
-- --------------------------------------------------------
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

-- --------------------------------------------------------
-- Quiz mode scores (Daily, Survival, Blitz, Custom, Practice)
-- --------------------------------------------------------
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

-- --------------------------------------------------------
-- Seed Categories
-- --------------------------------------------------------
INSERT INTO categories (slug, name, description, icon, accent_color, time_limit_seconds, sort_order) VALUES
('html', 'HTML5', 'Semantic tags, forms, accessibility, and document structure.', '</>', '#f97316', 240, 1),
('css', 'CSS3', 'Flexbox, Grid, specificity, animations, and responsive layouts.', '#', '#38bdf8', 240, 2),
('javascript', 'JavaScript', 'ES6+, closures, DOM manipulation, promises, and async code.', 'JS', '#facc15', 300, 3),
('php', 'PHP', 'Server-side logic, arrays, sessions, PDO, and security basics.', 'PHP', '#a78bfa', 300, 4),
('mysql', 'MySQL', 'SQL queries, JOINs, indexes, normalization, and transactions.', 'SQL', '#34d399', 300, 5)
ON DUPLICATE KEY UPDATE
    name = VALUES(name),
    description = VALUES(description),
    icon = VALUES(icon),
    accent_color = VALUES(accent_color),
    time_limit_seconds = VALUES(time_limit_seconds),
    sort_order = VALUES(sort_order);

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

-- --------------------------------------------------------
-- Seed Questions (10 per category = 50 questions)
-- --------------------------------------------------------

-- HTML5 (10)
INSERT INTO questions (category_id, difficulty, question_text, option_a, option_b, option_c, option_d, correct_option, explanation)
SELECT c.id, q.difficulty, q.question_text, q.option_a, q.option_b, q.option_c, q.option_d, q.correct_option, q.explanation
FROM categories c
JOIN (
    SELECT 'easy' AS difficulty, 'Which HTML5 element is best suited for the main navigation links of a site?' AS question_text, '<nav>' AS option_a, '<menu>' AS option_b, '<links>' AS option_c, '<section>' AS option_d, 'A' AS correct_option, '<nav> semantically represents a section containing navigation links.' AS explanation
    UNION ALL SELECT 'easy', 'Which attribute provides alternative text for an image if it cannot load?', 'title', 'alt', 'caption', 'aria-label', 'B', 'The alt attribute describes the image for screen readers and broken images.'
    UNION ALL SELECT 'easy', 'Which tag creates a hyperlink in HTML?', '<link>', '<a>', '<href>', '<url>', 'B', 'The anchor tag <a> with the href attribute creates hyperlinks.'
    UNION ALL SELECT 'easy', 'What does the <!DOCTYPE html> declaration do?', 'Links an external stylesheet', 'Triggers standards mode in HTML5 browsers', 'Imports JavaScript modules', 'Defines the page character set', 'B', '<!DOCTYPE html> tells the browser to render the page in HTML5 standards mode.'
    UNION ALL SELECT 'medium', 'Which input type validates email address format natively in HTML5?', 'text', 'mail', 'email', 'address', 'C', 'type="email" activates built-in email validation and appropriate mobile keyboards.'
    UNION ALL SELECT 'medium', 'Which HTML element is used to group self-contained content like a blog post or news card?', '<article>', '<div>', '<aside>', '<span>', 'A', '<article> represents independent, self-contained content that can be redistributed.'
    UNION ALL SELECT 'medium', 'Which attribute makes an input field mandatory before submitting a form?', 'mandatory', 'validate', 'required', 'mustfill', 'C', 'The boolean attribute required enforces that a field has a value on submit.'
    UNION ALL SELECT 'medium', 'How do you associate a <label> with a specific <input> element?', 'Using matching name attributes', 'Using label for matching the input id', 'Using matching class attributes', 'Using data-target on label', 'B', 'Setting for="myId" on <label> binds it to the input with id="myId".'
    UNION ALL SELECT 'hard', 'Which attribute loads a script in parallel and executes it in order after HTML parsing completes?', 'async', 'defer', 'preload', 'lazy', 'B', 'defer downloads in parallel and executes scripts in document order after parsing.'
    UNION ALL SELECT 'hard', 'Which element provides fallback captions or subtitles for <video> elements?', '<subtitle>', '<caption-track>', '<track>', '<source>', 'C', 'The <track> element specifies timed text tracks such as subtitles and captions.'
) q
WHERE c.slug = 'html'
AND NOT EXISTS (SELECT 1 FROM questions WHERE category_id = c.id);

-- CSS3 (10)
INSERT INTO questions (category_id, difficulty, question_text, option_a, option_b, option_c, option_d, correct_option, explanation)
SELECT c.id, q.difficulty, q.question_text, q.option_a, q.option_b, q.option_c, q.option_d, q.correct_option, q.explanation
FROM categories c
JOIN (
    SELECT 'easy' AS difficulty, 'Which property changes the text color of an element?' AS question_text, 'font-color' AS option_a, 'color' AS option_b, 'text-color' AS option_c, 'foreground' AS option_d, 'B' AS correct_option, 'The CSS color property sets the foreground text color.' AS explanation
    UNION ALL SELECT 'easy', 'Which CSS value makes an element a flex container?', 'display: block;', 'display: inline;', 'display: flex;', 'position: flex;', 'C', 'display: flex turns direct children into flex items.'
    UNION ALL SELECT 'easy', 'Which property adds space inside an element border?', 'margin', 'padding', 'gap', 'outline-offset', 'B', 'Padding creates space between the content and the element border.'
    UNION ALL SELECT 'easy', 'How do you select an element with id="header" in CSS?', '.header', '#header', '*header', 'header', 'B', 'The hash (#) selector targets an element by its unique ID.'
    UNION ALL SELECT 'medium', 'Which CSS Grid property defines the columns of a grid container?', 'grid-columns', 'grid-template-columns', 'grid-auto-flow', 'column-template', 'B', 'grid-template-columns defines the number and sizing of grid column tracks.'
    UNION ALL SELECT 'medium', 'What does box-sizing: border-box do?', 'Excludes margin and padding from border', 'Includes padding and border inside width and height', 'Removes borders from calculation', 'Forces elements to stay inline', 'B', 'With border-box, declared width and height include content, padding, and border.'
    UNION ALL SELECT 'medium', 'Which CSS unit is relative to the root <html> element font size?', 'em', 'rem', 'vw', 'px', 'B', 'rem stands for root em and scales relative to the root element font-size.'
    UNION ALL SELECT 'medium', 'In Flexbox, which property aligns items along the cross axis?', 'justify-content', 'align-items', 'flex-direction', 'order', 'B', 'justify-content controls the main axis while align-items controls the cross axis.'
    UNION ALL SELECT 'hard', 'Which selector has the highest CSS specificity?', '.nav .item a', '#nav a', 'header nav ul li a', 'a[href="#home"]:hover', 'B', 'An ID selector (#nav) outweighs any number of class, attribute, or element selectors.'
    UNION ALL SELECT 'hard', 'How do you declare a custom CSS variable inside :root?', 'var --primary: #fff;', '$primary: #fff;', '--primary: #fff;', '@primary: #fff;', 'C', 'Custom properties start with two dashes (--) and are read with var(--primary).'
) q
WHERE c.slug = 'css'
AND NOT EXISTS (SELECT 1 FROM questions WHERE category_id = c.id);

-- JavaScript (10)
INSERT INTO questions (category_id, difficulty, question_text, option_a, option_b, option_c, option_d, correct_option, explanation)
SELECT c.id, q.difficulty, q.question_text, q.option_a, q.option_b, q.option_c, q.option_d, q.correct_option, q.explanation
FROM categories c
JOIN (
    SELECT 'easy' AS difficulty, 'Which keyword declares a block-scoped variable that cannot be reassigned?' AS question_text, 'var' AS option_a, 'let' AS option_b, 'const' AS option_c, 'static' AS option_d, 'C' AS correct_option, 'const declares a block-scoped binding that cannot be reassigned.' AS explanation
    UNION ALL SELECT 'easy', 'Which operator checks both value AND type equality in JavaScript?', '==', '===', '=', '!=', 'B', 'Strict equality (===) checks value and type without coercion.'
    UNION ALL SELECT 'easy', 'Which method converts a JSON string into a JavaScript object?', 'JSON.stringify()', 'JSON.parse()', 'JSON.toObject()', 'Object.fromJSON()', 'B', 'JSON.parse() deserializes a JSON string into a JS value.'
    UNION ALL SELECT 'easy', 'Which DOM method returns the first element matching a CSS selector?', 'getElementsByClassName()', 'querySelector()', 'querySelectorAll()', 'selectOne()', 'B', 'document.querySelector() returns the first matching Element or null.'
    UNION ALL SELECT 'medium', 'Which array method creates a new array by transforming every element?', 'forEach()', 'filter()', 'map()', 'reduce()', 'C', 'map() returns a new array containing the result of calling a function on each item.'
    UNION ALL SELECT 'medium', 'What is the output of typeof null in JavaScript?', '"null"', '"undefined"', '"object"', '"boolean"', 'C', 'Due to a historic quirk in JS, typeof null evaluates to "object".'
    UNION ALL SELECT 'medium', 'What does the async keyword before a function guarantee?', 'It runs in a separate OS thread', 'It always returns a Promise', 'It blocks the event loop', 'It disables try/catch blocks', 'B', 'An async function automatically wraps its return value in a Promise.'
    UNION ALL SELECT 'medium', 'Which event method prevents the browser default action (like form reload)?', 'event.stop()', 'event.cancel()', 'event.preventDefault()', 'event.stopPropagation()', 'C', 'preventDefault() cancels the default action without stopping event bubbling.'
    UNION ALL SELECT 'hard', 'What is a closure in JavaScript?', 'A syntax error inside a loop', 'A function bundled with references to its lexical scope', 'A locked object created with Object.freeze', 'A private CSS rule', 'B', 'Closures allow inner functions to remember variables from their outer scope.'
    UNION ALL SELECT 'hard', 'Which Promise method resolves as soon as all promises settle, regardless of rejection?', 'Promise.all()', 'Promise.race()', 'Promise.allSettled()', 'Promise.any()', 'C', 'Promise.allSettled() waits for every promise to fulfill or reject and returns their statuses.'
) q
WHERE c.slug = 'javascript'
AND NOT EXISTS (SELECT 1 FROM questions WHERE category_id = c.id);

-- PHP (10)
INSERT INTO questions (category_id, difficulty, question_text, option_a, option_b, option_c, option_d, correct_option, explanation)
SELECT c.id, q.difficulty, q.question_text, q.option_a, q.option_b, q.option_c, q.option_d, q.correct_option, q.explanation
FROM categories c
JOIN (
    SELECT 'easy' AS difficulty, 'Which symbol starts every variable name in PHP?' AS question_text, '@' AS option_a, '#' AS option_b, '$' AS option_c, '%' AS option_d, 'C' AS correct_option, 'All PHP variables begin with a dollar sign ($).' AS explanation
    UNION ALL SELECT 'easy', 'Which function is used to start or resume a session in PHP?', 'start_session()', 'session_start()', 'session_init()', 'init_session()', 'B', 'session_start() creates a new session or resumes the existing one.'
    UNION ALL SELECT 'easy', 'Which operator concatenates two strings in PHP?', '+', '&', '.', '::', 'C', 'The dot (.) operator joins strings together in PHP.'
    UNION ALL SELECT 'easy', 'Which superglobal holds data sent via an HTML form using method="POST"?', '$_GET', '$_POST', '$_FORM', '$_INPUT', 'B', '$_POST contains key/value pairs submitted in the HTTP POST body.'
    UNION ALL SELECT 'medium', 'Which PHP function securely hashes a user password?', 'md5()', 'sha1()', 'password_hash()', 'base64_encode()', 'C', 'password_hash() uses strong one-way algorithms like bcrypt or Argon2 with random salt.'
    UNION ALL SELECT 'medium', 'How should you escape untrusted text before outputting it inside HTML?', 'addslashes()', 'htmlspecialchars()', 'strip_tags()', 'urlencode()', 'B', 'htmlspecialchars() converts special characters to HTML entities to prevent XSS.'
    UNION ALL SELECT 'medium', 'Which function verifies a plain password against a password_hash() value?', 'password_check()', 'password_verify()', 'hash_match()', 'verify_hash()', 'B', 'password_verify() compares a plaintext password with a stored hash safely.'
    UNION ALL SELECT 'medium', 'What is the main benefit of PDO prepared statements?', 'Faster HTML rendering', 'Automatic CSS styling', 'Protection against SQL injection', 'Automatic session logout', 'C', 'Prepared statements separate SQL structure from bound parameter values.'
    UNION ALL SELECT 'hard', 'Which function sends a raw HTTP response code like 404 in PHP?', 'http_status()', 'http_response_code()', 'set_status()', 'header_code()', 'B', 'http_response_code(404) gets or sets the HTTP response status code.'
    UNION ALL SELECT 'hard', 'What does hash_equals() protect against when comparing CSRF tokens?', 'SQL injection', 'Timing attacks', 'Buffer overflows', 'Clickjacking', 'B', 'hash_equals() compares strings in constant time to prevent timing side-channel attacks.'
) q
WHERE c.slug = 'php'
AND NOT EXISTS (SELECT 1 FROM questions WHERE category_id = c.id);

-- MySQL (10)
INSERT INTO questions (category_id, difficulty, question_text, option_a, option_b, option_c, option_d, correct_option, explanation)
SELECT c.id, q.difficulty, q.question_text, q.option_a, q.option_b, q.option_c, q.option_d, q.correct_option, q.explanation
FROM categories c
JOIN (
    SELECT 'easy' AS difficulty, 'Which SQL statement retrieves rows from a table?' AS question_text, 'GET' AS option_a, 'FETCH' AS option_b, 'SELECT' AS option_c, 'READ' AS option_d, 'C' AS correct_option, 'SELECT is used to query and return rows from one or more tables.' AS explanation
    UNION ALL SELECT 'easy', 'Which clause filters rows returned by a SELECT query?', 'ORDER BY', 'WHERE', 'GROUP BY', 'HAVING_ROW', 'B', 'WHERE filters individual rows before grouping and aggregation.'
    UNION ALL SELECT 'easy', 'Which SQL keyword sorts query results in descending order?', 'DOWN', 'REVERSE', 'DESC', 'Z_TO_A', 'C', 'ORDER BY column_name DESC sorts highest to lowest.'
    UNION ALL SELECT 'easy', 'Which constraint uniquely identifies each record in a table?', 'FOREIGN KEY', 'INDEX', 'PRIMARY KEY', 'NOT NULL', 'C', 'A PRIMARY KEY uniquely identifies each row and cannot be NULL.'
    UNION ALL SELECT 'medium', 'Which JOIN returns all rows from the left table and matching rows from the right?', 'INNER JOIN', 'LEFT JOIN', 'RIGHT JOIN', 'CROSS JOIN', 'B', 'LEFT JOIN preserves every row from the left table even when no match exists.'
    UNION ALL SELECT 'medium', 'Which aggregate function counts the number of rows in a result set?', 'SUM()', 'COUNT()', 'TOTAL()', 'ROWS()', 'B', 'COUNT(*) returns the total number of rows matched by the query.'
    UNION ALL SELECT 'medium', 'Which clause filters grouped results after GROUP BY?', 'WHERE', 'LIMIT', 'HAVING', 'FILTER', 'C', 'HAVING filters groups created by GROUP BY using aggregate conditions.'
    UNION ALL SELECT 'medium', 'What does ON DELETE CASCADE do on a foreign key?', 'Blocks deletion of the parent row', 'Sets the child key to NULL', 'Automatically deletes matching child rows', 'Duplicates the parent row', 'C', 'ON DELETE CASCADE removes dependent child rows when the parent row is deleted.'
    UNION ALL SELECT 'hard', 'Which command shows how MySQL plans to execute a SELECT query?', 'TRACE', 'EXPLAIN', 'ANALYZE QUERY', 'INSPECT', 'B', 'EXPLAIN reveals index usage, join order, and estimated rows scanned.'
    UNION ALL SELECT 'hard', 'Which storage engine in MySQL supports ACID transactions and foreign keys?', 'MyISAM', 'MEMORY', 'InnoDB', 'CSV', 'C', 'InnoDB is the default MySQL engine supporting transactions and foreign key constraints.'
) q
WHERE c.slug = 'mysql'
AND NOT EXISTS (SELECT 1 FROM questions WHERE category_id = c.id);
