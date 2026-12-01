<?php
require_once __DIR__ . '/../../config_loader.php';
require_once __DIR__ . '/../../helpers.php';
require_once __DIR__ . '/../../auth/middleware.php';
handleCors();
requireMethod('POST');
$user=requirePermission('manage_homepage_content');
requireCsrfToken();
$input=getJsonInput();
$id=filter_var($input['id']??null,FILTER_VALIDATE_INT);
if($id===false||$id<1)errorResponse('Invalid announcement ID.',422);
try{$db=Database::getInstance();$stmt=$db->prepare('DELETE FROM classroom_announcements WHERE id=:id');$stmt->execute([':id'=>$id]);if($stmt->rowCount()===0)errorResponse('Announcement not found.',404);logAudit((int)$user['id'],null,'delete','classroom_announcement',$id,null,null);successResponse(['id'=>$id],'Announcement deleted');}catch(Throwable$e){error_log('Classroom announcement delete error: '.$e->getMessage());errorResponse('Could not delete announcement.',500);}
