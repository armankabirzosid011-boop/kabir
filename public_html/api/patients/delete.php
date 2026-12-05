<?php
/**
 * Delete Patient API
 * 
 * POST /api/patients/delete.php
 * Body: { id: 123 }
 * Only admin can delete patients.
 */

require_once __DIR__ . '/../database.php';
require_once __DIR__ . '/../helpers.php';
require_once __DIR__ . '/../auth/middleware.php';

handleCors();
requireMethod('POST');

$user = requireAdmin();
$input = getJsonInput();

$id = (int)($input['id'] ?? 0);
if (!$id) {
    errorResponse('Patient ID is required', 400);
}

try {
    $db = Database::getInstance();
    
    // Fetch existing patient
    $stmt = $db->prepare('SELECT id, full_name, register_number FROM patients WHERE id = :id');
    $stmt->execute([':id' => $id]);
    $existing = $stmt->fetch();
    
    if (!$existing) {
        errorResponse('Patient not found', 404);
    }
    
    $db->beginTransaction();
    $columns = $db->query("SHOW COLUMNS FROM patients")->fetchAll(PDO::FETCH_COLUMN);
    if (!in_array('archived_at', $columns, true)) {
        $db->exec("ALTER TABLE patients ADD COLUMN archived_at DATETIME NULL");
    }
    if (!in_array('archived_by_user_id', $columns, true)) {
        $db->exec("ALTER TABLE patients ADD COLUMN archived_by_user_id INT UNSIGNED NULL");
    }
    if (!in_array('archive_reason', $columns, true)) {
        $db->exec("ALTER TABLE patients ADD COLUMN archive_reason TEXT NULL");
    }
    if (!in_array('archive_status', $columns, true)) {
        $db->exec("ALTER TABLE patients ADD COLUMN archive_status VARCHAR(32) NOT NULL DEFAULT 'active'");
    }
    $restore = filter_var($input['restore'] ?? false, FILTER_VALIDATE_BOOLEAN);
    if ($restore) {
        $reason = trim((string) ($input['reason'] ?? 'Patient restored'));
        $stmt = $db->prepare("
            UPDATE patients
            SET archived_at=NULL, archived_by_user_id=NULL, archive_reason=NULL,
                archive_status='active', updated_at=NOW()
            WHERE id=:id
        ");
        $stmt->execute([':id' => $id]);
        $action = 'restore';
        $message = 'Patient restored successfully';
    } else {
        $reason = trim((string) ($input['reason'] ?? $input['archiveReason'] ?? ''));
        if ($reason === '') errorResponse('Archive reason is required.', 422);
        if (($input['confirmed'] ?? false) !== true) errorResponse('Archive confirmation is required.', 422);
        $stmt = $db->prepare("
            UPDATE patients
            SET archived_at=NOW(), archived_by_user_id=:actor, archive_reason=:reason,
                archive_status='archived', updated_at=NOW()
            WHERE id=:id
        ");
        $stmt->execute([':actor' => (int) $user['id'], ':reason' => $reason, ':id' => $id]);
        $action = 'archive';
        $message = 'Patient archived successfully';
    }
    
    $db->commit();
    logAudit((int) $user['id'], $id, 'patient_' . $action, 'patient', $id, $existing, ['reason' => $reason, 'restore' => $restore]);
    successResponse(null, $message);
    
} catch (\Exception $e) {
    if (isset($db) && $db->inTransaction()) {
        $db->rollBack();
    }
    error_log('Delete patient error: ' . $e->getMessage());
    errorResponse('Failed to delete patient', 500);
}
