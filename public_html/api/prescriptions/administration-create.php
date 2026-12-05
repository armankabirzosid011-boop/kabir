<?php
require_once __DIR__ . '/../database.php';
require_once __DIR__ . '/../helpers.php';
require_once __DIR__ . '/../auth/middleware.php';

handleCors();
requireMethod('POST');
$user = requireAuth();
$input = getJsonInput();

$patientId = (int) ($input['patientId'] ?? $input['patient_id'] ?? 0);
$prescriptionId = (int) ($input['prescriptionId'] ?? $input['prescription_id'] ?? 0);
$medicationId = (int) ($input['prescriptionMedicationId'] ?? $input['prescription_medication_id'] ?? 0);
$status = strtolower(trim((string) ($input['status'] ?? 'given')));
if (!$patientId || !$prescriptionId || !$medicationId) {
    errorResponse('Patient, prescription and prescription medication IDs are required', 400);
}
if (!hasPermission($user, 'administer_medication') && !hasPermission($user, 'record_mar')) {
    errorResponse('You do not have permission to record medication administration.', 403);
}
requirePatientScope($user, $patientId);
if (!in_array($status, ['given', 'missed', 'refused', 'held', 'partially_given'], true)) {
    errorResponse('Invalid medication administration status.', 400);
}

try {
    $db = Database::getInstance();
    $check = $db->prepare('
        SELECT p.patient_id, p.status AS prescription_status, pm.id AS medication_id
        FROM prescriptions p
        JOIN prescription_medications pm ON pm.prescription_id = p.id
        WHERE p.id=:prescription_id AND pm.id=:medication_id
    ');
    $check->execute([':prescription_id' => $prescriptionId, ':medication_id' => $medicationId]);
    $linked = $check->fetch();
    if (!$linked) errorResponse('Prescription medication not found.', 404);
    if ((int) $linked['patient_id'] !== $patientId) {
        errorResponse('Medication does not belong to the selected patient.', 409);
    }
    if (!in_array((string) $linked['prescription_status'], ['issued', 'approved'], true)) {
        errorResponse('Medication administration is only allowed for issued or approved prescriptions.', 409);
    }

    $scheduledAt = $input['scheduledAt'] ?? $input['scheduled_at'] ?? null;
    $administeredAt = $input['administeredAt'] ?? $input['administered_at'] ?? date('Y-m-d H:i:s');

    $db->beginTransaction();
    $insert = $db->prepare('
        INSERT INTO medication_administrations (
            patient_id, prescription_id, prescription_medication_id, admission_id,
            visit_id, administered_by, administered_at, scheduled_at, status,
            dose_given, route, notes
        ) VALUES (
            :patient_id, :prescription_id, :medication_id, :admission_id,
            :visit_id, :administered_by, :administered_at, :scheduled_at, :status,
            :dose_given, :route, :notes
        )
    ');
    $insert->execute([
        ':patient_id' => $patientId,
        ':prescription_id' => $prescriptionId,
        ':medication_id' => $medicationId,
        ':admission_id' => isset($input['admissionId']) ? (int) $input['admissionId'] : null,
        ':visit_id' => isset($input['visitId']) ? (int) $input['visitId'] : null,
        ':administered_by' => $user['id'],
        ':administered_at' => $administeredAt,
        ':scheduled_at' => $scheduledAt,
        ':status' => $status,
        ':dose_given' => $input['doseGiven'] ?? $input['dose_given'] ?? null,
        ':route' => $input['route'] ?? null,
        ':notes' => $input['notes'] ?? null,
    ]);
    $recordId = (int) $db->lastInsertId();
    $db->commit();

    logAudit(
        $user['id'],
        $patientId,
        'medication_administration_recorded',
        'medication_administration',
        $recordId,
        null,
        ['prescription_id' => $prescriptionId, 'prescription_medication_id' => $medicationId, 'status' => $status]
    );
    successResponse(['id' => $recordId], 'Medication administration recorded');
} catch (\Throwable $e) {
    if (isset($db) && $db->inTransaction()) $db->rollBack();
    error_log('Medication administration create error: ' . $e->getMessage());
    errorResponse('Failed to record medication administration', 500);
}
