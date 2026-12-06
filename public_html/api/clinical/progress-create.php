<?php
require_once __DIR__ . '/../database.php';
require_once __DIR__ . '/../helpers.php';
require_once __DIR__ . '/../auth/middleware.php';
handleCors();
requireMethod('POST');
$user=requireAuth();
$input=getJsonInput();
$patientId=(int)($input['patient_id']??0);
$noteType=trim((string)($input['note_type']??'soap'));
$requestedState=strtolower(trim((string)($input['state']??'draft')));
if($patientId<1) errorResponse('Patient ID is required.',422);
requirePatientScope($user,$patientId,'create_visit');
$role=(string)($user['role']??'');
if(!hasPermission($user,'create_visit')&&!hasPermission($user,'edit_visit')) errorResponse('You do not have permission to create progress notes.',403);
$allowedStates=['draft','intern_draft','mo_reviewed','finalized','quick_review'];
if(!in_array($requestedState,$allowedStates,true)) errorResponse('Invalid progress note state.',422);
if($role==='intern_doctor' && $requestedState!== 'intern_draft' && $requestedState!== 'draft') errorResponse('Interns may only save drafts.',403);
if(in_array($requestedState,['mo_reviewed','finalized','quick_review'],true) && $role==='intern_doctor') errorResponse('Interns cannot review or finalize notes.',403);
if(in_array($requestedState,['finalized','quick_review'],true) && !hasPermission($user,'finalize_diagnosis') && !hasPermission($user,'approve_prescription')) errorResponse('You do not have permission to finalize clinical notes.',403);

try {
    $db=Database::getInstance();
    $db->beginTransaction();
    $admissionId=(int)($input['admission_id']??0)?:null;
    if($admissionId) {
        $check=$db->prepare('SELECT patient_id,status FROM admissions WHERE id=:id');
        $check->execute([':id'=>$admissionId]);
        $admission=$check->fetch();
        if(!$admission||(int)$admission['patient_id']!==$patientId) throw new InvalidArgumentException('Admission does not belong to this patient.');
    }
    $noteDate=trim((string)($input['note_date']??date('Y-m-d')));
    if(!preg_match('/^\d{4}-\d{2}-\d{2}$/',$noteDate)) throw new InvalidArgumentException('Invalid note date.');
    $columns=$db->query("SHOW COLUMNS FROM clinical_notes")->fetchAll(PDO::FETCH_COLUMN);
    $finalized=in_array($requestedState,['finalized','quick_review'],true);
    $stmt=$db->prepare("
        INSERT INTO clinical_notes
            (patient_id,visit_id,admission_id,note_type,note_date,state,subjective,objective,assessment,plan,
             additional_notes,created_by,author_role,patient_visible,finalized_at,finalized_by,signed_by,signed_at)
        VALUES
            (:patient_id,:visit_id,:admission_id,:note_type,:note_date,:state,:subjective,:objective,:assessment,:plan,
             :additional_notes,:created_by,:author_role,:patient_visible,:finalized_at,:finalized_by,:signed_by,:signed_at)
    ");
    $stmt->execute([
        ':patient_id'=>$patientId,
        ':visit_id'=>(int)($input['visit_id']??0)?:null,
        ':admission_id'=>$admissionId,
        ':note_type'=>$noteType,
        ':note_date'=>$noteDate,
        ':state'=>$requestedState,
        ':subjective'=>$input['subjective']??null,
        ':objective'=>$input['objective']??null,
        ':assessment'=>$input['assessment']??null,
        ':plan'=>$input['plan']??null,
        ':additional_notes'=>$input['additional_notes']??null,
        ':created_by'=>(int)$user['id'],
        ':author_role'=>$role,
        ':patient_visible'=>filter_var($input['patient_visible']??false,FILTER_VALIDATE_BOOLEAN)?1:0,
        ':finalized_at'=>$finalized?date('Y-m-d H:i:s'):null,
        ':finalized_by'=>$finalized?(int)$user['id']:null,
        ':signed_by'=>$finalized?(int)$user['id']:null,
        ':signed_at'=>$finalized?date('Y-m-d H:i:s'):null,
    ]);
    $id=(int)$db->lastInsertId();
    $db->prepare("
        INSERT INTO clinical_note_revisions
            (clinical_note_id,version,actor_user_id,author_role,note_type,state,subjective,objective,assessment,plan,additional_notes,change_reason)
        VALUES (:note_id,1,:actor,:author_role,:note_type,:state,:subjective,:objective,:assessment,:plan,:additional_notes,'Initial creation')
    ")->execute([
        ':note_id'=>$id,':actor'=>(int)$user['id'],':author_role'=>$role,':note_type'=>$noteType,
        ':state'=>$requestedState,':subjective'=>$input['subjective']??null,':objective'=>$input['objective']??null,
        ':assessment'=>$input['assessment']??null,':plan'=>$input['plan']??null,':additional_notes'=>$input['additional_notes']??null,
    ]);
    logAudit((int)$user['id'],$patientId,'progress_note_created','clinical_note',$id,null,['state'=>$requestedState,'admission_id'=>$admissionId]);
    $db->commit();
    successResponse(['id'=>$id,'state'=>$requestedState],'Progress note created');
} catch(InvalidArgumentException $e) {
    if(isset($db)&&$db->inTransaction())$db->rollBack();
    errorResponse($e->getMessage(),422);
} catch(Throwable $e) {
    if(isset($db)&&$db->inTransaction())$db->rollBack();
    error_log('Progress create error: '.$e->getMessage());
    errorResponse('Unable to create progress note.',500);
}
