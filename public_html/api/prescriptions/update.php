<?php
/**
 * Update Prescription API
 * 
 * POST /api/prescriptions/update.php
 * Accepts camelCase field names: id, patientId, visitId?, diagnosis, notes, medications[...]
 * Medications are fully replaced (delete all, re-insert).
 */

require_once __DIR__ . '/../database.php';
require_once __DIR__ . '/../helpers.php';
require_once __DIR__ . '/../auth/middleware.php';

handleCors();
requireMethod('POST');

$user = requireAuth();
$input = getJsonInput();

$id = (int)($input['id'] ?? 0);
if (!$id) errorResponse('Prescription ID is required', 400);

try {
    $db = Database::getInstance();
    
    // Fetch existing
    $stmt = $db->prepare('SELECT * FROM prescriptions WHERE id = :id');
    $stmt->execute([':id' => $id]);
    $existing = $stmt->fetch();
    if (!$existing) errorResponse('Prescription not found', 404);
    requirePatientScope($user, (int) $existing['patient_id']);
    if (isset($input['visitId']) && (int) $input['visitId'] > 0) {
        $visitStmt = $db->prepare('SELECT patient_id FROM visits WHERE id = :visit_id');
        $visitStmt->execute([':visit_id' => (int) $input['visitId']]);
        $visitRow = $visitStmt->fetch();
        if (!$visitRow || (int) $visitRow['patient_id'] !== (int) $existing['patient_id']) {
            errorResponse('Visit does not belong to the prescription patient.', 409);
        }
    }

    $status = (string) ($existing['status'] ?? 'issued');
    if (!in_array($status, ['draft', 'pending_approval', 'changes_requested'], true)) {
        errorResponse('Only draft or pending prescriptions may be edited.', 409);
    }
    $isOwner = (int) ($existing['draft_owner_user_id'] ?? $existing['created_by'] ?? 0) === (int) $user['id'];
    if (!$isOwner && !hasPermission($user, 'edit_prescription')) {
        errorResponse('You may only edit your own prescription draft.', 403);
    }
    
    $db->beginTransaction();
    $rawPrescriptionDate = $input['prescriptionDate'] ?? $existing['prescription_date'];
    if (is_numeric($rawPrescriptionDate)) {
        $timestamp = (float) $rawPrescriptionDate;
        if ($timestamp >= 100000000000000000) {
            $timestamp /= 1000000000;
        } elseif ($timestamp >= 100000000000) {
            $timestamp /= 1000;
        }
        $rawPrescriptionDate = date('Y-m-d', (int) round($timestamp));
    }
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $rawPrescriptionDate)) {
        $rawPrescriptionDate = (string) $existing['prescription_date'];
    }
    
    // Update prescription fields
    $stmt = $db->prepare('
        UPDATE prescriptions SET 
            visit_id = :visit_id,
            prescription_date = :prescription_date,
            diagnosis = :diagnosis,
            notes = :notes,
            advice = :advice,
            follow_up_date = :follow_up_date,
            clinical_notes = :clinical_notes,
            valid_until = :valid_until,
            updated_at = NOW()
        WHERE id = :id
    ');
    $stmt->execute([
        ':visit_id' => isset($input['visitId']) ? (int)$input['visitId'] : $existing['visit_id'],
        ':prescription_date' => $rawPrescriptionDate,
        ':diagnosis' => $input['diagnosis'] ?? $existing['diagnosis'],
        ':notes' => $input['notes'] ?? $existing['notes'],
        ':advice' => $input['advice'] ?? $existing['advice'] ?? null,
        ':follow_up_date' => $input['followUpDate'] ?? $existing['follow_up_date'] ?? null,
        ':clinical_notes' => $input['clinicalNotes'] ?? $existing['clinical_notes'] ?? null,
        ':valid_until' => $input['validUntil'] ?? $existing['valid_until'] ?? null,
        ':id' => $id,
    ]);
    
    // If medications provided, replace all
    if (isset($input['medications']) && is_array($input['medications'])) {
        // Delete old medications
        $db->prepare('DELETE FROM prescription_medications WHERE prescription_id = :pid')->execute([':pid' => $id]);
        
        // Insert new medications
        $medStmt = $db->prepare('
            INSERT INTO prescription_medications (
                prescription_id, name, dose, frequency, duration, instructions,
                drug_form, route, is_prn, prn_condition,
                iv_im_dose_format, loading_dose, maintenance_dose,
                infusion_rate, infusion_unit, sort_order,
                generic_name, strength, dose_unit, quantity, refill_count,
                timing_instructions, drug_name, is_controlled, dispensed_as,
                substituted_brand, titration_json, prescription_type
            ) VALUES (
                :prescription_id, :name, :dose, :frequency, :duration, :instructions,
                :drug_form, :route, :is_prn, :prn_condition,
                :iv_im_dose_format, :loading_dose, :maintenance_dose,
                :infusion_rate, :infusion_unit, :sort_order,
                :generic_name, :strength, :dose_unit, :quantity, :refill_count,
                :timing_instructions, :drug_name, :is_controlled, :dispensed_as,
                :substituted_brand, :titration_json, :prescription_type
            )
        ');
        
        foreach ($input['medications'] as $index => $med) {
            $name = trim((string) ($med['name'] ?? $med['drugName'] ?? ''));
            $dose = trim((string) ($med['dose'] ?? ''));
            $frequency = trim((string) ($med['frequency'] ?? ''));
            if ($name === '' || $dose === '' || $frequency === '') {
                throw new InvalidArgumentException('Medication name, dose and frequency are required');
            }
            $medStmt->execute([
                ':prescription_id' => $id,
                ':name' => $name,
                ':dose' => $dose,
                ':frequency' => $frequency,
                ':duration' => $med['duration'] ?? null,
                ':instructions' => $med['instructions'] ?? null,
                ':drug_form' => $med['drugForm'] ?? $med['drug_form'] ?? null,
                ':route' => $med['route'] ?? null,
                ':is_prn' => isset($med['isPrn']) ? (int)(filter_var($med['isPrn'], FILTER_VALIDATE_BOOLEAN)) : (isset($med['is_prn']) ? (int)$med['is_prn'] : 0),
                ':prn_condition' => $med['prnCondition'] ?? $med['prn_condition'] ?? null,
                ':iv_im_dose_format' => $med['ivImDoseFormat'] ?? $med['iv_im_dose_format'] ?? null,
                ':loading_dose' => $med['loadingDose'] ?? $med['loading_dose'] ?? null,
                ':maintenance_dose' => $med['maintenanceDose'] ?? $med['maintenance_dose'] ?? null,
                ':infusion_rate' => $med['infusionRate'] ?? $med['infusion_rate'] ?? null,
                ':infusion_unit' => $med['infusionUnit'] ?? $med['infusion_unit'] ?? null,
                ':sort_order' => $index,
                ':generic_name' => $med['genericName'] ?? $med['generic_name'] ?? null,
                ':strength' => $med['strength'] ?? null,
                ':dose_unit' => $med['doseUnit'] ?? $med['dose_unit'] ?? null,
                ':quantity' => $med['quantity'] ?? null,
                ':refill_count' => isset($med['refillCount']) ? (int) $med['refillCount'] : null,
                ':timing_instructions' => $med['timingInstructions'] ?? $med['timing_instructions'] ?? null,
                ':drug_name' => $med['drugName'] ?? null,
                ':is_controlled' => (int) filter_var($med['isControlled'] ?? false, FILTER_VALIDATE_BOOLEAN),
                ':dispensed_as' => $med['dispensedAs'] ?? null,
                ':substituted_brand' => $med['substitutedBrand'] ?? null,
                ':titration_json' => isset($med['titration']) ? json_encode($med['titration'], JSON_UNESCAPED_UNICODE) : null,
                ':prescription_type' => $med['prescriptionType'] ?? null,
            ]);
        }
    }
    
    $db->commit();
    
    logAudit($user['id'], $existing['patient_id'], 'update', 'prescription', $id, $existing);
    successResponse(null, 'Prescription updated successfully');
    
} catch (\InvalidArgumentException $e) {
    if (isset($db) && $db->inTransaction()) {
        $db->rollBack();
    }
    errorResponse($e->getMessage(), 400);
} catch (\Exception $e) {
    if (isset($db) && $db->inTransaction()) {
        $db->rollBack();
    }
    error_log('Update prescription error: ' . $e->getMessage());
    errorResponse('Failed to update prescription', 500);
}
