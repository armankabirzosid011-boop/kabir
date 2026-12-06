<?php
require_once __DIR__ . '/../database.php';
require_once __DIR__ . '/../helpers.php';
require_once __DIR__ . '/../auth/middleware.php';

handleCors();
requireMethod('GET');
$user = requireAuth();
$id = (int) getParam('id', 0);
if (!$id) errorResponse('Patient ID is required.', 422);
if (($user['session_type'] ?? '') === 'patient') {
    if ((int) ($user['patient_id'] ?? 0) !== $id) errorResponse('Access denied.', 403);
} else {
    requirePatientReadScope($user, $id, 'view_patients');
}

try {
    $db = Database::getInstance();
    $patientStmt = $db->prepare('SELECT * FROM patients WHERE id=:id');
    $patientStmt->execute([':id' => $id]);
    $patient = $patientStmt->fetch();
    if (!$patient) errorResponse('Patient not found.', 404);

    $admissionStmt = $db->prepare("
        SELECT a.*, u.full_name AS doctor_name
        FROM admissions a
        LEFT JOIN users u ON u.id=a.admitting_doctor
        WHERE a.patient_id=:id AND a.status NOT IN ('discharged','cancelled')
        ORDER BY a.admission_date DESC LIMIT 1
    ");
    $admissionStmt->execute([':id' => $id]);
    $admission = $admissionStmt->fetch() ?: null;

    $vitalsStmt = $db->prepare("
        SELECT v.*, u.full_name AS recorded_by_name
        FROM vital_signs v
        LEFT JOIN users u ON u.id=v.recorded_by
        WHERE v.patient_id=:id
        ORDER BY v.recorded_at DESC LIMIT 1
    ");
    $vitalsStmt->execute([':id' => $id]);
    $latestVitals = $vitalsStmt->fetch() ?: null;

    $visitStmt = $db->prepare("
        SELECT v.*, u.full_name AS doctor_name
        FROM visits v
        LEFT JOIN users u ON u.id=v.created_by
        WHERE v.patient_id=:id
        ORDER BY v.visit_date DESC, v.created_at DESC LIMIT 1
    ");
    $visitStmt->execute([':id' => $id]);
    $latestVisit = $visitStmt->fetch() ?: null;

    $prescriptions = [];
    $canViewPrescriptions = ($user['session_type'] ?? '') === 'patient'
        || hasPermission($user, 'view_prescriptions');
    if ($canViewPrescriptions) {
        $rxStmt = $db->prepare("
            SELECT * FROM prescriptions
            WHERE patient_id=:id
            ORDER BY prescription_date DESC, created_at DESC LIMIT 5
        ");
        $rxStmt->execute([':id' => $id]);
        $prescriptions = $rxStmt->fetchAll();
    }

    $investigations = [];
    $canViewInvestigations = ($user['session_type'] ?? '') === 'patient'
        || hasPermission($user, 'view_results')
        || hasPermission($user, 'view_investigation_results');
    if ($canViewInvestigations) {
        $invStmt = $db->prepare("
            SELECT i.*, ir.result_value, ir.reference_range, ir.unit,
                   ir.verification_status, ir.released_at
            FROM investigations i
            LEFT JOIN investigation_results ir ON ir.investigation_id=i.id
            WHERE i.patient_id=:id
              AND (ir.released_at IS NOT NULL OR :staff_view=1)
            ORDER BY i.ordered_at DESC LIMIT 10
        ");
        $staffView = (hasPermission($user, 'view_results') || hasPermission($user, 'view_investigation_results')) ? 1 : 0;
        $invStmt->execute([':id' => $id, ':staff_view' => $staffView]);
        $investigations = $invStmt->fetchAll();
    }

    $familyHistory = [];
    $tableCheck = $db->query("
        SELECT COUNT(*) FROM information_schema.TABLES
        WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='family_history_risk'
    ")->fetchColumn();
    if ((int) $tableCheck > 0) {
        $familyStmt = $db->prepare("
            SELECT * FROM family_history_risk
            WHERE patient_id=:id
            ORDER BY updated_at DESC
        ");
        $familyStmt->execute([':id' => $id]);
        $familyHistory = $familyStmt->fetchAll();
    }

    $referrals = [];
    $referralTable = $db->query("
        SELECT COUNT(*) FROM information_schema.TABLES
        WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='patient_referrals'
    ")->fetchColumn();
    if ((int) $referralTable > 0) {
        $referralStmt = $db->prepare("
            SELECT pr.*, u.full_name AS receiving_clinician_name
            FROM patient_referrals pr
            LEFT JOIN users u ON u.id=pr.receiving_user_id
            WHERE pr.patient_id=:id
            ORDER BY pr.referral_date DESC LIMIT 10
        ");
        $referralStmt->execute([':id' => $id]);
        $referrals = $referralStmt->fetchAll();
    }

    $history = [];
    $historyTable = $db->query("
        SELECT COUNT(*) FROM information_schema.TABLES
        WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='patient_medical_history'
    ")->fetchColumn();
    if ((int)$historyTable > 0) {
        $historyStmt = $db->prepare("
            SELECT id, category, title, description, source, verification_status, status,
                   severity, reaction, relationship, onset_date, recorded_date, encounter_id,
                   recorded_by_user_id, reviewed_by_user_id, reviewed_at, created_at
            FROM patient_medical_history
            WHERE patient_id=:id AND status!='inactive'
            ORDER BY recorded_date DESC, updated_at DESC
            LIMIT 50
        ");
        $historyStmt->execute([':id'=>$id]);
        $history = $historyStmt->fetchAll();
    }

    $patient['allergies'] = json_decode($patient['allergies'] ?? '[]', true) ?: [];
    $patient['chronic_conditions'] = json_decode($patient['chronic_conditions'] ?? '[]', true) ?: [];
    successResponse([
        'patient' => $patient,
        'current_admission' => $admission,
        'latest_visit' => $latestVisit,
        'latest_vitals' => $latestVitals,
        'prescriptions' => $prescriptions,
        'investigations' => $investigations,
        'family_history' => $familyHistory,
        'referrals' => $referrals,
        'medical_history' => $history,
    ], 'Patient Overview loaded');
} catch (Throwable $e) {
    error_log('Patient Overview error: ' . $e->getMessage());
    errorResponse('Unable to load Patient Overview.', 500);
}
