<?php
require_once __DIR__ . '/../../config_loader.php';
require_once __DIR__ . '/../../helpers.php';
require_once __DIR__ . '/../../auth/middleware.php';
handleCors();
requireMethod('POST');
$user=requirePermission('manage_homepage_content');
requireCsrfToken();
$input=getJsonInput();
$courseId=filter_var($input['course_id']??null,FILTER_VALIDATE_INT);
$title=trim((string)($input['title']??''));
$order=filter_var($input['order_index']??0,FILTER_VALIDATE_INT);
$published=filter_var($input['is_published']??true,FILTER_VALIDATE_BOOLEAN,FILTER_NULL_ON_FAILURE);
if($courseId===false||$courseId<1||$title===''||mb_strlen($title)>255||$order===false||$order<0||$published===null)errorResponse('Invalid module data.',422);
$id=filter_var($input['id']??null,FILTER_VALIDATE_INT);
try{$db=Database::getInstance();$db->beginTransaction();if($id!==false&&$id!==null){$stmt=$db->prepare('UPDATE classroom_modules SET course_id=:course,title=:title,description=:description,order_index=:order,is_published=:published WHERE id=:id');$stmt->execute([':course'=>$courseId,':title'=>$title,':description'=>trim((string)($input['description']??'')) ?: null,':order'=>$order,':published'=>$published?1:0,':id'=>$id]);}else{$stmt=$db->prepare('INSERT INTO classroom_modules(course_id,title,description,order_index,is_published) VALUES(:course,:title,:description,:order,:published)');$stmt->execute([':course'=>$courseId,':title'=>$title,':description'=>trim((string)($input['description']??'')) ?: null,':order'=>$order,':published'=>$published?1:0]);$id=(int)$db->lastInsertId();}logAudit((int)$user['id'],null,$input['id']?'update':'create','classroom_module',$id,null,['title'=>$title]);$db->commit();successResponse(['id'=>$id],'Module saved');}catch(Throwable$e){if(isset($db)&&$db->inTransaction())$db->rollBack();error_log('Classroom module save error: '.$e->getMessage());errorResponse('Could not save module.',500);}
