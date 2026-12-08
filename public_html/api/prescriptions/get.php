<?php
require_once __DIR__ . '/../database.php';
require_once __DIR__ . '/../helpers.php';
require_once __DIR__ . '/../auth/middleware.php';
require_once __DIR__ . '/../doctor_identity.php';
handleCors();
requireMethod('GET');
$user = requireAuth();
$id = (int)($_GET['id'] ?? null);
if (!$id) errorResponse('Prescription ID is required', 400);
try {
    $db = Database::getInstance();
    $stmt = $db->prepare('
        SELECT pr.*, p.full_name AS patient_name, p.register_number,
               u.full_name AS doctor_name
        FROM prescriptions pr
        LEFT JOIN patients p ON pr.patient_id = p.id
        LEFT JOIN users u ON COALESCE(pr.signed_by, pr.prescribed_by, pr.created_by) = u.id
        WHERE pr.id = :id
    ');
    $stmt->execute([':id' => $id]);
    $prescription = $stmt->fetch();
    if (!$prescription) errorResponse('Prescription not found', 404);
    $prescribing = canonicalDoctorFields(
        $db,
        $prescription['prescribed_by'] ?? null,
        $prescription['prescribing_doctor_profile_id'] ?? null
    );
    $signing = canonicalDoctorFields(
        $db,
        $prescription['signed_by'] ?? null,
        $prescription['signing_doctor_profile_id'] ?? null
    );
    $prescription['prescribing_doctor_id'] = $prescribing['doctor_id'];
    $prescription['signing_doctor_id'] = $signing['doctor_id'];
    $prescription['created_by_user_id'] = isset($prescription['created_by']) ? (int) $prescription['created_by'] : null;
    requirePatientReadScope($user, (int) $prescription['patient_id'], 'view_prescriptions');
    if (($user['session_type'] ?? '') === 'patient'
        && !in_array((string)($prescription['status'] ?? ''), ['issued','cancelled','superseded'], true)) {
        errorResponse('This prescription is not available to the patient.', 403);
    }
    $medStmt = $db->prepare('
        SELECT * FROM prescription_medications
        WHERE prescription_id = :id
        ORDER BY sort_order ASC, id ASC
    ');
    $medStmt->execute([':id' => $id]);
    $prescription['medications'] = $medStmt->fetchAll();

    $eventStmt = $db->prepare('
        SELECT pe.*, u.full_name AS actor_name
        FROM prescription_events pe
        LEFT JOIN users u ON pe.actor_user_id = u.id
        WHERE pe.prescription_id = :id
        ORDER BY pe.created_at ASC, pe.id ASC
    ');
    $eventStmt->execute([':id' => $id]);
    $events = $eventStmt->fetchAll();
    if (($user['session_type'] ?? '') === 'patient') {
        $events = array_values(array_filter($events, function(array $event) {
            return in_array((string)($event['action'] ?? ''), ['issued','cancelled','amended','superseded','amendment_created'], true);
        }));
    }
    $prescription['events'] = $events;
    successResponse($prescription);
} catch (\Exception $e) {
    error_log('Get prescription error: ' . $e->getMessage());
    errorResponse('Failed to fetch prescription', 500);
}
