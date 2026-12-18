<?php
require_once __DIR__ . '/privacy.php';

function ai_log(PDO $db, string $action, string $table, int $recordId, string $details, int $userId): array {
    try {
        $details = ai_redact($details);
        if (function_exists('mb_substr') && mb_strlen($details) > 600) $details = mb_substr($details, 0, 600) . '...';
        logActivity($action, $table, $recordId, $details, $userId);
        return ['ok' => true, 'id' => (int)$db->lastInsertId()];
    } catch (Throwable $e) {
        error_log('IMS AI: activity_log write failed: ' . $e->getMessage());
        return ['ok' => false, 'id' => 0];
    }
}
