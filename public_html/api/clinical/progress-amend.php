<?php
require_once __DIR__ . '/../database.php';
require_once __DIR__ . '/../helpers.php';
require_once __DIR__ . '/../auth/middleware.php';
handleCors();
requireMethod('POST');
$user=requireAuth();
$input=getJsonInput();
$id=(int)($input['id']??0);
$reason=trim((string)($input['reason']??''));
if($id<1) errorResponse('Note ID is required.',422);
if($reason==='') errorResponse('Amendment reason is required.',422);
if(!hasPermission($user,'finalize_diagnosis')&&!hasPermission($user,'edit_visit')) errorResponse('You do not have permission to amend clinical notes.',403);
try {
    $db=Database::getInstance();
    $db->beginTransaction();
    $get=$db->prepare('SELECT * FROM clinical_notes WHERE id=:id');
    $get->execute([':id'=>$id]);
    $original=$get->fetch();
    if(!$original) throw new InvalidArgumentException('Clinical note not found.');
    requirePatientScope($user,(int)$original['patient_id'],'edit_visit');
    if(!in_array((string)$original['state'],['finalized','quick_review'],true)) throw new InvalidArgumentException('Only finalized notes can be amended.');
    $db->prepare("UPDATE clinical_notes SET state='amended',amended_at=NOW(),amendment_reason=:reason,updated_at=NOW() WHERE id=:id")
        ->execute([':reason'=>$reason,':id'=>$id]);
    $db->prepare("
        INSERT INTO clinical_notes
            (patient_id,visit_id,admission_id,note_type,note_date,state,subjective,objective,assessment,plan,additional_notes,
             created_by,author_role,patient_visible,original_note_id,amended_at,amendment_reason)
        SELECT patient_id,visit_id,admission_id,note_type,note_date,'finalized',:subjective,:objective,:assessment,:plan,:additional_notes,
               :actor,:author_role,patient_visible,:original_note_id,NOW(),:reason
        FROM clinical_notes WHERE id=:old_id
    ")->execute([
        ':subjective'=>$input['subjective']??$original['subjective'],':objective'=>$input['objective']??$original['objective'],
        ':assessment'=>$input['assessment']??$original['assessment'],':plan'=>$input['plan']??$original['plan'],
        ':additional_notes'=>$input['additional_notes']??$original['additional_notes'],':actor'=>(int)$user['id'],
        ':author_role'=>(string)$user['role'],':original_note_id'=>$id,':reason'=>$reason,':old_id'=>$id,
    ]);
    $newId=(int)$db->lastInsertId();
    $db->prepare("UPDATE clinical_notes SET state='finalized',finalized_at=NOW(),finalized_by=:actor,signed_by=:actor,signed_at=NOW(),updated_at=NOW() WHERE id=:id")
        ->execute([':actor'=>(int)$user['id'],':id'=>$newId]);
    $db->commit();
    logAudit((int)$user['id'],(int)$original['patient_id'],'progress_note_amended','clinical_note',$newId,(int)$id,['reason'=>$reason]);
    successResponse(['id'=>$newId,'supersedes_id'=>$id,'state'=>'finalized'],'Clinical note amended');
} catch(InvalidArgumentException $e) {
    if(isset($db)&&$db->inTransaction())$db->rollBack();
    errorResponse($e->getMessage(),422);
} catch(Throwable $e) {
    if(isset($db)&&$db->inTransaction())$db->rollBack();
    error_log('Progress amend error: '.$e->getMessage());
    errorResponse('Unable to amend progress note.',500);
}
