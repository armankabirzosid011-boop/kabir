<?php
/**
 * Central clinical context for a saved visit and its prescription editor.
 * GET /api/visits/prescription-context.php?visit_id={id}
 */

require_once __DIR__ . '/../database.php';
require_once __DIR__ . '/../helpers.php';
require_once __DIR__ . '/../auth/middleware.php';

handleCors();
requireMethod('GET');

$user = requireAuth();
$visitId = (int) getParam('visit_id', 0);
if (!$visitId) {
    errorResponse('Visit ID is required', 400);
}

try {
    $db = Database::getInstance();

    $stmt = $db->prepare('
        SELECT v.*, p.full_name, p.register_number, p.date_of_birth,
               p.gender, p.address, p.phone,
               u.full_name AS doctor_name
        FROM visits v
        INNER JOIN patients p ON p.id = v.patient_id
        LEFT JOIN users u ON u.id = v.created_by
        WHERE v.id = :visit_id
    ');
    $stmt->execute([':visit_id' => $visitId]);
    $visit = $stmt->fetch();
    if (!$visit) {
        errorResponse('Visit not found', 404);
    }

    $patientId = (int) $visit['patient_id'];
    requirePatientScope($user, $patientId, 'view_prescriptions');

    $context = [];
    if (!empty($visit['clinical_context'])) {
        $decoded = json_decode((string) $visit['clinical_context'], true);
        if (is_array($decoded)) {
            $context = $decoded;
        }
    }

    $rxStmt = $db->prepare('
        SELECT pr.id, pr.reference_number, pr.status, pr.prescription_date,
               pr.diagnosis, pr.visit_id
        FROM prescriptions pr
        WHERE pr.patient_id = :patient_id
          AND pr.status IN (\'draft\', \'pending_approval\', \'issued\', \'changes_requested\')
        ORDER BY pr.prescription_date DESC, pr.created_at DESC
        LIMIT 20
    ');
    $rxStmt->execute([':patient_id' => $patientId]);
    $activePrescriptions = $rxStmt->fetchAll();

    $medStmt = $db->prepare('
        SELECT pm.name, pm.generic_name, pm.dose, pm.frequency, pm.duration,
               pm.instructions, pm.strength, pm.route, pm.prescription_type
        FROM prescription_medications pm
        INNER JOIN prescriptions pr ON pr.id = pm.prescription_id
        WHERE pr.patient_id = :patient_id
          AND pr.status = \'issued\'
        ORDER BY pr.prescription_date DESC, pm.sort_order ASC
        LIMIT 100
    ');
    $medStmt->execute([':patient_id' => $patientId]);

    successResponse([
        'patient' => [
            'id' => $patientId,
            'registrationNumber' => $visit['register_number'] ?? null,
            'name' => $visit['full_name'] ?? null,
            'dateOfBirth' => $visit['date_of_birth'] ?? null,
            'gender' => $visit['gender'] ?? null,
            'address' => $visit['address'] ?? null,
            'phone' => $visit['phone'] ?? null,
        ],
        'visit' => [
            'id' => $visitId,
            'patientId' => $patientId,
            'visitDate' => $visit['visit_date'] ?? null,
            'visitType' => $visit['visit_type'] ?? null,
            'doctorId' => $visit['created_by'] ?? null,
            'doctorName' => $visit['doctor_name'] ?? null,
            'status' => $visit['status'] ?? null,
        ],
        'history' => $context,
        'clinical' => [
            'chiefComplaint' => $visit['chief_complaint'] ?? null,
            'historyOfPresentIllness' => $visit['history_of_present_illness'] ?? null,
            'vitalSigns' => !empty($visit['vital_signs']) ? json_decode((string) $visit['vital_signs'], true) : null,
            'physicalExamination' => $visit['physical_examination'] ?? null,
            'diagnosis' => $visit['diagnosis'] ?? null,
            'notes' => $visit['notes'] ?? null,
            'diagnosisStatus' => $context['diagnosisStatus'] ?? null,
            'salientFeatures' => $context['salientFeatures'] ?? null,
            'differentialDiagnosis' => $context['differentialDiagnosis'] ?? null,
            'investigationAdvice' => $context['investigationAdvice'] ?? null,
        ],
        'medicationContext' => [
            'activePrescriptions' => $activePrescriptions,
            'issuedMedicationHistory' => $medStmt->fetchAll(),
            'reportedMedicationHistory' => $context['drugHistory'] ?? [],
            'allergyHistory' => $context['allergyHistory'] ?? [],
        ],
    ]);
} catch (\Exception $e) {
    error_log('Prescription context error: ' . $e->getMessage());
    errorResponse('Failed to load prescription clinical context', 500);
}
