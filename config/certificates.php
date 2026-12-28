<?php
require_once __DIR__ . '/urls.php';

function certificateRowByAttempt(PDO $pdo, int $attemptId): ?array {
    $stmt = $pdo->prepare('
        SELECT
            c.id,
            c.certificate_code,
            c.issued_at,
            c.is_revoked,
            a.id AS attempt_id,
            a.user_id,
            a.category_id,
            a.score,
            a.total_questions,
            a.percentage,
            a.created_at AS attempted_at,
            u.username,
            cat.name AS category_name
        FROM certificates c
        INNER JOIN quiz_attempts a ON a.id = c.attempt_id
        INNER JOIN users u ON u.id = c.user_id
        INNER JOIN categories cat ON cat.id = c.category_id
        WHERE c.attempt_id = :attempt_id
        LIMIT 1
    ');
    $stmt->execute([':attempt_id' => $attemptId]);
    $row = $stmt->fetch();
    return $row ?: null;
}

function certificateRowByCode(PDO $pdo, string $certificateCode): ?array {
    $stmt = $pdo->prepare('
        SELECT
            c.id,
            c.certificate_code,
            c.issued_at,
            c.is_revoked,
            a.id AS attempt_id,
            a.user_id,
            a.category_id,
            a.score,
            a.total_questions,
            a.percentage,
            a.created_at AS attempted_at,
            u.username,
            cat.name AS category_name
        FROM certificates c
        INNER JOIN quiz_attempts a ON a.id = c.attempt_id
        INNER JOIN users u ON u.id = c.user_id
        INNER JOIN categories cat ON cat.id = c.category_id
        WHERE c.certificate_code = :certificate_code
        LIMIT 1
    ');
    $stmt->execute([':certificate_code' => $certificateCode]);
    $row = $stmt->fetch();
    return $row ?: null;
}

function newCertificateCode(PDO $pdo): string {
    for ($attempt = 0; $attempt < 8; $attempt++) {
        $code = 'QV-' . strtoupper(bin2hex(random_bytes(6)));
        $stmt = $pdo->prepare('SELECT 1 FROM certificates WHERE certificate_code = :code LIMIT 1');
        $stmt->execute([':code' => $code]);
        if (!$stmt->fetchColumn()) {
            return $code;
        }
    }
    throw new RuntimeException('Could not generate a unique certificate code.');
}

function ensureCertificateForAttempt(PDO $pdo, int $attemptId): ?array {
    $existing = certificateRowByAttempt($pdo, $attemptId);
    if ($existing) {
        return $existing;
    }

    $stmt = $pdo->prepare('
        SELECT id, user_id, category_id, percentage
        FROM quiz_attempts
        WHERE id = :attempt_id
        LIMIT 1
    ');
    $stmt->execute([':attempt_id' => $attemptId]);
    $attempt = $stmt->fetch();

    if (!$attempt || (float)$attempt['percentage'] < 80) {
        return null;
    }

    $insert = $pdo->prepare('
        INSERT INTO certificates (certificate_code, attempt_id, user_id, category_id)
        VALUES (:certificate_code, :attempt_id, :user_id, :category_id)
    ');

    for ($attemptIndex = 0; $attemptIndex < 5; $attemptIndex++) {
        try {
            $insert->execute([
                ':certificate_code' => newCertificateCode($pdo),
                ':attempt_id' => $attemptId,
                ':user_id' => (int)$attempt['user_id'],
                ':category_id' => (int)$attempt['category_id'],
            ]);
            break;
        } catch (PDOException $e) {
            if (strpos($e->getMessage(), 'Duplicate') === false) {
                throw $e;
            }
        }
    }

    return certificateRowByAttempt($pdo, $attemptId);
}

function certificateVerifyUrl(string $certificateCode): string {
    return app_url('verify.php?code=' . rawurlencode($certificateCode));
}