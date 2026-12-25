<?php
/**
 * Database Configuration (PDO / MySQL)
 *
 * InfinityFree Setup:
 * 1. Log in to InfinityFree cPanel -> MySQL Databases.
 * 2. Create a database (e.g., quizapp). InfinityFree names it epiz_22691119_quizapp.
 * 3. Update DB_NAME below to match that exact database name.
 * 4. Import database/schema.sql into that database via phpMyAdmin.
 */

define('DB_HOST', getenv('QUIZ_DB_HOST') ?: '127.0.0.1');
define('DB_PORT', getenv('QUIZ_DB_PORT') ?: '3306');
define('DB_NAME', getenv('QUIZ_DB_NAME') ?: 'epiz_22691119_quizapp'); // <-- Replace with your actual InfinityFree DB name
define('DB_USER', getenv('QUIZ_DB_USER') ?: 'epiz_22691119');
define('DB_PASS', getenv('QUIZ_DB_PASS') ?: 'Kxw0DzXV');
define('DB_CHARSET', 'utf8mb4');

/**
 * Returns a shared PDO instance.
 *
 * @return PDO
 */
function getDB() {
    static $pdo = null;

    if ($pdo === null) {
        $dsn = sprintf(
            'mysql:host=%s;port=%s;dbname=%s;charset=%s',
            DB_HOST,
            DB_PORT,
            DB_NAME,
            DB_CHARSET
        );

        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];

        $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
    }

    return $pdo;
}
