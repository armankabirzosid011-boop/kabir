<?php
require_once __DIR__ . '/../../config_loader.php';
require_once __DIR__ . '/../../helpers.php';
require_once __DIR__ . '/../../auth/middleware.php';
handleCors();
requireMethod('POST');
$user=requirePermission('manage_homepage_content');
requireCsrfToken();
$input=getJsonInput();
$title=trim((string)($input['title']??''));
$content=trim((string)($input['content']??''));
$courseId=filter_var($input['course_id']??null,FILTER_VALIDATE_INT,['options'=>['allow_null'=>true]]);
$pinned=filter_var($input['is_pinned']??false,FILTER_VALIDATE_BOOLEAN,FILTER_NULL_ON_FAILURE);
$active=filter_var($input['is_active']??true,FILTER_VALIDATE_BOOLEAN,FILTER_NULL_ON_FAILURE);
if($title===''||mb_strlen($title)>255||$content===''||$pinned===null||$active===null)errorResponse('Invalid announcement data.',422);
$id=filter_var($input['id']??null,FILTER_VALIDATE_INT);
try{$db=Database::getInstance();$values=[':course'=>$courseId?:null,':title'=>$title,':content'=>$content,':content_bn'=>trim((string)($input['content_bn']??''))?:null,':pinned'=>$pinned?1:0,':active'=>$active?1:0,':created_by'=>(int)$user['id']];if($id!==false&&$id!==null){$values[':id']=$id;$stmt=$db->prepare('UPDATE classroom_announcements SET course_id=:course,title=:title,content=:content,content_bn=:content_bn,is_pinned=:pinned,is_active=:active WHERE id=:id');$stmt->execute($values);}else{$stmt=$db->prepare('INSERT INTO classroom_announcements(course_id,title,content,content_bn,is_pinned,is_active,created_by) VALUES(:course,:title,:content,:content_bn,:pinned,:active,:created_by)');$stmt->execute($values);$id=(int)$db->lastInsertId();}logAudit((int)$user['id'],null,$input['id']?'update':'create','classroom_announcement',$id,null,['title'=>$title]);successResponse(['id'=>$id],'Announcement saved');}catch(Throwable$e){error_log('Classroom announcement save error: '.$e->getMessage());errorResponse('Could not save announcement.',500);}
