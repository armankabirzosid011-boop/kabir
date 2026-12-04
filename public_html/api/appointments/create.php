<?php
/**
 * Create Appointment API
 * 
 * POST /api/appointments/create.php
 */

require_once __DIR__ . '/../database.php';
require_once __DIR__ . '/../helpers.php';
require_once __DIR__ . '/../auth/middleware.php';

handleCors();
requireMethod('POST');

$user = requireAuth();
requirePermission('manage_appointments');
$input = getJsonInput();

if (!empty($input['patient_id'])) {
    requirePatientScope($user, (int) $input['patient_id']);
}

$missing = validateRequired($input, ['appointment_date']);
if ($missing) {
    errorResponse('Missing required fields: appointment_date', 400, ['missing_fields' => $missing]);
}

// Validate appointment type
$allowedTypes = ['regular', 'emergency', 'follow-up', 'consultation'];
$appointmentType = $input['type'] ?? 'regular';
if (!in_array($appointmentType, $allowedTypes)) {
    errorResponse('Invalid appointment type. Allowed: ' . implode(', ', $allowedTypes), 400);
}

// Validate appointment status
$allowedStatuses = ['scheduled', 'confirmed', 'checked_in', 'in_progress', 'completed', 'cancelled', 'no_show'];
$appointmentStatus = $input['status'] ?? 'scheduled';
if (!in_array($appointmentStatus, $allowedStatuses)) {
    errorResponse('Invalid appointment status. Allowed: ' . implode(', ', $allowedStatuses), 400);
}

try {
    $db = Database::getInstance();
    $db->beginTransaction();
    
    $month = date('Ym');
    $sequence = $db->prepare(
        'INSERT INTO appointment_number_sequences (sequence_month, last_number) '
        . 'VALUES (:month, 1) ON DUPLICATE KEY UPDATE last_number = last_number + 1'
    );
    $sequence->execute([':month' => $month]);
    $sequenceRead = $db->prepare('SELECT last_number FROM appointment_number_sequences WHERE sequence_month = :month');
    $sequenceRead->execute([':month' => $month]);
    $sequenceNumber = (int) $sequenceRead->fetchColumn();
    $requestNumber = sprintf('APT-%s-%06d', $month, $sequenceNumber);
    
    // Generate serial number for the day
    $date = $input['appointment_date'];
    $doctorId = isset($input['doctor_id']) ? (int)$input['doctor_id'] : null;
    
    // Lock the doctor's queue when assigning a serial number.
    $serialSql = 'SELECT COALESCE(MAX(serial_number), 0) + 1 as next_serial FROM appointments WHERE appointment_date = :date';
    $serialParams = [':date' => $date];
    if ($doctorId) {
        $serialSql .= ' AND doctor_id = :did';
        $serialParams[':did'] = $doctorId;
    } else {
        $serialSql .= ' AND doctor_id IS NULL';
    }
    $serialStmt = $db->prepare($serialSql);
    $serialStmt->execute($serialParams);
    $serialNumber = (int)$serialStmt->fetch()['next_serial'];
    
    $stmt = $db->prepare('
        INSERT INTO appointments (patient_id, patient_name, patient_phone, doctor_id, appointment_date, appointment_time,
            serial_number, request_number, booking_source, `type`, `status`, chief_complaint, notes, is_public_request, created_by)
        VALUES (:patient_id, :patient_name, :patient_phone, :doctor_id, :appointment_date, :appointment_time,
            :serial_number, :request_number, :booking_source, :appt_type, :appt_status, :chief_complaint, :notes, :is_public_request, :created_by)
    ');
    
    $stmt->execute([
        ':patient_id' => isset($input['patient_id']) ? (int)$input['patient_id'] : null,
        ':patient_name' => $input['patient_name'] ?? null,
        ':patient_phone' => $input['patient_phone'] ?? null,
        ':doctor_id' => $doctorId,
        ':appointment_date' => $date,
        ':appointment_time' => $input['appointment_time'] ?? null,
        ':serial_number' => $serialNumber,
        ':request_number' => $requestNumber,
        ':booking_source' => (string) ($input['booking_source'] ?? 'staff'),
        ':appt_type' => $appointmentType,
        ':appt_status' => $appointmentStatus,
        ':chief_complaint' => $input['chief_complaint'] ?? null,
        ':notes' => $input['notes'] ?? null,
        ':is_public_request' => isset($input['is_public_request']) ? (int)$input['is_public_request'] : 0,
        ':created_by' => $user['id'],
    ]);
    
    $appointmentId = (int)$db->lastInsertId();

    $history = $db->prepare(
        'INSERT INTO appointment_status_history (appointment_id, old_status, new_status, changed_by, change_reason) '
        . 'VALUES (:appointment_id, NULL, :new_status, :changed_by, \'Appointment created\')'
    );
    $history->execute([
        ':appointment_id' => $appointmentId,
        ':new_status' => $appointmentStatus,
        ':changed_by' => (int) $user['id'],
    ]);
    $db->commit();

    logAudit($user['id'], null, 'create', 'appointment', $appointmentId);
    
    successResponse([
        'id' => $appointmentId,
        'serial_number' => $serialNumber,
        'request_number' => $requestNumber,
    ], 'Appointment created successfully');
    
} catch (\Throwable $e) {
    if (isset($db) && $db->inTransaction()) {
        $db->rollBack();
    }
    error_log('Create appointment error: ' . $e->getMessage());
    errorResponse('Failed to create appointment', 500);
}
