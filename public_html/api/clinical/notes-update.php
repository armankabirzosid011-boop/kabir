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
try {
    $db=Database::getInstance();
    $db->beginTransaction();
    $get=$db->prepare('SELECT * FROM clinical_notes WHERE id=:id');
    $get->execute([':id'=>$id]);
    $existing=$get->fetch();
    if(!$existing) throw new InvalidArgumentException('Clinical note not found.');
    requirePatientScope($user,(int)$existing['patient_id'],'edit_visit');
    if(!empty($existing['deleted_at'])) throw new InvalidArgumentException('Deleted clinical notes cannot be edited.');
    if(in_array((string)$existing['state'],['finalized','quick_review'],true)) throw new InvalidArgumentException('Finalized clinical notes cannot be edited.');
    $state=trim((string)($input['state']??$existing['state']??'none'));
    $role=(string)($user['role']??'');
    if($role==='intern_doctor' && (int)$existing['created_by']!=(int)$user['id']) throw new InvalidArgumentException('Interns may only edit their own drafts.');
    if($role==='intern_doctor' && !in_array($state,['none','intern_draft'],true)) throw new InvalidArgumentException('Interns cannot finalize or review progress notes.');
    $allowedStates=['none','intern_draft','mo_reviewed','finalized','quick_review'];
    if(!in_array($state,$allowedStates,true)) throw new InvalidArgumentException('Invalid note state.');
    if(in_array($state,['finalized','quick_review'],true) && !hasPermission($user,'finalize_diagnosis') && !hasPermission($user,'approve_prescription')) {
        throw new InvalidArgumentException('You do not have permission to finalize clinical notes.');
    }
    $finalized=in_array($state,['finalized','quick_review'],true);
    $stmt=$db->prepare("
        UPDATE clinical_notes SET
            subjective=:subjective, objective=:objective, assessment=:assessment, plan=:plan,
            additional_notes=:additional_notes, state=:state, updated_at=NOW(),
            finalized_at=:finalized_at, finalized_by=:finalized_by
        WHERE id=:id
    ");
    $stmt->execute([
        ':subjective'=>$input['subjective']??$existing['subjective'],
        ':objective'=>$input['objective']??$existing['objective'],
        ':assessment'=>$input['assessment']??$existing['assessment'],
        ':plan'=>$input['plan']??$existing['plan'],
        ':additional_notes'=>$input['additional_notes']??$existing['additional_notes'],
        ':state'=>$state,
        ':finalized_at'=>$finalized?(string)($existing['finalized_at']??date('Y-m-d H:i:s')):null,
        ':finalized_by'=>$finalized?(int)$user['id']:null,
        ':id'=>$id,
    ]);
    $db->commit();
    logAudit((int)$user['id'],(int)$existing['patient_id'],'update','clinical_note',$id,$existing);
    successResponse(['id'=>$id,'status'=>$state],'Clinical note updated');
} catch(InvalidArgumentException $e) {
    if(isset($db)&&$db->inTransaction())$db->rollBack();
    errorResponse($e->getMessage(),422);
} catch(Throwable $e) {
    if(isset($db)&&$db->inTransaction())$db->rollBack();
    error_log('Update clinical note error: '.$e->getMessage());
    errorResponse('Unable to update clinical note.',500);
}
