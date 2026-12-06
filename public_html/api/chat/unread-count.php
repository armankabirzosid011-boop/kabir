<?php
require_once __DIR__ . '/../database.php';
require_once __DIR__ . '/../helpers.php';
require_once __DIR__ . '/../auth/middleware.php';
handleCors();
requireMethod('GET');
$user=requireAuth();
try {
    $db=Database::getInstance();
    $params=[];
    if(($user['session_type']??'')==='patient') {
        $patientId=(int)($user['patient_id']??0);
        $sql="
            SELECT COUNT(*) FROM chat_messages m
            JOIN chat_participants cp ON cp.conversation_id=m.conversation_id
            WHERE cp.participant_type='patient' AND cp.patient_id=:patient_id AND cp.left_at IS NULL
              AND m.deleted_at IS NULL
              AND m.sender_type!='patient'
              AND (cp.last_read_message_id IS NULL OR m.id>cp.last_read_message_id)
        ";
        $params[':patient_id']=$patientId;
    } else {
        $sql="
            SELECT COUNT(*) FROM chat_messages m
            JOIN chat_participants cp ON cp.conversation_id=m.conversation_id
            WHERE cp.participant_type='staff' AND cp.user_id=:user_id AND cp.left_at IS NULL
              AND m.deleted_at IS NULL
              AND m.sender_type!='staff'
              AND (cp.last_read_message_id IS NULL OR m.id>cp.last_read_message_id)
        ";
        $params[':user_id']=(int)$user['id'];
    }
    $stmt=$db->prepare($sql);
    $stmt->execute($params);
    successResponse(['count'=>(int)$stmt->fetchColumn()],'Unread chat count');
} catch(Throwable $e) {
    error_log('Chat unread count error: '.$e->getMessage());
    errorResponse('Unable to load unread count.',500);
}
