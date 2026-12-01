<?php
require_once __DIR__ . '/../../config_loader.php';
require_once __DIR__ . '/../../helpers.php';
require_once __DIR__ . '/../../auth/middleware.php';
handleCors();
requireMethod('POST');
$user=requirePermission('manage_homepage_content');
requireCsrfToken();
if(!isset($_FILES['file']))errorResponse('No resource uploaded.',400);
$file=$_FILES['file'];
if($file['error']!==UPLOAD_ERR_OK)errorResponse('Resource upload failed.',400);
if($file['size']<1||$file['size']>20*1024*1024)errorResponse('Resource must be between 1 byte and 20 MB.',422);
$finfo=new finfo(FILEINFO_MIME_TYPE);
$mime=$finfo->file($file['tmp_name']);
$allowed=['application/pdf'=>'pdf','video/mp4'=>'video','video/webm'=>'video'];
if(!isset($allowed[$mime]))errorResponse('Only PDF, MP4, and WEBM resources are allowed.',422);
$courseId=filter_var(getParam('course_id'),FILTER_VALIDATE_INT);
$lessonId=filter_var(getParam('lesson_id'),FILTER_VALIDATE_INT,['options'=>['allow_null'=>true]]);
$title=trim((string)(getParam('title','')));
$description=trim((string)(getParam('description','')));
$subject=trim((string)(getParam('subject','')));
$featured=($_POST['is_featured']??'0')==='1'?1:0;
$published=($_POST['is_published']??'0')==='1'?1:0;
$public=($_POST['is_public']??'0')==='1'?1:0;
$directory=realpath(__DIR__.'/../../..').'/assets/uploads/classroom';
if(!$directory||!is_dir($directory)){ $directory=__DIR__.'/../../../assets/uploads/classroom'; if(!is_dir($directory)&&!mkdir($directory,0755,true))errorResponse('Could not create upload directory.',500);}
$extension=$allowed[$mime];$filename=bin2hex(random_bytes(16)).'.'.($extension==='pdf'?'pdf':($mime==='video/mp4'?'mp4':'webm'));$destination=rtrim($directory,'/').'/'.$filename;
if(!move_uploaded_file($file['tmp_name'],$destination))errorResponse('Could not store resource.',500);
$path='/assets/uploads/classroom/'.$filename;
try{$db=Database::getInstance();$columns='filename,original_name,path,mime_type,size_bytes,uploaded_by,upload_type,title,description,subject,is_featured,is_published,is_public';$values=':filename,:original,:path,:mime,:size,:uploaded,:type,:title,:description,:subject,:featured,:published,:public';$params=[':filename'=>$filename,':original'=>basename($file['name']),':path'=>$path,':mime'=>$mime,':size'=>(int)$file['size'],':uploaded'=>(int)$user['id'],':type'=>$extension,':title'=>$title?:null,':description'=>$description?:null,':subject'=>$subject?:null,':featured'=>$featured,':published'=>$published,':public'=>$public];if($courseId!==false&&$courseId>0){$columns.=',course_id';$values.=',:course';$params[':course']=$courseId;}if($lessonId!==false&&$lessonId>0){$columns.=',lesson_id';$values.=',:lesson';$params[':lesson']=$lessonId;} $stmt=$db->prepare('INSERT INTO classroom_resources('.$columns.') VALUES('.$values.')');$stmt->execute($params);$id=(int)$db->lastInsertId();logAudit((int)$user['id'],null,'upload','classroom_resource',$id,null,['path'=>$path,'subject'=>$subject]);successResponse(['id'=>$id,'path'=>$path],'Resource uploaded');}catch(Throwable$e){@unlink($destination);error_log('Classroom resource upload error: '.$e->getMessage());errorResponse('Could not save resource metadata.',500);}
