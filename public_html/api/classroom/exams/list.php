<?php
require_once __DIR__ . '/../../config_loader.php';
require_once __DIR__ . '/../../helpers.php';
handleCors();requireMethod('GET');
try{$db=Database::getInstance();$admin=false;if(isset($_GET['admin'])&&$_GET['admin']==='1'){require_once __DIR__.'/../../auth/middleware.php';requirePermission('manage_homepage_content');$admin=true;}$where=$admin?'':'WHERE is_published=1 AND is_public=1';$stmt=$db->query("SELECT * FROM classroom_exam_schedules $where ORDER BY exam_date ASC,start_time ASC");successResponse(['exams'=>$stmt->fetchAll(PDO::FETCH_ASSOC)],'Exam schedules retrieved');}catch(Throwable$e){error_log('Exam list error: '.$e->getMessage());errorResponse('Could not load exam schedules.',500);}
