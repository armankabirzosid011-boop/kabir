<?php
require_once __DIR__ . '/../../config_loader.php';
require_once __DIR__ . '/../../helpers.php';
handleCors();requireMethod('GET');
$admin=false;
if(isset($_GET['admin'])&&$_GET['admin']==='1'){require_once __DIR__.'/../../auth/middleware.php';requirePermission('manage_homepage_content');$admin=true;}
try{$db=Database::getInstance();$where=$admin?'':'WHERE is_published=1 AND is_public=1';$stmt=$db->query("SELECT * FROM classroom_class_schedules $where ORDER BY class_date ASC,start_time ASC");successResponse(['schedules'=>$stmt->fetchAll(PDO::FETCH_ASSOC)],'Class schedules retrieved');}catch(Throwable$e){error_log('Class schedule list error: '.$e->getMessage());errorResponse('Could not load class schedules.',500);}
