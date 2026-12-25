<?php
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/gamification.php';

if (!isLoggedIn()) {
    jsonResponse(['success' => false, 'error' => 'Authentication required.'], 401);
}

$user = getCurrentUser();

try {
    $pdo = getDB();
    $summary = getUserGamificationSummary($pdo, $user['id']);
    if ($summary === null) {
        jsonResponse([
            'success'      => true,
            'gamification' => null,
            'message'      => 'Run database/gamification_migration.sql to enable XP, streaks, and badges.',
        ]);
    }

    jsonResponse([
        'success'      => true,
        'gamification' => $summary,
    ]);
} catch (PDOException $e) {
    jsonResponse(['success' => false, 'error' => 'Could not load gamification summary.'], 500);
}
