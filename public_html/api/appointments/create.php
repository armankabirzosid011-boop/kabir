<?php
/**
 * Create Appointment API
 * 
 * POST /api/appointments/create.php
 */

require_once __DIR__ . '/../database.php';
require_once __DIR__ . '/../helpers.php';
require_once __DIR__ . '/../auth/middleware.php';
require_once __DIR__ . '/../doctor_identity.php';
require_once __DIR__ . '/../appointment_central_service.php';

handleCors();
requireMethod('POST');

$user = requireAuth();
$input = getJsonInput();

$isPatient = ($user['session_type'] ?? '') === 'patient';
if ($isPatient) {
    $input['patient_id'] = (int)($user['patient_id'] ?? 0);
    if ($input['patient_id'] < 1) errorResponse('Patient identity is required.', 403);
    $input['status'] = 'scheduled';
    $input['booking_source'] = 'patient_portal';
} else {
    requirePermission('manage_appointments');
}

if (!empty($input['patient_id'])) {
    requirePatientScope($user, (int) $input['patient_id']);
}

$missing = validateRequired($input, ['appointment_date', 'patient_id']);
if ($missing) {
    errorResponse('Missing required appointment fields.', 400, ['missing_fields' => $missing]);
}

// Validate appointment type
$allowedTypes = ['regular', 'emergency', 'follow-up', 'consultation'];
$appointmentType = $input['type'] ?? 'regular';
if (!in_array($appointmentType, $allowedTypes)) {
    errorResponse('Invalid appointment type. Allowed: ' . implode(', ', $allowedTypes), 400);
}

// Validate appointment status against the central creation service contract.
$allowedStatuses = centralAppointmentInitialStatuses();
$appointmentStatus = $input['status'] ?? 'scheduled';
if (!in_array($appointmentStatus, $allowedStatuses)) {
    errorResponse('Invalid appointment status. Allowed: ' . implode(', ', $allowedStatuses), 400);
}


try {
    $db = Database::getInstance();

    $resolvedDoctorProfileId = (int) (
        $input['doctor_profile_id'] ?? $input['doctorProfileId'] ?? 0
    );
    if ($resolvedDoctorProfileId < 1 && !empty($input['doctor_id'])) {
        $legacyProfile = resolveDoctorProfileForUser($db, (int) $input['doctor_id']);
        $resolvedDoctorProfileId = $legacyProfile ? (int) $legacyProfile['id'] : 0;
    }
    if ($resolvedDoctorProfileId < 1 && ($user['session_type'] ?? '') === 'user') {
        $actorProfile = resolveDoctorProfileForUser($db, (int) $user['id']);
        $resolvedDoctorProfileId = $actorProfile ? (int) $actorProfile['id'] : 0;
    }
    if ($resolvedDoctorProfileId < 1) {
        errorResponse('A canonical doctor profile is required for this appointment.', 422);
    }

    $central = createCentralAppointment($db, $user, [
        'booking_type' => 'chamber',
        'doctor_profile_id' => $resolvedDoctorProfileId,
        'patient_id' => $input['patient_id'] ?? null,
        'patient_name' => $input['patient_name'] ?? null,
        'patient_phone' => $input['patient_phone'] ?? null,
        'appointment_date' => $input['appointment_date'],
        'appointment_time' => $input['appointment_time'] ?? '',
        'reason' => $input['chief_complaint'] ?? '',
        'type' => $appointmentType,
        'chamber' => $input['chamber'] ?? $input['chamber_name'] ?? '',
        'booking_source' => $input['booking_source'] ?? (($isPatient) ? 'patient_portal' : 'reception_portal'),
        'status' => $appointmentStatus,
        'idempotency_key' => $input['idempotency_key'] ?? $input['idempotencyKey'] ?? '',
    ]);
    successResponse($central, 'Appointment created successfully');
} catch (InvalidArgumentException $e) {
    if (isset($db) && $db->inTransaction()) $db->rollBack();
    errorResponse($e->getMessage(), 409);
} catch (\Throwable $e) {
    if (isset($db) && $db->inTransaction()) {
        $db->rollBack();
    }
    error_log('Create appointment error: ' . $e->getMessage());
    errorResponse('Failed to create appointment', 500);
}
