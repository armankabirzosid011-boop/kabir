<?php
require_once __DIR__ . '/../database.php';
require_once __DIR__ . '/../helpers.php';
require_once __DIR__ . '/../auth/middleware.php';
handleCors();
requireMethod('POST');
$user=requireAuth();
$input=getJsonInput();
$id=(int)($input['id']??0);
if($id<1) errorResponse('Note ID is required.',422);
if(!hasPermission($user,'finalize_diagnosis')&&!hasPermission($user,'approve_prescription')) errorResponse('You do not have permission to finalize clinical notes.',403);
try {
    $db=Database::getInstance();
    $db->beginTransaction();
    $get=$db->prepare('SELECT * FROM clinical_notes WHERE id=:id');
    $get->execute([':id'=>$id]);
    $note=$get->fetch();
    if(!$note) throw new InvalidArgumentException('Clinical note not found.');
    requirePatientScope($user,(int)$note['patient_id'],'finalize_diagnosis');
    if(in_array((string)$note['state'],['finalized','quick_review'],true)) throw new InvalidArgumentException('Clinical note is already finalized.');
    if(!empty($note['deleted_at'])) throw new InvalidArgumentException('Deleted notes cannot be finalized.');
    $state=strtolower(trim((string)($input['state']??'finalized')));
    if(!in_array($state,['finalized','quick_review'],true)) throw new InvalidArgumentException('Invalid finalized state.');
    $now=date('Y-m-d H:i:s');
    $db->prepare("UPDATE clinical_notes SET state=:state,finalized_at=:now,finalized_by=:actor,signed_by=:actor,signed_at=:now,patient_visible=:visible,updated_at=NOW() WHERE id=:id")
        ->execute([':state'=>$state,':now'=>$now,':actor'=>(int)$user['id'],':visible'=>filter_var($input['patient_visible']??false,FILTER_VALIDATE_BOOLEAN)?1:0,':id'=>$id]);
    $versionStmt=$db->prepare('SELECT COALESCE(MAX(version),0)+1 FROM clinical_note_revisions WHERE clinical_note_id=:id');
    $versionStmt->execute([':id'=>$id]);
    $version=(int)$versionStmt->fetchColumn();
    $db->prepare("INSERT INTO clinical_note_revisions (clinical_note_id,version,actor_user_id,author_role,note_type,state,subjective,objective,assessment,plan,additional_notes,change_reason)
        VALUES (:id,:version,:actor,:author_role,:note_type,:state,:subjective,:objective,:assessment,:plan,:additional_notes,'Clinical note finalized')")
        ->execute([':id'=>$id,':version'=>$version,':actor'=>(int)$user['id'],':author_role'=>(string)$user['role'],':note_type'=>$note['note_type'],
            ':state'=>$state,':subjective'=>$note['subjective'],':objective'=>$note['objective'],':assessment'=>$note['assessment'],':plan'=>$note['plan'],':additional_notes'=>$note['additional_notes']]);
    $db->commit();
    logAudit((int)$user['id'],(int)$note['patient_id'],'progress_note_finalized','clinical_note',$id,$note,['state'=>$state]);
    successResponse(['id'=>$id,'state'=>$state],'Clinical note finalized');
} catch(InvalidArgumentException $e) {
    if(isset($db)&&$db->inTransaction())$db->rollBack();
    errorResponse($e->getMessage(),422);
} catch(Throwable $e) {
    if(isset($db)&&$db->inTransaction())$db->rollBack();
    error_log('Progress finalize error: '.$e->getMessage());
    errorResponse('Unable to finalize progress note.',500);
}
