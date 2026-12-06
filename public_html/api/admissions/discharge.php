<?php
/**
 * Discharge Patient API
 * POST /api/admissions/discharge.php
 */
require_once __DIR__ . '/../database.php';
require_once __DIR__ . '/../helpers.php';
require_once __DIR__ . '/../auth/middleware.php';
handleCors();
requireMethod('POST');
$user = requireAuth();
$input = getJsonInput();
$id = (int)($input['id'] ?? null);
if (!$id) errorResponse('Admission ID is required', 400);
try {
    $db = Database::getInstance();
    $db->beginTransaction();
    $stmt = $db->prepare('SELECT * FROM admissions WHERE id = :id FOR UPDATE');
    $stmt->execute([':id' => $id]);
    $admission = $stmt->fetch();
    if (!$admission) errorResponse('Admission not found', 404);
    requirePatientScope($user, (int) $admission['patient_id']);
    requirePermission('discharge_patient');
    $summaryTable = $db->prepare("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='discharge_summaries'");
    $summaryTable->execute();
    if ((int)$summaryTable->fetchColumn() > 0) {
        $summary = $db->prepare("SELECT status FROM discharge_summaries WHERE admission_id=:admission_id");
        $summary->execute([':admission_id'=>$id]);
        $summaryStatus = $summary->fetchColumn();
        if ($summaryStatus !== 'finalized') {
            throw new InvalidArgumentException('A finalized discharge summary is required before discharge.');
        }
    }
    if (($admission['status'] ?? '') === 'discharged') {
        throw new InvalidArgumentException('This admission is already discharged.');
    }
    $updateStmt = $db->prepare('UPDATE admissions SET discharge_date = :discharge_date, discharge_summary = :summary, status = :status, updated_at = NOW() WHERE id = :id');
    $updateStmt->execute([':discharge_date' => date('Y-m-d H:i:s'), ':summary' => $input['dischargeSummary'] ?? null, ':status' => 'discharged', ':id' => $id]);
    $db->prepare("UPDATE patients SET patient_type = 'outdoor' WHERE id = :id")->execute([':id' => $admission['patient_id']]);
    // Release only beds belonging to this admission/patient assignment.
    $bedNumber = trim((string) ($admission['bed_number'] ?? ''));
    if ($bedNumber !== '') {
        $db->prepare("UPDATE beds SET current_patient_id = NULL, status = 'cleaning', updated_at = NOW() WHERE bed_number = :bed_number AND current_patient_id = :pid")
            ->execute([':bed_number' => $bedNumber, ':pid' => (int)$admission['patient_id']]);
    } else {
        $db->prepare("UPDATE beds SET current_patient_id = NULL, status = 'cleaning', updated_at = NOW() WHERE current_patient_id = :pid")
            ->execute([':pid' => (int)$admission['patient_id']]);
    }
    $db->commit();
    logAudit($user['id'], $admission['patient_id'], 'update', 'admission', $id, $admission, null);
    successResponse(null, 'Patient discharged successfully');
} catch (\InvalidArgumentException $e) {
    if (isset($db) && $db->inTransaction()) $db->rollBack();
    errorResponse($e->getMessage(), 409);
} catch (\Throwable $e) {
    if (isset($db) && $db->inTransaction()) $db->rollBack();
    error_log('Discharge error: ' . $e->getMessage());
    errorResponse('Failed to discharge patient', 500);
}
