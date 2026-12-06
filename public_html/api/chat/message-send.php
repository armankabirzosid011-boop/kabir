<?php
require_once __DIR__ . '/../database.php';
require_once __DIR__ . '/../helpers.php';
require_once __DIR__ . '/../auth/middleware.php';
handleCors();
requireMethod('POST');
$user=requireAuth();
$input=getJsonInput();
$conversationId=(int)($input['conversation_id']??0);
$body=trim((string)($input['message_body']??$input['body']??''));
$clientKey=trim((string)($input['client_key']??''));
if($conversationId<1) errorResponse('Conversation ID is required.',422);
if($body==='') errorResponse('Message cannot be empty.',422);
if(mb_strlen($body)>5000) errorResponse('Message is too long.',422);

try {
    $db=Database::getInstance();
    $db->beginTransaction();
    $conv=$db->prepare('SELECT * FROM chat_conversations WHERE id=:id');
    $conv->execute([':id'=>$conversationId]);
    $conversation=$conv->fetch();
    if(!$conversation) throw new InvalidArgumentException('Conversation not found.');
    if(($conversation['status']??'open')==='closed') throw new InvalidArgumentException('This conversation is closed.');

    if(($user['session_type']??'')==='patient') {
        $patientId=(int)($user['patient_id']??0);
        if((int)$conversation['patient_id']!==$patientId) throw new InvalidArgumentException('Access denied.');
        $participant=$db->prepare('SELECT 1 FROM chat_participants WHERE conversation_id=:conversation_id AND participant_type="patient" AND patient_id=:patient_id AND left_at IS NULL');
        $participant->execute([':conversation_id'=>$conversationId,':patient_id'=>$patientId]);
        $senderUser=null;$senderPatient=$patientId;$senderType='patient';
    } else {
        requirePatientScope($user,(int)$conversation['patient_id'],'view_assigned_patients');
        $participant=$db->prepare('SELECT 1 FROM chat_participants WHERE conversation_id=:conversation_id AND participant_type="staff" AND user_id=:user_id AND left_at IS NULL');
        $participant->execute([':conversation_id'=>$conversationId,':user_id'=>(int)$user['id']]);
        $senderUser=(int)$user['id'];$senderPatient=null;$senderType='staff';
    }
    if(!$participant->fetchColumn()) throw new InvalidArgumentException('You are not authorized to send in this conversation.');

    if($clientKey!=='' && mb_strlen($clientKey)<=64) {
        $existing=$db->prepare('SELECT * FROM chat_messages WHERE conversation_id=:conversation_id AND client_key=:client_key');
        $existing->execute([':conversation_id'=>$conversationId,':client_key'=>$clientKey]);
        if($row=$existing->fetch()) {
            $db->commit();
            successResponse($row,'Existing message reused');
        }
    }
    $stmt=$db->prepare("
        INSERT INTO chat_messages
            (conversation_id,sender_user_id,sender_patient_id,sender_type,message_type,message_body,client_key,status)
        VALUES (:conversation_id,:sender_user_id,:sender_patient_id,:sender_type,'text',:body,:client_key,'sent')
    ");
    $stmt->execute([
        ':conversation_id'=>$conversationId, ':sender_user_id'=>$senderUser,
        ':sender_patient_id'=>$senderPatient, ':sender_type'=>$senderType,
        ':body'=>$body, ':client_key'=>$clientKey!==''?$clientKey:null,
    ]);
    $messageId=(int)$db->lastInsertId();
    $db->prepare('UPDATE chat_conversations SET last_message_at=NOW(),updated_at=NOW() WHERE id=:id')
        ->execute([':id'=>$conversationId]);
    logAudit((int)($user['id']??0),(int)$conversation['patient_id'],'chat_message_sent','chat_message',$messageId);
    $db->commit();
    $fetch=$db->prepare('SELECT * FROM chat_messages WHERE id=:id');
    $fetch->execute([':id'=>$messageId]);
    successResponse($fetch->fetch(),'Message sent');
} catch (InvalidArgumentException $e) {
    if(isset($db)&&$db->inTransaction())$db->rollBack();
    errorResponse($e->getMessage(),403);
} catch (Throwable $e) {
    if(isset($db)&&$db->inTransaction())$db->rollBack();
    error_log('Chat message send error: '.$e->getMessage());
    errorResponse('Unable to send message.',500);
}
