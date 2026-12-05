<?php

require_once __DIR__ . '/../database.php';
require_once __DIR__ . '/../helpers.php';
require_once __DIR__ . '/../auth/middleware.php';

handleCors();
requireMethod('GET');

$user = requireAuth();
if (!hasPermission($user, 'view_audit_logs')) {
    errorResponse('Access denied. You cannot view audit activity.', 403);
}

try {
    $db = Database::getInstance();
    $stmt = $db->query(
        'SELECT al.id, al.action, al.entity_type, al.entity_id, al.patient_id,
                al.created_at, u.full_name AS user_name, pt.full_name AS patient_name
         FROM audit_logs al
         LEFT JOIN users u ON u.id=al.user_id
         LEFT JOIN patients pt ON pt.id=al.patient_id
         ORDER BY al.created_at DESC
         LIMIT 20'
    );
    $activity = [];
    foreach ($stmt->fetchAll() as $row) {
        $activity[] = [
            'key' => 'activity-' . $row['id'],
            'action' => (string) $row['action'],
            'entity_type' => (string) $row['entity_type'],
            'entity_id' => $row['entity_id'] !== null ? (int) $row['entity_id'] : null,
            'patient_id' => $row['patient_id'] !== null ? (int) $row['patient_id'] : null,
            'user_name' => $row['user_name'],
            'patient_name' => $row['patient_name'],
            'created_at' => $row['created_at'],
        ];
    }
    successResponse(['activity' => $activity], 'Dashboard activity loaded');
} catch (Throwable $e) {
    error_log('dashboard/activity.php: ' . $e->getMessage());
    errorResponse('Unable to load dashboard activity.', 500);
}
