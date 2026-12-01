<?php
require_once __DIR__ . '/../../config_loader.php';
require_once __DIR__ . '/../../helpers.php';
require_once __DIR__ . '/../../auth/middleware.php';
handleCors();
requireMethod('GET');
$id=filter_var(getParam('id'),FILTER_VALIDATE_INT);
if($id===false||$id<1)errorResponse('Invalid resource ID.',422);
try{$db=Database::getInstance();$stmt=$db->prepare('SELECT * FROM classroom_resources WHERE id=:id');$stmt->execute([':id'=>$id]);$resource=$stmt->fetch(PDO::FETCH_ASSOC);if(!$resource)errorResponse('Resource not found.',404);
$authorized=false;$user=null;
try{$user=getAuthUser();}catch(Throwable$e){$user=null;}
if($user&&in_array($user['role']??'',['admin','admin_content','consultant_doctor','medical_officer'],true))$authorized=true;
if((int)$resource['is_published']===1&&(int)$resource['is_public']===1)$authorized=true;
if(!$authorized&&$user&&($user['role']??'')==='student'){$studentStmt=$db->prepare('SELECT id,status FROM classroom_students WHERE user_id=:user_id');$studentStmt->execute([':user_id'=>$user['id']]);$student=$studentStmt->fetch(PDO::FETCH_ASSOC);if($student&&$student['status']==='approved'){if(!empty($resource['course_id'])){$en=$db->prepare("SELECT id FROM classroom_enrollments WHERE student_id=:student AND course_id=:course AND status IN ('enrolled','completed')");$en->execute([':student'=>$student['id'],':course'=>$resource['course_id']]);$authorized=(bool)$en->fetchColumn();}}}
if(!$authorized)errorResponse('You are not authorized to access this resource.',403);
$path=__DIR__.'/../../../'.ltrim((string)$resource['path'],'/');
$real=realpath($path);$root=realpath(__DIR__.'/../../../assets/uploads/classroom');if(!$real||!$root||!str_starts_with($real,rtrim($root,'/').'/'))errorResponse('Resource file is unavailable.',404);header('Content-Type: '.($resource['mime_type']?:'application/octet-stream'));header('Content-Disposition: inline; filename="'.basename((string)$resource['original_name']).'"');header('X-Content-Type-Options: nosniff');header('Content-Length: '.filesize($real));readfile($real);exit;}catch(Throwable$e){error_log('Classroom resource download error: '.$e->getMessage());errorResponse('Could not open resource.',500);}
