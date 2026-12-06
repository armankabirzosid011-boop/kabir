<?php
require_once __DIR__ . '/../database.php';
require_once __DIR__ . '/../helpers.php';
require_once __DIR__ . '/../auth/middleware.php';
handleCors();
requireMethod('POST');
$user=requireAuth();
$input=getJsonInput();
$id=(int)($input['id']??0);
$requestedState=strtolower(trim((string)($input['state']??'')));
if($id<1) errorResponse('Note ID is required.',422);
try {
    $db=Database::getInstance();
    $db->beginTransaction();
    $get=$db->prepare('SELECT * FROM clinical_notes WHERE id=:id');
    $get->execute([':id'=>$id]);
    $note=$get->fetch();
    if(!$note) throw new InvalidArgumentException('Clinical note not found.');
    requirePatientScope($user,(int)$note['patient_id'],'edit_visit');
    if(!empty($note['deleted_at'])) throw new InvalidArgumentException('Deleted notes cannot be edited.');
    if(in_array((string)$note['state'],['finalized','quick_review','entered_in_error'],true)) throw new InvalidArgumentException('Finalized or corrected notes cannot be silently overwritten.');
    $role=(string)($user['role']??'');
    if($role==='intern_doctor' && (int)$note['created_by']!=(int)$user['id']) throw new InvalidArgumentException('Interns can only edit their own drafts.');
    if($requestedState!=='' && !in_array($requestedState,['draft','intern_draft','mo_reviewed'],true)) throw new InvalidArgumentException('Use the finalize or amend endpoint for completed notes.');
    $state=$requestedState!==''?$requestedState:(string)$note['state'];
    if($role==='intern_doctor' && !in_array($state,['draft','intern_draft'],true)) throw new InvalidArgumentException('Intern draft state is invalid.');
    if($state==='mo_reviewed' && $role==='intern_doctor') throw new InvalidArgumentException('Interns cannot mark a note MO reviewed.');
    $db->prepare("
        UPDATE clinical_notes SET subjective=:subjective,objective=:objective,assessment=:assessment,
            plan=:plan,additional_notes=:additional_notes,state=:state,updated_at=NOW()
        WHERE id=:id
    ")->execute([
        ':subjective'=>$input['subjective']??$note['subjective'],
        ':objective'=>$input['objective']??$note['objective'],
        ':assessment'=>$input['assessment']??$note['assessment'],
        ':plan'=>$input['plan']??$note['plan'],
        ':additional_notes'=>$input['additional_notes']??$note['additional_notes'],
        ':state'=>$state, ':id'=>$id,
    ]);
    $versionStmt=$db->prepare('SELECT COALESCE(MAX(version),0)+1 FROM clinical_note_revisions WHERE clinical_note_id=:id');
    $versionStmt->execute([':id'=>$id]);
    $version=(int)$versionStmt->fetchColumn();
    $db->prepare("
        INSERT INTO clinical_note_revisions
            (clinical_note_id,version,actor_user_id,author_role,note_type,state,subjective,objective,assessment,plan,additional_notes,change_reason)
        VALUES (:id,:version,:actor,:author_role,:note_type,:state,:subjective,:objective,:assessment,:plan,:additional_notes,:reason)
    ")->execute([
        ':id'=>$id,':version'=>$version,':actor'=>(int)$user['id'],':author_role'=>$role,
        ':note_type'=>$note['note_type'],':state'=>$state,
        ':subjective'=>$input['subjective']??$note['subjective'],':objective'=>$input['objective']??$note['objective'],
        ':assessment'=>$input['assessment']??$note['assessment'],':plan'=>$input['plan']??$note['plan'],
        ':additional_notes'=>$input['additional_notes']??$note['additional_notes'],
        ':reason'=>trim((string)($input['change_reason']??'Draft updated')),
    ]);
    $db->commit();
    logAudit((int)$user['id'],(int)$note['patient_id'],'progress_note_updated','clinical_note',$id,$note);
    successResponse(['id'=>$id,'state'=>$state],'Progress note updated');
} catch(InvalidArgumentException $e) {
    if(isset($db)&&$db->inTransaction())$db->rollBack();
    errorResponse($e->getMessage(),422);
} catch(Throwable $e) {
    if(isset($db)&&$db->inTransaction())$db->rollBack();
    error_log('Progress update error: '.$e->getMessage());
    errorResponse('Unable to update progress note.',500);
}
