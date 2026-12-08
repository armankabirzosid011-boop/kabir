<?php
/**
 * Create Admission API
 * POST /api/admissions/create.php
 */
require_once __DIR__ . '/../database.php';
require_once __DIR__ . '/../helpers.php';
require_once __DIR__ . '/../auth/middleware.php';
require_once __DIR__ . '/../doctor_identity.php';
handleCors();
requireMethod('POST');
$user = requireAuth();
$input = getJsonInput();
$missing = validateRequired($input, ['patientId']);
if ($missing) errorResponse('Missing required fields', 400, ['missing_fields' => $missing]);
$patientId = (int) $input['patientId'];
requirePatientScope($user, $patientId);
try {
    $db = Database::getInstance();
    $db->beginTransaction();
    requirePermission('admit_patient');
    $reason = trim((string) ($input['diagnosis'] ?? $input['admissionReason'] ?? ''));
    if ($reason === '') throw new InvalidArgumentException('Admission reason is required.');
    $patientStmt = $db->prepare('SELECT id FROM patients WHERE id=:id');
    $patientStmt->execute([':id' => $patientId]);
    if (!$patientStmt->fetch()) errorResponse('Patient not found.', 404);

    $activeStmt = $db->prepare("
        SELECT id FROM admissions
        WHERE patient_id=:patient_id
          AND status NOT IN ('discharged','cancelled')
        LIMIT 1
    ");
    $activeStmt->execute([':patient_id' => $patientId]);
    if ($activeStmt->fetch()) throw new InvalidArgumentException('This patient already has an active admission.');

    $bedNumber = trim((string) ($input['bedNumber'] ?? $input['bed_number'] ?? ''));
    $bedId = (int) ($input['bedId'] ?? $input['bed_id'] ?? 0);
    if ($bedId > 0) {
        $bedStmt = $db->prepare('SELECT * FROM beds WHERE id=:id FOR UPDATE');
        $bedStmt->execute([':id' => $bedId]);
        $bed = $bedStmt->fetch();
        if (!$bed) throw new InvalidArgumentException('Selected bed was not found.');
        if (strtolower((string) $bed['status']) !== 'available') {
            throw new InvalidArgumentException('Selected bed is not available.');
        }
        $bedNumber = (string) $bed['bed_number'];
    }
    $admittingDoctorInput = $input['admittingDoctorProfileId']
        ?? $input['doctor_profile_id']
        ?? $input['admittingDoctor']
        ?? $input['admitting_doctor']
        ?? 0;
    $admittingDoctor = (int) $admittingDoctorInput;
    $canonicalAdmittingDoctorId = null;
    if (isset($input['admittingDoctorProfileId']) || isset($input['doctor_profile_id'])) {
        $profile = requireDoctorAction($db, $user, [
            'doctor_profile_id' => $admittingDoctorInput,
        ]);
        $canonicalAdmittingDoctorId = (int) $profile['id'];
        $admittingDoctor = resolveLegacyUserIdForDoctorProfile($db, $canonicalAdmittingDoctorId) ?? 0;
    }
    if ($admittingDoctor > 0) {
        $doctorStmt = $db->prepare("SELECT id FROM users WHERE id=:id AND is_active=1");
        $doctorStmt->execute([':id' => $admittingDoctor]);
        if (!$doctorStmt->fetch()) {
            throw new InvalidArgumentException('The selected consultant is not active.');
        }
        if (!isset($input['admittingDoctorProfileId']) && !isset($input['doctor_profile_id'])
            && doctorIdentityProfileColumnExists($db)
            && !resolveDoctorProfileForUser($db, $admittingDoctor)) {
            throw new InvalidArgumentException(
                'The selected consultant is not linked to a unique active doctor profile.'
            );
        }
    }
    $stmt = $db->prepare('INSERT INTO admissions (patient_id, admission_date, ward, bed_number, department, admitting_doctor, diagnosis_at_admission, status, created_by) VALUES (:patient_id, :admission_date, :ward, :bed_number, :department, :admitting_doctor, :diagnosis, :status, :created_by)');
    $stmt->execute([
        ':patient_id' => $patientId,
        ':admission_date' => $input['admissionDate'] ?? date('Y-m-d H:i:s'),
        ':ward' => $input['ward'] ?? null,
        ':bed_number' => $bedNumber ?: null,
        ':department' => $input['department'] ?? null,
        ':admitting_doctor' => $admittingDoctor ?: null,
        ':diagnosis' => $reason,
        ':status' => 'admitted',
        ':created_by' => $user['id'],
    ]);
    $admissionId = (int)$db->lastInsertId();
    $responsibleProfile = null;
    if ($admittingDoctor > 0) {
        $responsibleProfile = resolveDoctorProfileForUser($db, $admittingDoctor);
    } else {
        $responsibleProfile = null;
    }
    if ($canonicalAdmittingDoctorId !== null) {
        $responsibleProfile = resolveDoctorProfile($db, $canonicalAdmittingDoctorId);
    }
    if ($responsibleProfile
        && doctorIdentityTableColumnExists($db, 'admissions', 'responsible_doctor_profile_id')) {
        $db->prepare(
            'UPDATE admissions SET responsible_doctor_profile_id=:doctor_profile_id WHERE id=:id'
        )->execute([
            ':doctor_profile_id' => (int) $responsibleProfile['id'],
            ':id' => $admissionId,
        ]);
    }
    if ($bedId > 0) {
        $db->prepare("
            UPDATE beds
            SET current_patient_id=:patient_id, status='occupied', updated_at=NOW()
            WHERE id=:bed_id
        ")->execute([':patient_id' => $patientId, ':bed_id' => $bedId]);
    }
    if ($admittingDoctor > 0) {
        $assignmentCheck = $db->prepare("SELECT id FROM patient_consultants WHERE patient_id=:patient_id AND consultant_id=:consultant_id LIMIT 1");
        $assignmentCheck->execute([':patient_id' => $patientId, ':consultant_id' => $admittingDoctor]);
        $assignment = $assignmentCheck->fetch();
        if ($assignment) {
            $db->prepare("UPDATE patient_consultants SET is_active=1, assigned_at=COALESCE(assigned_at,NOW()) WHERE id=:id")
                ->execute([':id' => (int)$assignment['id']]);
        } else {
            $db->prepare("INSERT INTO patient_consultants (patient_id, consultant_id, is_active, assigned_at) VALUES (:patient_id,:consultant_id,1,NOW())")
                ->execute([':patient_id' => $patientId, ':consultant_id' => $admittingDoctor]);
        }
    }
    $fetchStmt = $db->prepare('SELECT a.*, u.full_name as doctor_name, p.full_name as patient_name FROM admissions a LEFT JOIN users u ON a.admitting_doctor = u.id LEFT JOIN patients p ON a.patient_id = p.id WHERE a.id = :id');
    $fetchStmt->execute([':id' => $admissionId]);
    $admission = $fetchStmt->fetch();
    // Update patient type
    $db->prepare("UPDATE patients SET patient_type = 'admitted' WHERE id = :id")->execute([':id' => $patientId]);
    $db->commit();
    logAudit($user['id'], $patientId, 'create', 'admission', $admissionId, null, $admission);
    successResponse($admission, 'Patient admitted successfully');
} catch (\InvalidArgumentException $e) {
    if (isset($db) && $db->inTransaction()) $db->rollBack();
    errorResponse($e->getMessage(), 409);
} catch (\Throwable $e) {
    if (isset($db) && $db->inTransaction()) $db->rollBack();
    error_log('Create admission error: ' . $e->getMessage());
    errorResponse('Failed to admit patient', 500);
}
