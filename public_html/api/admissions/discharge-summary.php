<?php
require_once __DIR__ . '/../database.php';
require_once __DIR__ . '/../helpers.php';
require_once __DIR__ . '/../auth/middleware.php';
handleCors();
$user = requireAuth();
$method = strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? 'GET'));

try {
    $db = Database::getInstance();
    if ($method === 'GET') {
        $admissionId=(int)getParam('admission_id',0);
        if($admissionId<1) errorResponse('Admission ID is required.',422);
        $admission=$db->prepare('SELECT patient_id,status FROM admissions WHERE id=:id');
        $admission->execute([':id'=>$admissionId]);
        $row=$admission->fetch();
        if(!$row) errorResponse('Admission not found.',404);
        requirePatientScope($user,(int)$row['patient_id']);
        $stmt=$db->prepare('SELECT ds.*,u.full_name AS finalized_by_name FROM discharge_summaries ds LEFT JOIN users u ON u.id=ds.finalized_by WHERE ds.admission_id=:admission_id');
        $stmt->execute([':admission_id'=>$admissionId]);
        $summary=$stmt->fetch();
        if(!$summary) successResponse(null,'No discharge summary');
        if(($user['session_type']??'')==='patient' && (string)$summary['status']!=='finalized') {
            errorResponse('This discharge summary is not available.',403);
        }
        $summary['discharge_medications']=json_decode((string)($summary['discharge_medications']??'{}'),true) ?: [];
        successResponse($summary,'Discharge summary loaded');
    }

    requireMethod('POST');
    requireCsrfToken();
    requirePermission('discharge_patient');
    $input=getJsonInput();
    $admissionId=(int)($input['admission_id']??0);
    $action=strtolower(trim((string)($input['action']??'draft')));
    if($admissionId<1) throw new InvalidArgumentException('Admission ID is required.');
    $db->beginTransaction();
    $admission=$db->prepare('SELECT * FROM admissions WHERE id=:id FOR UPDATE');
    $admission->execute([':id'=>$admissionId]);
    $admissionRow=$admission->fetch();
    if(!$admissionRow) throw new InvalidArgumentException('Admission not found.');
    requirePatientScope($user,(int)$admissionRow['patient_id']);
    $get=$db->prepare('SELECT * FROM discharge_summaries WHERE admission_id=:admission_id');
    $get->execute([':admission_id'=>$admissionId]);
    $existing=$get->fetch();

    if($action==='draft' || $action==='update') {
        $medications=$input['discharge_medications']??[];
        if(!is_array($medications)) throw new InvalidArgumentException('Invalid discharge medications.');
        $payload=[
            ':admission_id'=>$admissionId,
            ':patient_id'=>(int)$admissionRow['patient_id'],
            ':admitting_diagnosis'=>trim((string)($input['admitting_diagnosis']??'')) ?: null,
            ':final_diagnosis'=>trim((string)($input['final_diagnosis']??'')) ?: null,
            ':procedures_text'=>trim((string)($input['procedures_text']??'')) ?: null,
            ':hospital_course'=>trim((string)($input['hospital_course']??'')) ?: null,
            ':discharge_medications'=>json_encode($medications,JSON_UNESCAPED_UNICODE),
            ':advice_text'=>trim((string)($input['advice_text']??'')) ?: null,
            ':follow_up_date'=>trim((string)($input['follow_up_date']??'')) ?: null,
            ':discharge_date'=>trim((string)($input['discharge_date']??'')) ?: null,
        ];
        if($existing) {
            if((string)$existing['status']==='finalized') throw new InvalidArgumentException('Finalized discharge summaries cannot be edited.');
            $db->prepare("
                UPDATE discharge_summaries SET admitting_diagnosis=:admitting_diagnosis,
                    final_diagnosis=:final_diagnosis, procedures_text=:procedures_text,
                    hospital_course=:hospital_course, discharge_medications=:discharge_medications,
                    advice_text=:advice_text, follow_up_date=:follow_up_date,
                    discharge_date=:discharge_date, updated_at=NOW()
                WHERE admission_id=:admission_id
            ")->execute($payload);
            $id=(int)$existing['id'];
        } else {
            $db->prepare("
                INSERT INTO discharge_summaries
                    (admission_id,patient_id,status,admitting_diagnosis,final_diagnosis,procedures_text,
                     hospital_course,discharge_medications,advice_text,follow_up_date,discharge_date,created_by)
                VALUES
                    (:admission_id,:patient_id,'draft',:admitting_diagnosis,:final_diagnosis,:procedures_text,
                     :hospital_course,:discharge_medications,:advice_text,:follow_up_date,:discharge_date,:created_by)
            ")->execute($payload+[':created_by'=>(int)$user['id']]);
            $id=(int)$db->lastInsertId();
        }
        logAudit((int)$user['id'],(int)$admissionRow['patient_id'],'discharge_summary_draft','discharge_summary',$id);
        $db->commit();
        successResponse(['id'=>$id,'status'=>'draft'],'Discharge summary saved');
    }

    if($action==='finalize') {
        if(!$existing) throw new InvalidArgumentException('Create a discharge summary draft first.');
        if((string)$existing['status']==='finalized') throw new InvalidArgumentException('Discharge summary is already finalized.');
        $db->prepare("UPDATE discharge_summaries SET status='finalized',finalized_by=:finalized_by,finalized_at=NOW(),updated_at=NOW() WHERE id=:id")
            ->execute([':finalized_by'=>(int)$user['id'],':id'=>(int)$existing['id']]);
        logAudit((int)$user['id'],(int)$admissionRow['patient_id'],'discharge_summary_finalized','discharge_summary',(int)$existing['id']);
        $db->commit();
        successResponse(['id'=>(int)$existing['id'],'status'=>'finalized'],'Discharge summary finalized');
    }
    throw new InvalidArgumentException('Invalid discharge summary action.');
} catch(InvalidArgumentException $e) {
    if(isset($db)&&$db->inTransaction())$db->rollBack();
    errorResponse($e->getMessage(),422);
} catch(Throwable $e) {
    if(isset($db)&&$db->inTransaction())$db->rollBack();
    error_log('Discharge summary error: '.$e->getMessage());
    errorResponse('Unable to process discharge summary.',500);
}
