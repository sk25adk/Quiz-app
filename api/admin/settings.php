<?php
require_once __DIR__ . '/../../config/auth.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../config/settings.php';
require_once __DIR__ . '/../../config/audit.php';

requireAdminApi();

try {
    $pdo = getDB();

    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        jsonResponse([
            'success'  => true,
            'settings' => getAppSettings(),
        ]);
    }

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        jsonResponse(['success' => false, 'error' => 'Method not allowed.'], 405);
    }

    $input = getJsonInput();
    $csrf  = isset($input['csrf_token']) ? $input['csrf_token'] : null;
    if (!verifyCsrfToken($csrf)) {
        jsonResponse(['success' => false, 'error' => 'Invalid security token. Please refresh and try again.'], 403);
    }

    $questionCount = isset($input['default_question_count']) ? (int)$input['default_question_count'] : 10;
    $timeLimit     = isset($input['default_time_limit_seconds']) ? (int)$input['default_time_limit_seconds'] : 300;
    $regOpen       = !empty($input['registration_open']) ? '1' : '0';
    $lbVisible     = !empty($input['leaderboard_visible']) ? '1' : '0';
    $annEnabled    = !empty($input['announcement_enabled']) ? '1' : '0';
    $annText       = isset($input['announcement_text']) ? trim((string)$input['announcement_text']) : '';
    $annType       = isset($input['announcement_type']) ? strtolower(trim((string)$input['announcement_type'])) : 'info';

    if ($questionCount < 1 || $questionCount > 25) {
        jsonResponse(['success' => false, 'error' => 'Default question count must be between 1 and 25.'], 400);
    }
    if ($timeLimit < 30 || $timeLimit > 3600) {
        jsonResponse(['success' => false, 'error' => 'Default timer must be between 30 and 3600 seconds.'], 400);
    }
    if (!in_array($annType, ['info', 'success', 'warning'], true)) {
        $annType = 'info';
    }
    if (strlen($annText) > 280) {
        jsonResponse(['success' => false, 'error' => 'Announcement text must be 280 characters or fewer.'], 400);
    }

    $pairs = [
        'default_question_count'     => (string)$questionCount,
        'default_time_limit_seconds' => (string)$timeLimit,
        'registration_open'          => $regOpen,
        'leaderboard_visible'        => $lbVisible,
        'announcement_enabled'       => $annEnabled,
        'announcement_text'          => $annText,
        'announcement_type'          => $annType,
    ];

    $pdo->beginTransaction();
    $stmt = $pdo->prepare('
        INSERT INTO app_settings (setting_key, setting_value)
        VALUES (:k, :v)
        ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)
    ');
    foreach ($pairs as $k => $v) {
        $stmt->execute([':k' => $k, ':v' => $v]);
    }
    $pdo->commit();

    auditLog($pdo, (int)($_SESSION['user_id'] ?? 0), 'settings.update', 'settings', null, 'App settings', 'success', 200,
        json_encode([
            'default_question_count'     => $questionCount,
            'default_time_limit_seconds' => $timeLimit,
            'registration_open'          => $regOpen === '1',
            'leaderboard_visible'        => $lbVisible === '1',
            'announcement_enabled'       => $annEnabled === '1',
        ]));

    jsonResponse([
        'success'  => true,
        'settings' => [
            'default_question_count'     => $questionCount,
            'default_time_limit_seconds' => $timeLimit,
            'registration_open'          => $regOpen === '1',
            'leaderboard_visible'        => $lbVisible === '1',
            'announcement_enabled'       => $annEnabled === '1',
            'announcement_text'          => $annText,
            'announcement_type'          => $annType,
        ],
    ]);
} catch (PDOException $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    jsonResponse(['success' => false, 'error' => 'Database error while saving settings. Make sure app_settings migration has been run.'], 500);
}
