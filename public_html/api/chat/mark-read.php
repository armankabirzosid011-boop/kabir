<?php
require_once __DIR__ . '/../database.php';
require_once __DIR__ . '/../helpers.php';
require_once __DIR__ . '/../auth/middleware.php';
handleCors();
requireMethod('POST');
$user=requireAuth();
$input=getJsonInput();
$conversationId=(int)($input['conversation_id']??0);
if($conversationId<1) errorResponse('Conversation ID is required.',422);
try {
    $db=Database::getInstance();
    $conv=$db->prepare('SELECT * FROM chat_conversations WHERE id=:id');
    $conv->execute([':id'=>$conversationId]);
    $conversation=$conv->fetch();
    if(!$conversation) errorResponse('Conversation not found.',404);

    if(($user['session_type']??'')==='patient') {
        $patientId=(int)($user['patient_id']??0);
        if((int)$conversation['patient_id']!==$patientId) errorResponse('Access denied.',403);
        $participantType='patient';
        $participantKey='patient_id';
        $participantValue=$patientId;
    } else {
        requirePatientScope($user,(int)$conversation['patient_id'],'view_assigned_patients');
        $participantType='staff';
        $participantKey='user_id';
        $participantValue=(int)$user['id'];
    }
    $participant=$db->prepare("SELECT id FROM chat_participants WHERE conversation_id=:conversation_id AND participant_type=:participant_type AND $participantKey=:participant_value AND left_at IS NULL");
    $participant->execute([':conversation_id'=>$conversationId,':participant_type'=>$participantType,':participant_value'=>$participantValue]);
    $participantRow=$participant->fetch();
    if(!$participantRow) errorResponse('You are not a participant.',403);
    $last=$db->prepare('SELECT MAX(id) FROM chat_messages WHERE conversation_id=:conversation_id AND deleted_at IS NULL');
    $last->execute([':conversation_id'=>$conversationId]);
    $lastId=(int)$last->fetchColumn();
    $db->prepare('UPDATE chat_participants SET last_read_message_id=:last_id,last_read_at=NOW() WHERE id=:id')
        ->execute([':last_id'=>$lastId,':id'=>(int)$participantRow['id']]);
    successResponse(['conversation_id'=>$conversationId,'last_read_message_id'=>$lastId],'Conversation marked read');
} catch(Throwable $e) {
    error_log('Chat mark read error: '.$e->getMessage());
    errorResponse('Unable to mark conversation read.',500);
}
