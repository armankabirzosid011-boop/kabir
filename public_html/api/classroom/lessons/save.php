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
$moduleId=filter_var($input['module_id']??null,FILTER_VALIDATE_INT,['options'=>['allow_null'=>true]]);
$title=trim((string)($input['title']??''));
$order=filter_var($input['order_index']??0,FILTER_VALIDATE_INT);
$published=filter_var($input['is_published']??true,FILTER_VALIDATE_BOOLEAN,FILTER_NULL_ON_FAILURE);
$preview=filter_var($input['is_free_preview']??false,FILTER_VALIDATE_BOOLEAN,FILTER_NULL_ON_FAILURE);
$video=trim((string)($input['video_url']??''));
if($courseId===false||$courseId<1||$title===''||mb_strlen($title)>255||$order===false||$order<0||$published===null||$preview===null)errorResponse('Invalid lesson data.',422);
if($video!==''&&!filter_var($video,FILTER_VALIDATE_URL))errorResponse('Invalid video URL.',422);
$id=filter_var($input['id']??null,FILTER_VALIDATE_INT);
try{$db=Database::getInstance();$db->beginTransaction();$values=[':course'=>$courseId,':module'=>$moduleId?:null,':title'=>$title,':content'=>trim((string)($input['content']??'')) ?: null,':content_bn'=>trim((string)($input['content_bn']??'')) ?: null,':video'=>$video ?: null,':thumbnail'=>trim((string)($input['video_thumbnail_url']??'')) ?: null,':order'=>$order,':published'=>$published?1:0,':preview'=>$preview?1:0,':duration'=>trim((string)($input['estimated_duration']??'')) ?: null];if($id!==false&&$id!==null){$values[':id']=$id;$stmt=$db->prepare('UPDATE classroom_lessons SET course_id=:course,module_id=:module,title=:title,content=:content,content_bn=:content_bn,video_url=:video,video_thumbnail_url=:thumbnail,order_index=:order,is_published=:published,is_free_preview=:preview,estimated_duration=:duration WHERE id=:id');$stmt->execute($values);}else{$stmt=$db->prepare('INSERT INTO classroom_lessons(course_id,module_id,title,content,content_bn,video_url,video_thumbnail_url,order_index,is_published,is_free_preview,estimated_duration) VALUES(:course,:module,:title,:content,:content_bn,:video,:thumbnail,:order,:published,:preview,:duration)');$stmt->execute($values);$id=(int)$db->lastInsertId();}$db->prepare('UPDATE classroom_courses SET total_lessons=(SELECT COUNT(*) FROM classroom_lessons WHERE course_id=:course AND is_published=1) WHERE id=:course')->execute([':course'=>$courseId]);logAudit((int)$user['id'],null,$input['id']?'update':'create','classroom_lesson',$id,null,['title'=>$title]);$db->commit();successResponse(['id'=>$id],'Lesson saved');}catch(Throwable$e){if(isset($db)&&$db->inTransaction())$db->rollBack();error_log('Classroom lesson save error: '.$e->getMessage());errorResponse('Could not save lesson.',500);}
