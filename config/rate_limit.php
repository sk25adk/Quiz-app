<?php
require_once __DIR__ . '/db.php';

function rate_limit_key_hash($key) {
    return hash('sha256', ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0') . '|' . $key);
}

function rate_limit_check($key, $maxAttempts, $windowSeconds) {
    try {
        $pdo = getDB();
        $cacheKey = rate_limit_key_hash($key);
        $now = time();

        $stmt = $pdo->prepare('SELECT attempts, window_start FROM rate_limits WHERE cache_key = ?');
        $stmt->execute([$cacheKey]);
        $row = $stmt->fetch();

        if (!$row || ($now - (int)$row['window_start']) >= $windowSeconds) {
            $pdo->prepare('INSERT INTO rate_limits (cache_key, attempts, window_start) VALUES (?, 1, ?) ON DUPLICATE KEY UPDATE attempts = 1, window_start = ?')
                ->execute([$cacheKey, $now, $now]);
            return ['allowed' => true, 'remaining' => max(0, $maxAttempts - 1), 'retry_after' => 0];
        }

        $attempts = (int)$row['attempts'] + 1;
        $allowed = $attempts <= $maxAttempts;
        $pdo->prepare('UPDATE rate_limits SET attempts = ?, window_start = ? WHERE cache_key = ?')
            ->execute([$attempts, $now, $cacheKey]);

        return [
            'allowed'      => $allowed,
            'remaining'    => max(0, $maxAttempts - $attempts),
            'retry_after'  => $allowed ? 0 : max(0, $windowSeconds - ($now - (int)$row['window_start'])),
        ];
    } catch (Throwable $e) {
        return ['allowed' => true, 'remaining' => $maxAttempts, 'retry_after' => 0];
    }
}

function rate_limit_reset($key) {
    try {
        $pdo = getDB();
        $pdo->prepare('DELETE FROM rate_limits WHERE cache_key = ?')->execute([rate_limit_key_hash($key)]);
    } catch (Throwable $e) {
        // Never fail login/registration because the limiter could not reset.
    }
}