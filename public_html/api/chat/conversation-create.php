<?php
require_once __DIR__ . '/../database.php';
require_once __DIR__ . '/../helpers.php';
require_once __DIR__ . '/../auth/middleware.php';
handleCors();
requireMethod('POST');
$user = requireAuth();
$input = getJsonInput();
$subject = mb_substr(trim((string)($input['subject'] ?? 'Patient conversation')),0,255);
$staffId = (int)($input['assigned_staff_id'] ?? 0);

try {
    $db = Database::getInstance();
    $db->beginTransaction();
    if (($user['session_type'] ?? '') === 'patient') {
        $patientId = (int)($user['patient_id'] ?? 0);
        if ($patientId < 1) errorResponse('Patient identity is required.',403);
    } else {
        requirePermission('manage_patient_records');
        $patientId = (int)($input['patient_id'] ?? 0);
        if ($patientId < 1) throw new InvalidArgumentException('Patient ID is required.');
        requirePatientScope($user,$patientId);
    }
    $patientCheck = $db->prepare('SELECT id FROM patients WHERE id=:id');
    $patientCheck->execute([':id'=>$patientId]);
    if (!$patientCheck->fetch()) throw new InvalidArgumentException('Patient not found.');

    if ($staffId > 0) {
        $staffCheck = $db->prepare("SELECT id FROM users WHERE id=:id AND is_active=1");
        $staffCheck->execute([':id'=>$staffId]);
        if (!$staffCheck->fetch()) throw new InvalidArgumentException('Assigned staff is not available.');
        $assignment = $db->prepare('SELECT 1 FROM patient_consultants WHERE patient_id=:patient_id AND consultant_id=:staff_id AND is_active=1');
        $assignment->execute([':patient_id'=>$patientId, ':staff_id'=>$staffId]);
        if (!hasPermission($user,'view_all_patients') && !hasPermission($user,'view_patients') && !$assignment->fetchColumn()) {
            throw new InvalidArgumentException('The selected staff member is not authorized for this patient.');
        }
    }

    $existing = $db->prepare("
        SELECT id FROM chat_conversations
        WHERE patient_id=:patient_id AND status='open'
          AND (:staff_id=0 OR assigned_staff_id=:staff_id)
        ORDER BY created_at DESC LIMIT 1
    ");
    $existing->execute([':patient_id'=>$patientId, ':staff_id'=>$staffId]);
    if ($row = $existing->fetch()) {
        $db->commit();
        successResponse(['id'=>(int)$row['id'],'duplicate_reused'=>true],'Existing conversation reused');
    }

    $createdBy = ($user['session_type'] ?? '') === 'patient' ? null : (int)$user['id'];
    $insert = $db->prepare("
        INSERT INTO chat_conversations
            (patient_id,conversation_type,subject,status,created_by,assigned_staff_id)
        VALUES (:patient_id,'patient_support',:subject,'open',:created_by,:assigned_staff_id)
    ");
    $insert->execute([
        ':patient_id'=>$patientId, ':subject'=>$subject,
        ':created_by'=>$createdBy, ':assigned_staff_id'=>$staffId ?: null,
    ]);
    $conversationId = (int)$db->lastInsertId();

    $participant = $db->prepare("
        INSERT INTO chat_participants (conversation_id,patient_id,participant_type)
        VALUES (:conversation_id,:patient_id,'patient')
    ");
    $participant->execute([':conversation_id'=>$conversationId,':patient_id'=>$patientId]);

    if ($staffId > 0) {
        $participant = $db->prepare("
            INSERT INTO chat_participants (conversation_id,user_id,participant_type)
            VALUES (:conversation_id,:user_id,'staff')
        ");
        $participant->execute([':conversation_id'=>$conversationId,':user_id'=>$staffId]);
    }
    logAudit((int)($user['id'] ?? 0),$patientId,'chat_conversation_created','chat_conversation',$conversationId);
    $db->commit();
    successResponse(['id'=>$conversationId],'Conversation created');
} catch (InvalidArgumentException $e) {
    if (isset($db)&&$db->inTransaction()) $db->rollBack();
    errorResponse($e->getMessage(),422);
} catch (Throwable $e) {
    if (isset($db)&&$db->inTransaction()) $db->rollBack();
    error_log('Chat conversation create error: '.$e->getMessage());
    errorResponse('Unable to create conversation.',500);
}
