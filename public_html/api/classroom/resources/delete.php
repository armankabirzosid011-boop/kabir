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
if($id===false||$id<1)errorResponse('Invalid resource ID.',422);
try{$db=Database::getInstance();$stmt=$db->prepare('SELECT path FROM classroom_resources WHERE id=:id');$stmt->execute([':id'=>$id]);$path=$stmt->fetchColumn();if(!$path)errorResponse('Resource not found.',404);$real=realpath(__DIR__.'/../../../'.ltrim((string)$path,'/'));$root=realpath(__DIR__.'/../../../assets/uploads/classroom');if($real&&$root&&str_starts_with($real,rtrim($root,'/').'/'))@unlink($real);$delete=$db->prepare('DELETE FROM classroom_resources WHERE id=:id');$delete->execute([':id'=>$id]);logAudit((int)$user['id'],null,'delete','classroom_resource',$id,null,null);successResponse(['id'=>$id],'Resource deleted');}catch(Throwable$e){error_log('Classroom resource delete error: '.$e->getMessage());errorResponse('Could not delete resource.',500);}
