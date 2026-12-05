<?php
require_once __DIR__ . '/../database.php';
require_once __DIR__ . '/../helpers.php';
require_once __DIR__ . '/../auth/middleware.php';

handleCors();
requireMethod('POST');
$user = requireAuth();
requirePermission('manage_beds');
$input = getJsonInput();
$admissionId = (int) ($input['admissionId'] ?? $input['admission_id'] ?? 0);
$destinationBedId = (int) ($input['bedId'] ?? $input['destinationBedId'] ?? $input['destination_bed_id'] ?? 0);
if (!$admissionId || !$destinationBedId) errorResponse('Admission and destination bed are required.', 422);

try {
    $db = Database::getInstance();
    $db->beginTransaction();
    $admissionStmt = $db->prepare('SELECT * FROM admissions WHERE id=:id FOR UPDATE');
    $admissionStmt->execute([':id' => $admissionId]);
    $admission = $admissionStmt->fetch();
    if (!$admission) throw new InvalidArgumentException('Admission not found.');
    requirePatientScope($user, (int) $admission['patient_id']);
    if (($admission['status'] ?? '') === 'discharged') throw new InvalidArgumentException('A discharged patient cannot be transferred.');

    $destinationStmt = $db->prepare('SELECT * FROM beds WHERE id=:id FOR UPDATE');
    $destinationStmt->execute([':id' => $destinationBedId]);
    $destination = $destinationStmt->fetch();
    if (!$destination) throw new InvalidArgumentException('Destination bed not found.');
    if (strtolower((string) $destination['status']) !== 'available') {
        throw new InvalidArgumentException('Destination bed is not available.');
    }

    $sourceBedNumber = (string) ($admission['bed_number'] ?? '');
    $sourceBedId = null;
    if ($sourceBedNumber !== '') {
        $sourceStmt = $db->prepare('SELECT * FROM beds WHERE bed_number=:number FOR UPDATE');
        $sourceStmt->execute([':number' => $sourceBedNumber]);
        $source = $sourceStmt->fetch();
        if ($source) $sourceBedId = (int) $source['id'];
    }

    if ($sourceBedId === $destinationBedId) throw new InvalidArgumentException('Patient is already assigned to this bed.');

    if ($sourceBedId) {
        $db->prepare("
            UPDATE beds
            SET current_patient_id=NULL, status='cleaning', updated_at=NOW()
            WHERE id=:id
        ")->execute([':id' => $sourceBedId]);
    }
    $db->prepare("
        UPDATE beds
        SET current_patient_id=:patient_id, status='occupied', updated_at=NOW()
        WHERE id=:id
    ")->execute([
        ':patient_id' => (int) $admission['patient_id'],
        ':id' => $destinationBedId,
    ]);
    $db->prepare("
        UPDATE admissions
        SET bed_number=:bed_number, ward=:ward, updated_at=NOW()
        WHERE id=:id
    ")->execute([
        ':bed_number' => (string) $destination['bed_number'],
        ':ward' => $destination['ward'] ?? null,
        ':id' => $admissionId,
    ]);
    logAudit((int) $user['id'], (int) $admission['patient_id'], 'bed_transferred', 'admission', $admissionId, $admission, [
        'source_bed_id' => $sourceBedId,
        'destination_bed_id' => $destinationBedId,
        'destination_bed_number' => $destination['bed_number'],
    ]);
    $db->commit();
    successResponse(['admission_id' => $admissionId, 'bed_id' => $destinationBedId], 'Patient bed transferred successfully');
} catch (\InvalidArgumentException $e) {
    if (isset($db) && $db->inTransaction()) $db->rollBack();
    errorResponse($e->getMessage(), 409);
} catch (Throwable $e) {
    if (isset($db) && $db->inTransaction()) $db->rollBack();
    error_log('Bed transfer error: ' . $e->getMessage());
    errorResponse('Unable to transfer patient bed.', 500);
}
