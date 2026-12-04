<?php
/**
 * Appointments API - Update
 * 
 * POST /api/appointments/update.php
 */

require_once __DIR__ . '/../database.php';
require_once __DIR__ . '/../helpers.php';
require_once __DIR__ . '/../auth/middleware.php';

handleCors();
requireMethod('POST');

$user = requireAuth();
requirePermission('manage_appointments');
$input = getJsonInput();

$id = (int)($input['id'] ?? 0);
if (!$id) {
    errorResponse('Appointment ID is required', 400);
}

try {
    $db = Database::getInstance();
    $db->beginTransaction();

    $existingStmt = $db->prepare('SELECT patient_id, status FROM appointments WHERE id = :id FOR UPDATE');
    $existingStmt->execute([':id' => $id]);
    $existing = $existingStmt->fetch();
    if (!$existing) {
        errorResponse('Appointment not found', 404);
    }
    if (!empty($existing['patient_id'])) {
        requirePatientScope($user, (int) $existing['patient_id']);
    }
    if (!empty($input['patient_id'])) {
        requirePatientScope($user, (int) $input['patient_id']);
    }
    
    $updates = [];
    $params = [':id' => $id];
    
    // Validate status if provided
    if (isset($input['status'])) {
        $allowedStatuses = ['scheduled', 'confirmed', 'checked_in', 'in_progress', 'completed', 'cancelled', 'no_show'];
        if (!in_array($input['status'], $allowedStatuses)) {
            errorResponse('Invalid appointment status. Allowed: ' . implode(', ', $allowedStatuses), 400);
        }
    }
    
    $allowedFields = [
        'status' => 'status',
        'appointment_time' => 'appointment_time',
        'chief_complaint' => 'chief_complaint',
        'notes' => 'notes',
        'patient_id' => 'patient_id',
        'patient_name' => 'patient_name',
        'patient_phone' => 'patient_phone',
        'serial_number' => 'serial_number',
    ];
    
    // Validate status value if provided
    if (isset($input['status'])) {
        $allowedStatuses = ['scheduled', 'confirmed', 'checked_in', 'in_progress', 'completed', 'cancelled', 'no_show'];
        if (!in_array($input['status'], $allowedStatuses)) {
            errorResponse('Invalid appointment status. Allowed: ' . implode(', ', $allowedStatuses), 400);
        }
    }
    
    foreach ($allowedFields as $inputKey => $dbField) {
        if (isset($input[$inputKey])) {
            $updates[] = "$dbField = :$dbField";
            $params[":$dbField"] = $input[$inputKey];
        }
    }
    
    if (empty($updates)) {
        errorResponse('No fields to update', 400);
    }
    
    $updates[] = 'updated_at = NOW()';
    $updateStr = implode(', ', $updates);
    
    $stmt = $db->prepare("UPDATE appointments SET $updateStr WHERE id = :id");
    $stmt->execute($params);
    
    if (isset($input['status'])) {
        $history = $db->prepare(
            'INSERT INTO appointment_status_history (appointment_id, old_status, new_status, changed_by, change_reason) '
            . 'VALUES (:appointment_id, :old_status, :new_status, :changed_by, :reason)'
        );
        $history->execute([
            ':appointment_id' => $id,
            ':old_status' => $existing['status'],
            ':new_status' => $input['status'],
            ':changed_by' => (int) $user['id'],
            ':reason' => trim((string) ($input['change_reason'] ?? 'Status updated')),
        ]);
    }
    $db->commit();

    logAudit($user['id'], null, 'update', 'appointment', $id);
    
    successResponse(null, 'Appointment updated successfully');
} catch (\Throwable $e) {
    if (isset($db) && $db->inTransaction()) $db->rollBack();
    error_log('Update appointment error: ' . $e->getMessage());
    errorResponse('Failed to update appointment', 500);
}
