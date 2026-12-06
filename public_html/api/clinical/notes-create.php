<?php
require_once __DIR__ . '/../database.php';
require_once __DIR__ . '/../helpers.php';
require_once __DIR__ . '/../auth/middleware.php';
handleCors();
requireMethod('POST');
$user = requireAuth();
$input = getJsonInput();
$missing = validateRequired($input, ['patient_id', 'note_type']);
if ($missing) errorResponse('Missing required fields',400,['missing_fields'=>$missing]);
$patientId=(int)$input['patient_id'];
requirePatientScope($user,$patientId,'create_visit');

try {
    $db=Database::getInstance();
    $db->beginTransaction();
    $noteType=trim((string)$input['note_type']);
    $allowedTypes=['soap','daily_progress','Morning Round','Evening Round','Emergency Note','Night Round','Consultant Review','Nursing Note'];
    if(!in_array($noteType,$allowedTypes,true)) throw new InvalidArgumentException('Invalid clinical note type.');
    $noteDate=trim((string)($input['note_date']??date('Y-m-d')));
    if(!preg_match('/^\d{4}-\d{2}-\d{2}$/',$noteDate)) throw new InvalidArgumentException('Invalid note date.');
    $state=trim((string)($input['state']??'none'));
    $role=(string)($user['role']??'');
    $allowedStates=['none','intern_draft','mo_reviewed','finalized','quick_review'];
    if(!in_array($state,$allowedStates,true)) throw new InvalidArgumentException('Invalid note state.');
    if($role==='intern_doctor' && $state!== 'intern_draft' && $state!== 'none') throw new InvalidArgumentException('Interns may only create draft progress notes.');
    if(in_array($state,['finalized','quick_review'],true) && !hasPermission($user,'finalize_diagnosis') && !hasPermission($user,'approve_prescription')) {
        throw new InvalidArgumentException('You do not have permission to finalize clinical notes.');
    }
    $admissionId=(int)($input['admission_id']??$input['admissionId']??0) ?: null;
    if($admissionId) {
        $check=$db->prepare('SELECT patient_id FROM admissions WHERE id=:id');
        $check->execute([':id'=>$admissionId]);
        if((int)$check->fetchColumn()!==$patientId) throw new InvalidArgumentException('Admission does not belong to this patient.');
    }
    $existing=$db->prepare("SELECT id FROM clinical_notes WHERE patient_id=:patient_id AND note_date=:note_date AND note_type='daily_progress' AND deleted_at IS NULL");
    $existing->execute([':patient_id'=>$patientId,':note_date'=>$noteDate]);
    if($row=$existing->fetch()) {
        $existingId=(int)$row['id'];
        $rowCheck=$db->prepare('SELECT state FROM clinical_notes WHERE id=:id');
        $rowCheck->execute([':id'=>$existingId]);
        $existingState=(string)$rowCheck->fetchColumn();
        if(in_array($existingState,['finalized','quick_review'],true)) {
            throw new InvalidArgumentException('Finalized clinical notes cannot be edited.');
        }
        $update=$db->prepare("
            UPDATE clinical_notes SET
                visit_id=:visit_id, admission_id=:admission_id, state=:state,
                subjective=:subjective, objective=:objective, assessment=:assessment,
                plan=:plan, additional_notes=:additional_notes, updated_at=NOW()
            WHERE id=:id
        ");
        $update->execute([
            ':visit_id'=>isset($input['visit_id'])?(int)$input['visit_id']:null,
            ':admission_id'=>$admissionId,
            ':state'=>$state,
            ':subjective'=>$input['subjective']??null,
            ':objective'=>$input['objective']??null,
            ':assessment'=>$input['assessment']??null,
            ':plan'=>$input['plan']??null,
            ':additional_notes'=>$input['additional_notes']??null,
            ':id'=>$existingId,
        ]);
        $db->commit();
        logAudit((int)$user['id'],$patientId,'update','clinical_note',$existingId,null,['note_type'=>'daily_progress','note_date'=>$noteDate,'state'=>$state]);
        successResponse(['id'=>$existingId,'status'=>$state,'duplicate_reused'=>true],'Clinical note updated successfully');
    }

    $stmt=$db->prepare("
        INSERT INTO clinical_notes
            (patient_id,visit_id,admission_id,note_type,note_date,state,subjective,objective,assessment,plan,additional_notes,created_by,
             finalized_at,finalized_by)
        VALUES
            (:patient_id,:visit_id,:admission_id,:note_type,:note_date,:state,:subjective,:objective,:assessment,:plan,:additional_notes,:created_by,
             :finalized_at,:finalized_by)
    ");
    $finalized=in_array($state,['finalized','quick_review'],true);
    $stmt->execute([
        ':patient_id'=>$patientId,
        ':visit_id'=>isset($input['visit_id'])?(int)$input['visit_id']:null,
        ':admission_id'=>$admissionId,
        ':note_type'=>$noteType,
        ':note_date'=>$noteDate,
        ':state'=>$state,
        ':subjective'=>$input['subjective']??null,
        ':objective'=>$input['objective']??null,
        ':assessment'=>$input['assessment']??null,
        ':plan'=>$input['plan']??null,
        ':additional_notes'=>$input['additional_notes']??null,
        ':created_by'=>(int)$user['id'],
        ':finalized_at'=>$finalized?date('Y-m-d H:i:s'):null,
        ':finalized_by'=>$finalized?(int)$user['id']:null,
    ]);
    $noteId=(int)$db->lastInsertId();
    $db->commit();
    logAudit((int)$user['id'],$patientId,'create','clinical_note',$noteId,null,['note_type'=>$noteType,'note_date'=>$noteDate,'state'=>$state]);
    successResponse(['id'=>$noteId,'status'=>$state],'Clinical note created successfully');
} catch(InvalidArgumentException $e) {
    if(isset($db)&&$db->inTransaction())$db->rollBack();
    errorResponse($e->getMessage(),422);
} catch(Throwable $e) {
    if(isset($db)&&$db->inTransaction())$db->rollBack();
    error_log('Create clinical note error: '.$e->getMessage());
    errorResponse('Failed to create clinical note',500);
}
