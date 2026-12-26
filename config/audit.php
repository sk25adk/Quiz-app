<?php
function auditLog($pdo, $adminId, $action, $entityType, $entityId = null, $entityLabel = '', $result = 'success', $statusCode = 200, $details = null, $reason = null) {
    try {
        $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
        $ua = $_SERVER['HTTP_USER_AGENT'] ?? '';
        $stmt = $pdo->prepare('
            INSERT INTO admin_audit_log
                (admin_id, action, entity_type, entity_id, entity_label, result, status_code, ip_hash, user_agent, details, reason)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ');
        $stmt->execute([
            (int)$adminId,
            mb_substr((string)$action, 0, 80),
            mb_substr((string)$entityType, 0, 60),
            $entityId !== null ? mb_substr((string)$entityId, 0, 36) : null,
            $entityLabel !== null && $entityLabel !== '' ? mb_substr((string)$entityLabel, 0, 255) : null,
            $result === 'failure' ? 'failure' : 'success',
            (int)$statusCode,
            hash('sha256', $ip),
            mb_substr((string)$ua, 0, 255),
            $details !== null ? mb_substr((string)$details, 0, 1000000) : null,
            $reason !== null ? mb_substr((string)$reason, 0, 500) : null,
        ]);
    } catch (Throwable $e) {
        // Audit logging must never break the underlying action.
    }
}