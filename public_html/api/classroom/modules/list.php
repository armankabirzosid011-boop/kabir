<?php
require_once __DIR__ . '/../../config_loader.php';
require_once __DIR__ . '/../../helpers.php';
require_once __DIR__ . '/../../auth/middleware.php';
handleCors();
requireMethod('GET');
$courseId = filter_var(getParam('course_id'), FILTER_VALIDATE_INT);
if ($courseId === false || $courseId < 1) errorResponse('Invalid course ID.', 422);
try {
    $db = Database::getInstance();
    $courseStmt = $db->prepare('SELECT id,status FROM classroom_courses WHERE id=:id');
    $courseStmt->execute([':id'=>$courseId]);
    $course=$courseStmt->fetch(PDO::FETCH_ASSOC);
    if (!$course) errorResponse('Course not found.',404);

    $admin = getParam('admin','0') === '1';
    if ($admin) $user=requirePermission('manage_homepage_content');
    $where = $admin ? '' : ' AND cm.is_published=1';
    $stmt=$db->prepare(
        'SELECT cm.*, '
        . '(SELECT COUNT(*) FROM classroom_lessons l WHERE l.module_id=cm.id'.($admin?'':' AND l.is_published=1').') AS lesson_count '
        . 'FROM classroom_modules cm WHERE cm.course_id=:course'.$where.' ORDER BY cm.order_index ASC,cm.id ASC'
    );
    $stmt->execute([':course'=>$courseId]);
    successResponse(['modules'=>$stmt->fetchAll(PDO::FETCH_ASSOC)],'Modules retrieved');
} catch(Throwable $e){error_log('Classroom modules list error: '.$e->getMessage());errorResponse('Could not load modules.',500);}
