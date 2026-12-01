<?php
require_once __DIR__ . '/../../config_loader.php';
require_once __DIR__ . '/../../helpers.php';
require_once __DIR__ . '/../../auth/middleware.php';
handleCors();
requireMethod('GET');
$id=filter_var(getParam('id'),FILTER_VALIDATE_INT);
if($id===false||$id<1)errorResponse('Invalid lesson ID.',422);
$user=requireAuth();
try{$db=Database::getInstance();$studentStmt=$db->prepare('SELECT id,status FROM classroom_students WHERE user_id=:user_id');$studentStmt->execute([':user_id'=>$user['id']]);$student=$studentStmt->fetch(PDO::FETCH_ASSOC);if(!$student||$student['status']!=='approved')errorResponse('An approved student profile is required.',403);$lessonStmt=$db->prepare('SELECT * FROM classroom_lessons WHERE id=:id AND is_published=1');$lessonStmt->execute([':id'=>$id]);$lesson=$lessonStmt->fetch(PDO::FETCH_ASSOC);if(!$lesson)errorResponse('Lesson not found.',404);$enrollmentStmt=$db->prepare("SELECT id FROM classroom_enrollments WHERE student_id=:student AND course_id=:course AND status IN ('enrolled','completed')");$enrollmentStmt->execute([':student'=>$student['id'],':course'=>$lesson['course_id']]);if(!$enrollmentStmt->fetchColumn())errorResponse('You are not enrolled in this course.',403);successResponse(['lesson'=>$lesson],'Lesson retrieved');}catch(Throwable$e){error_log('Classroom lesson get error: '.$e->getMessage());errorResponse('Could not load lesson.',500);}
