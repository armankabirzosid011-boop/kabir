<?php
require_once __DIR__ . '/../database.php';
require_once __DIR__ . '/../helpers.php';
require_once __DIR__ . '/../auth/middleware.php';
handleCors();
$user = requireAuth();
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
try {
    $db = Database::getInstance();
    if ($method === 'GET') {
        $patientId = (int) getParam('patient_id', 0);
        if (!$patientId) errorResponse('Patient ID is required.', 422);
        requirePatientReadScope($user, $patientId, 'view_patients');
        $stmt = $db->prepare("
            SELECT pr.*, u.full_name AS receiving_clinician_name
            FROM patient_referrals pr
            LEFT JOIN users u ON u.id=pr.receiving_user_id
            WHERE pr.patient_id=:id
            ORDER BY pr.referral_date DESC
        ");
        $stmt->execute([':id' => $patientId]);
        successResponse(['items' => $stmt->fetchAll()], 'Referrals loaded');
    }
    requireMethod('POST');
    requirePermission('create_referral');
    $input = getJsonInput();
    $patientId = (int) ($input['patient_id'] ?? 0);
    $reason = trim((string) ($input['referral_reason'] ?? ''));
    if (!$patientId || $reason === '') errorResponse('Patient and referral reason are required.', 422);
    requirePatientScope($user, $patientId);
    $idempotencyKey = trim((string) ($input['idempotency_key'] ?? ''));
    $db->beginTransaction();
    if ($idempotencyKey !== '') {
        $dup = $db->prepare("
            SELECT id FROM patient_referrals
            WHERE patient_id=:patient_id AND referring_user_id=:actor
              AND referral_reason=:reason AND created_at>=DATE_SUB(NOW(), INTERVAL 10 MINUTE)
            LIMIT 1
        ");
        $dup->execute([
            ':patient_id' => $patientId,
            ':actor' => (int) $user['id'],
            ':reason' => $reason,
        ]);
        if ($existing = $dup->fetch()) {
            $db->commit();
            successResponse(['id' => (int) $existing['id'], 'duplicate_reused' => true], 'Existing referral reused');
        }
    }
    $stmt = $db->prepare("
        INSERT INTO patient_referrals
            (patient_id, referring_user_id, referral_reason, receiving_user_id,
             receiving_facility, encounter_id, status)
        VALUES
            (:patient_id, :referring_user_id, :reason, :receiving_user_id,
             :receiving_facility, :encounter_id, 'pending')
    ");
    $stmt->execute([
        ':patient_id' => $patientId,
        ':referring_user_id' => (int) $user['id'],
        ':reason' => $reason,
        ':receiving_user_id' => (int) ($input['receiving_user_id'] ?? 0) ?: null,
        ':receiving_facility' => trim((string) ($input['receiving_facility'] ?? '')) ?: null,
        ':encounter_id' => (int) ($input['encounter_id'] ?? 0) ?: null,
    ]);
    $id = (int) $db->lastInsertId();
    logAudit((int) $user['id'], $patientId, 'patient_referral_created', 'referral', $id);
    $db->commit();
    successResponse(['id' => $id], 'Referral created');
} catch (Throwable $e) {
    if (isset($db) && $db->inTransaction()) $db->rollBack();
    error_log('Patient referral error: ' . $e->getMessage());
    errorResponse('Unable to process referral.', 500);
}
