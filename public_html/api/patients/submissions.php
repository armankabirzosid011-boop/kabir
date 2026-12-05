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
        if (($user['session_type'] ?? '') === 'patient') {
            if ((int) ($user['patient_id'] ?? 0) !== $patientId) errorResponse('Access denied.', 403);
        } else {
            requirePatientReadScope($user, $patientId, 'manage_patient_records');
        }
        $stmt = $db->prepare("
            SELECT id, patient_id, submission_type, submission_data, status,
                   reviewed_by_user_id, reviewed_at, reviewer_note, created_at, updated_at
            FROM patient_health_submissions
            WHERE patient_id=:patient_id
            ORDER BY created_at DESC
        ");
        $stmt->execute([':patient_id' => $patientId]);
        $items = $stmt->fetchAll();
        foreach ($items as &$item) {
            $item['submission_data'] = json_decode($item['submission_data'] ?? '{}', true) ?: [];
        }
        successResponse(['items' => $items], 'Health submissions loaded');
    }

    requireMethod('POST');
    $input = getJsonInput();
    $action = strtolower(trim((string) ($input['action'] ?? 'submit')));
    $db->beginTransaction();
    if ($action === 'submit') {
        if (($user['session_type'] ?? '') !== 'patient') {
            requirePermission('manage_patient_records');
        }
        $patientId = (int) ($user['patient_id'] ?? $input['patient_id'] ?? 0);
        if (!$patientId) throw new InvalidArgumentException('Patient identity is required.');
        $type = trim((string) ($input['submission_type'] ?? 'health_update'));
        $data = $input['submission_data'] ?? null;
        if (!is_array($data) || empty($data)) throw new InvalidArgumentException('Submission data is required.');
        $stmt = $db->prepare("
            INSERT INTO patient_health_submissions
                (patient_id, submitted_by_user_id, submission_type, submission_data, status)
            VALUES (:patient_id, :submitted_by, :type, :data, 'pending')
        ");
        $stmt->execute([
            ':patient_id' => $patientId,
            ':submitted_by' => (int) ($user['id'] ?? 0) ?: null,
            ':type' => $type,
            ':data' => json_encode($data, JSON_UNESCAPED_UNICODE),
        ]);
        $id = (int) $db->lastInsertId();
        logAudit((int) ($user['id'] ?? 0) ?: null, $patientId, 'patient_health_submission_created', 'patient_submission', $id);
    } else {
        requirePermission('manage_patient_records');
        $submissionId = (int) ($input['submission_id'] ?? 0);
        $status = strtolower(trim((string) ($input['status'] ?? '')));
        if (!in_array($status, ['approved', 'rejected', 'clarification_required', 'under_review'], true)) {
            throw new InvalidArgumentException('Invalid submission review status.');
        }
        $stmt = $db->prepare('SELECT * FROM patient_health_submissions WHERE id=:id');
        $stmt->execute([':id' => $submissionId]);
        $submission = $stmt->fetch();
        if (!$submission) throw new InvalidArgumentException('Submission not found.');
        $db->prepare("
            UPDATE patient_health_submissions
            SET status=:status, reviewed_by_user_id=:reviewer, reviewed_at=NOW(),
                reviewer_note=:note, updated_at=NOW()
            WHERE id=:id
        ")->execute([
            ':status' => $status,
            ':reviewer' => (int) $user['id'],
            ':note' => trim((string) ($input['reviewer_note'] ?? '')) ?: null,
            ':id' => $submissionId,
        ]);
        logAudit((int) $user['id'], (int) $submission['patient_id'], 'patient_health_submission_reviewed', 'patient_submission', $submissionId, null, ['status' => $status]);
        $id = $submissionId;
    }
    $db->commit();
    successResponse(['id' => $id, 'status' => $action === 'submit' ? 'pending' : $status], 'Health submission updated');
} catch (\InvalidArgumentException $e) {
    if (isset($db) && $db->inTransaction()) $db->rollBack();
    errorResponse($e->getMessage(), 422);
} catch (Throwable $e) {
    if (isset($db) && $db->inTransaction()) $db->rollBack();
    error_log('Patient health submissions error: ' . $e->getMessage());
    errorResponse('Unable to process health submission.', 500);
}
