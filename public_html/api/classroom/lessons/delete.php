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
if($id===false||$id<1)errorResponse('Invalid lesson ID.',422);
try{$db=Database::getInstance();$old=$db->prepare('SELECT course_id FROM classroom_lessons WHERE id=:id');$old->execute([':id'=>$id]);$courseId=$old->fetchColumn();if(!$courseId)errorResponse('Lesson not found.',404);$db->beginTransaction();$stmt=$db->prepare('DELETE FROM classroom_lessons WHERE id=:id');$stmt->execute([':id'=>$id]);$db->prepare('UPDATE classroom_courses SET total_lessons=(SELECT COUNT(*) FROM classroom_lessons WHERE course_id=:course AND is_published=1) WHERE id=:course')->execute([':course'=>$courseId]);logAudit((int)$user['id'],null,'delete','classroom_lesson',$id,null,null);$db->commit();successResponse(['id'=>$id],'Lesson deleted');}catch(Throwable$e){if(isset($db)&&$db->inTransaction())$db->rollBack();error_log('Classroom lesson delete error: '.$e->getMessage());errorResponse('Could not delete lesson.',500);}
