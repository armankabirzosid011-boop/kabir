<?php
require_once __DIR__ . '/../database.php';
require_once __DIR__ . '/../helpers.php';
require_once __DIR__ . '/../auth/middleware.php';
handleCors();
$user=requireAuth();
$method=strtoupper((string)($_SERVER['REQUEST_METHOD']??'GET'));

function handoverPatientScope(array $user,int $patientId):void {
    requirePatientScope($user,$patientId);
}

try {
    $db=Database::getInstance();
    if($method==='GET') {
        $patientId=(int)getParam('patient_id',0);
        if($patientId<1) errorResponse('Patient ID is required.',422);
        handoverPatientScope($user,$patientId);
        $stmt=$db->prepare("
            SELECT h.*, u.full_name AS given_by_name, t.full_name AS taken_by_name
            FROM patient_handovers h
            LEFT JOIN users u ON u.id=h.given_by_user_id
            LEFT JOIN users t ON t.id=h.taken_by_user_id
            WHERE h.patient_id=:patient_id
            ORDER BY h.created_at DESC
            LIMIT 100
        ");
        $stmt->execute([':patient_id'=>$patientId]);
        $items=$stmt->fetchAll();
        foreach($items as &$item) {
            $item['content']=json_decode((string)($item['content_json']??'{}'),true) ?: [];
            $taskStmt=$db->prepare('SELECT * FROM patient_handover_tasks WHERE handover_id=:handover_id ORDER BY created_at ASC');
            $taskStmt->execute([':handover_id'=>(int)$item['id']]);
            $item['tasks']=$taskStmt->fetchAll();
        }
        successResponse(['items'=>$items],'Handover records loaded');
    }

    requireMethod('POST');
    requireCsrfToken();
    $input=getJsonInput();
    $action=strtolower(trim((string)($input['action']??'save')));
    $patientId=(int)($input['patient_id']??0);
    $admissionId=(int)($input['admission_id']??0)?:null;
    if($patientId<1) throw new InvalidArgumentException('Patient ID is required.');
    handoverPatientScope($user,$patientId);
    if(!hasPermission($user,'create_handover')&&!hasPermission($user,'edit_visit')&&!hasPermission($user,'manage_patient_records')) {
        errorResponse('You do not have permission to manage handovers.',403);
    }
    $db->beginTransaction();
    if($admissionId) {
        $admission=$db->prepare('SELECT patient_id,status FROM admissions WHERE id=:id');
        $admission->execute([':id'=>$admissionId]);
        $admissionRow=$admission->fetch();
        if(!$admissionRow||(int)$admissionRow['patient_id']!==$patientId) throw new InvalidArgumentException('Admission does not belong to this patient.');
    }
    $handoverId=(int)($input['id']??0);
    $existing=null;
    if($action==='comment') {
        if($handoverId<1) throw new InvalidArgumentException('Handover ID is required.');
        $comment=trim((string)($input['comment']??''));
        if($comment==='') throw new InvalidArgumentException('Comment is required.');
        if(!hasPermission($user,'create_handover')&&!hasPermission($user,'edit_visit')&&!hasPermission($user,'finalize_diagnosis')) throw new InvalidArgumentException('You do not have permission to comment.');
        $get=$db->prepare('SELECT * FROM patient_handovers WHERE id=:id');
        $get->execute([':id'=>$handoverId]);
        $existingCommentTarget=$get->fetch();
        if(!$existingCommentTarget) throw new InvalidArgumentException('Handover not found.');
        if((int)$existingCommentTarget['patient_id']!==$patientId) throw new InvalidArgumentException('Handover does not belong to this patient.');
        $content=json_decode((string)($existingCommentTarget['content_json']??'{}'),true) ?: [];
        $comments=$content['consultantComments']??[];
        if(!is_array($comments))$comments=[];
        $comments[]=[
            'id'=>'cc_'.bin2hex(random_bytes(8)),
            'comment'=>$comment,
            'commentBy'=>$user['full_name']??'Authorized staff',
            'commentByRole'=>(string)$user['role'],
            'commentAt'=>date('Y-m-d H:i:s'),
        ];
        $content['consultantComments']=$comments;
        $db->prepare("UPDATE patient_handovers SET content_json=:content_json,updated_at=NOW() WHERE id=:id")
            ->execute([':content_json'=>json_encode($content,JSON_UNESCAPED_UNICODE),':id'=>$handoverId]);
        logAudit((int)$user['id'],$patientId,'handover_commented','handover',$handoverId);
        $db->commit();
        successResponse(['id'=>$handoverId,'comment_count'=>count($comments)],'Comment saved');
    }
    if($handoverId) {
        $get=$db->prepare('SELECT * FROM patient_handovers WHERE id=:id');
        $get->execute([':id'=>$handoverId]);
        $existing=$get->fetch();
        if(!$existing) throw new InvalidArgumentException('Handover not found.');
        if((int)$existing['patient_id']!==$patientId) throw new InvalidArgumentException('Handover does not belong to this patient.');
        if((string)$existing['status']==='submitted'&&$action==='save') throw new InvalidArgumentException('Submitted handovers cannot be silently overwritten.');
        if((string)$existing['status']==='submitted'&&$action==='acknowledge') {
            $ack=$db->prepare('INSERT INTO patient_handover_acknowledgments (handover_id,acknowledged_by,acknowledgment_role)
                VALUES (:handover_id,:acknowledged_by,:role)
                ON DUPLICATE KEY UPDATE acknowledged_at=NOW()');
            $ack->execute([':handover_id'=>$handoverId,':acknowledged_by'=>(int)$user['id'],':role'=>(string)$user['role']]);
            $db->prepare("UPDATE patient_handovers SET taken_by_user_id=:taken_by,acknowledged_at=NOW(),acknowledged_by=:acknowledged_by,updated_at=NOW() WHERE id=:id")
                ->execute([':taken_by'=>(int)$user['id'],':acknowledged_by'=>(int)$user['id'],':id'=>$handoverId]);
            logAudit((int)$user['id'],$patientId,'handover_acknowledged','handover',$handoverId);
            $db->commit();
            successResponse(['id'=>$handoverId,'status'=>'submitted'],'Handover acknowledged');
        }
    }
    $status=strtolower(trim((string)($input['status']??'draft')));
    if(!in_array($status,['draft','submitted'],true)) throw new InvalidArgumentException('Invalid handover status.');
    $handoverType=strtolower(trim((string)($input['handover_type']??'nurse')));
    if(!in_array($handoverType,['nurse','mo'],true)) throw new InvalidArgumentException('Invalid handover type.');
    $content=$input['content']??[];
    if(!is_array($content)) throw new InvalidArgumentException('Invalid handover content.');
    $contentJson=json_encode($content,JSON_UNESCAPED_UNICODE);
    if($existing) {
        $db->prepare("UPDATE patient_handovers SET admission_id=:admission_id,handover_type=:handover_type,shift_type=:shift_type,
            status=:status,content_json=:content_json,submitted_at=:submitted_at,updated_at=NOW() WHERE id=:id")
            ->execute([
                ':admission_id'=>$admissionId,':handover_type'=>$handoverType,
                ':shift_type'=>trim((string)($input['shift_type']??'Morning')),
                ':status'=>$status,':content_json'=>$contentJson,
                ':submitted_at'=>$status==='submitted'?date('Y-m-d H:i:s'):null,
                ':id'=>$handoverId,
            ]);
    } else {
        $db->prepare("INSERT INTO patient_handovers
            (patient_id,admission_id,handover_type,shift_type,status,given_by_user_id,content_json,submitted_at)
            VALUES (:patient_id,:admission_id,:handover_type,:shift_type,:status,:given_by,:content_json,:submitted_at)")
            ->execute([
                ':patient_id'=>$patientId,':admission_id'=>$admissionId,':handover_type'=>$handoverType,
                ':shift_type'=>trim((string)($input['shift_type']??'Morning')),':status'=>$status,
                ':given_by'=>(int)$user['id'],':content_json'=>$contentJson,
                ':submitted_at'=>$status==='submitted'?date('Y-m-d H:i:s'):null,
            ]);
        $handoverId=(int)$db->lastInsertId();
    }
    $tasks=$input['tasks']??[];
    if(!is_array($tasks)) throw new InvalidArgumentException('Invalid handover tasks.');
    $db->prepare('DELETE FROM patient_handover_tasks WHERE handover_id=:handover_id')->execute([':handover_id'=>$handoverId]);
    $taskInsert=$db->prepare("
        INSERT INTO patient_handover_tasks
            (handover_id,source_type,source_id,task_name,task_type,assigned_role,due_at,status,carried_over_from_id)
        VALUES (:handover_id,:source_type,:source_id,:task_name,:task_type,:assigned_role,:due_at,:status,:carried_over_from_id)
    ");
    foreach(array_slice($tasks,0,100) as $task) {
        if(!is_array($task))continue;
        $name=trim((string)($task['task_name']??$task['description']??''));
        if($name==='')continue;
        $due=trim((string)($task['due_at']??$task['dueTime']??''))?:null;
        $taskInsert->execute([
            ':handover_id'=>$handoverId,
            ':source_type'=>trim((string)($task['source_type']??'handover')),
            ':source_id'=>(int)($task['source_id']??0)?:null,
            ':task_name'=>$name,
            ':task_type'=>trim((string)($task['task_type']??'task')),
            ':assigned_role'=>trim((string)($task['assigned_role']??$task['assignedRole']??''))?:null,
            ':due_at'=>$due,
            ':status'=>strtolower(trim((string)($task['status']??'pending')))==='completed'?'completed':'pending',
            ':carried_over_from_id'=>(int)($task['carried_over_from_id']??0)?:null,
        ]);
    }
    logAudit((int)$user['id'],$patientId,$status==='submitted'?'handover_submitted':'handover_saved','handover',$handoverId);
    $db->commit();
    successResponse(['id'=>$handoverId,'status'=>$status],'Handover saved');
} catch(InvalidArgumentException $e) {
    if(isset($db)&&$db->inTransaction())$db->rollBack();
    errorResponse($e->getMessage(),422);
} catch(Throwable $e) {
    if(isset($db)&&$db->inTransaction())$db->rollBack();
    error_log('Handover API error: '.$e->getMessage());
    errorResponse('Unable to process handover.',500);
}
