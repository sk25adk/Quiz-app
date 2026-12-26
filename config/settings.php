<?php
/**
 * App Settings helper (with safe fallback defaults if migration has not run yet)
 */

require_once __DIR__ . '/db.php';

function getDefaultAppSettings() {
    return [
        'default_question_count'     => 10,
        'default_time_limit_seconds' => 300,
        'registration_open'          => true,
        'leaderboard_visible'        => true,
'announcement_enabled'       => false,
        'announcement_text'        => '',
        'announcement_type'        => 'info',
        'maintenance_mode'         => false,
    ];
}

/**
 * Fetch all app settings merged with defaults.
 *
 * @return array
 */
function getAppSettings() {
    static $cached = null;
    if ($cached !== null) {
        return $cached;
    }

    $settings = getDefaultAppSettings();

    try {
        $pdo = getDB();
        $stmt = $pdo->query('SELECT setting_key, setting_value FROM app_settings');
        $rows = $stmt->fetchAll();

        foreach ($rows as $row) {
            $key = (string)$row['setting_key'];
            $val = (string)$row['setting_value'];

            switch ($key) {
                case 'default_question_count':
                    $num = (int)$val;
                    $settings[$key] = ($num >= 1 && $num <= 25) ? $num : 10;
                    break;
                case 'default_time_limit_seconds':
                    $sec = (int)$val;
                    $settings[$key] = ($sec >= 30 && $sec <= 3600) ? $sec : 300;
                    break;
                case 'registration_open':
                case 'leaderboard_visible':
                case 'announcement_enabled':
                    $settings[$key] = ($val === '1' || strtolower($val) === 'true');
                    break;
                case 'announcement_type':
                    $settings[$key] = in_array($val, ['info', 'success', 'warning'], true) ? $val : 'info';
                    break;
                case 'maintenance_mode':
                    $settings[$key] = ($val === '1' || strtolower($val) === 'true');
                    break;
                case 'announcement_text':
                    $settings[$key] = $val;
                    break;
            }
        }
    } catch (PDOException $e) {
        // Fallback to defaults if app_settings table is not yet created
    }

    $cached = $settings;
    return $cached;
}

/**
 * Convenience getter for a single setting key.
 */
function getAppSetting($key, $default = null) {
    $all = getAppSettings();
    return array_key_exists($key, $all) ? $all[$key] : $default;
}
