<?php
require_once __DIR__ . '/../database.php';
require_once __DIR__ . '/../helpers.php';
require_once __DIR__ . '/../auth/middleware.php';
handleCors();
requireMethod('GET');
$user = requireAuth();
$conversationId = (int)getParam('conversation_id',0);
if ($conversationId<1) errorResponse('Conversation ID is required.',422);

try {
    $db = Database::getInstance();
    $conv = $db->prepare('SELECT * FROM chat_conversations WHERE id=:id');
    $conv->execute([':id'=>$conversationId]);
    $conversation = $conv->fetch();
    if (!$conversation) errorResponse('Conversation not found.',404);

    if (($user['session_type'] ?? '')==='patient') {
        $patientId=(int)($user['patient_id']??0);
        if ((int)$conversation['patient_id']!==$patientId) errorResponse('Access denied.',403);
        $participant=$db->prepare('SELECT 1 FROM chat_participants WHERE conversation_id=:conversation_id AND participant_type="patient" AND patient_id=:patient_id AND left_at IS NULL');
        $participant->execute([':conversation_id'=>$conversationId,':patient_id'=>$patientId]);
    } else {
        requirePatientScope($user,(int)$conversation['patient_id'],'view_assigned_patients');
        $participant=$db->prepare('SELECT 1 FROM chat_participants WHERE conversation_id=:conversation_id AND participant_type="staff" AND user_id=:user_id AND left_at IS NULL');
        $participant->execute([':conversation_id'=>$conversationId,':user_id'=>(int)$user['id']]);
    }
    if (!$participant->fetchColumn()) errorResponse('You are not authorized to read this conversation.',403);

    $pagination=getPaginationParams();
    $after=(int)getParam('after_id',0);
    $where='conversation_id=:conversation_id AND deleted_at IS NULL';
    $params=[':conversation_id'=>$conversationId];
    if ($after>0) {
        $where.=' AND id>:after_id';
        $params[':after_id']=$after;
    }
    $count=$db->prepare("SELECT COUNT(*) FROM chat_messages WHERE $where");
    $count->execute($params);
    $total=(int)$count->fetchColumn();
    $stmt=$db->prepare("
        SELECT m.*, u.full_name AS staff_name, p.full_name AS patient_name
        FROM chat_messages m
        LEFT JOIN users u ON u.id=m.sender_user_id
        LEFT JOIN patients p ON p.id=m.sender_patient_id
        WHERE $where
        ORDER BY m.created_at ASC, m.id ASC
        LIMIT :limit OFFSET :offset
    ");
    foreach($params as $key=>$value)$stmt->bindValue($key,$value);
    $stmt->bindValue(':limit',$pagination['limit'],PDO::PARAM_INT);
    $stmt->bindValue(':offset',$pagination['offset'],PDO::PARAM_INT);
    $stmt->execute();
    paginatedResponse($stmt->fetchAll(),$total,$pagination['page'],$pagination['limit']);
} catch (Throwable $e) {
    error_log('Chat messages list error: '.$e->getMessage());
    errorResponse('Unable to load messages.',500);
}
