<?php
require_once __DIR__ . '/../../config_loader.php';
require_once __DIR__ . '/../../helpers.php';
require_once __DIR__ . '/../../auth/middleware.php';
handleCors();requireMethod('POST');$user=requirePermission('manage_homepage_content');requireCsrfToken();$input=getJsonInput();$id=filter_var($input['id']??null,FILTER_VALIDATE_INT);if($id===false||$id<1)errorResponse('Invalid course ID.',422);
try{$db=Database::getInstance();$old=$db->prepare('SELECT * FROM classroom_courses WHERE id=:id');$old->execute([':id'=>$id]);$row=$old->fetch(PDO::FETCH_ASSOC);if(!$row)errorResponse('Course not found.',404);$stmt=$db->prepare('DELETE FROM classroom_courses WHERE id=:id');$stmt->execute([':id'=>$id]);logAudit((int)$user['id'],null,'delete','classroom_course',$id,$row,null);successResponse(['id'=>$id],'Course deleted successfully');}catch(Throwable$e){error_log('Classroom course delete error: '.$e->getMessage());errorResponse('Could not delete course.',500);}
