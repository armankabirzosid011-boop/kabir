<?php
require_once __DIR__ . '/../../config_loader.php';
require_once __DIR__ . '/../../helpers.php';
require_once __DIR__ . '/../../auth/middleware.php';

handleCors();
requireMethod('POST');
$user = requirePermission('manage_homepage_content');
requireCsrfToken();
$input = getJsonInput();
$id = filter_var($input['id'] ?? null, FILTER_VALIDATE_INT);
$title = trim((string) ($input['title'] ?? ''));
$description = trim((string) ($input['description'] ?? ''));
$descriptionBn = trim((string) ($input['description_bn'] ?? ''));
$category = trim((string) ($input['category'] ?? ''));
$difficulty = (string) ($input['difficulty'] ?? 'beginner');
$status = (string) ($input['status'] ?? 'draft');
$duration = trim((string) ($input['estimated_duration'] ?? ''));
$thumbnail = trim((string) ($input['thumbnail_url'] ?? ''));
if ($title === '' || mb_strlen($title) > 255) errorResponse('Course title is required.', 422);
if (!in_array($difficulty, ['beginner','intermediate','advanced'], true)) errorResponse('Invalid difficulty.', 422);
if (!in_array($status, ['draft','published','archived'], true)) errorResponse('Invalid course status.', 422);
if ($thumbnail !== '' && !str_starts_with($thumbnail, '/') && !filter_var($thumbnail, FILTER_VALIDATE_URL)) errorResponse('Invalid thumbnail URL.', 422);
try {
    $db = Database::getInstance();
    $db->beginTransaction();
    $instructorId = (int) ($input['instructor_id'] ?? 0);
    if ($instructorId < 1) $instructorId = (int) $user['id'];
    $check = $db->prepare('SELECT id FROM users WHERE id = :id');
    $check->execute([':id'=>$instructorId]);
    if (!$check->fetchColumn()) errorResponse('Invalid instructor.', 422);
    if ($id !== false && $id !== null) {
        $stmt=$db->prepare('UPDATE classroom_courses SET title=:title,description=:description,description_bn=:description_bn,category=:category,difficulty=:difficulty,thumbnail_url=:thumbnail,status=:status,estimated_duration=:duration,updated_at=NOW() WHERE id=:id');
        $stmt->execute([':title'=>$title,':description'=>$description,':description_bn'=>$descriptionBn ?: null,':category'=>$category ?: null,':difficulty'=>$difficulty,':thumbnail'=>$thumbnail ?: null,':status'=>$status,':duration'=>$duration ?: null,':id'=>$id]);
        if ($stmt->rowCount()===0) { $exists=$db->prepare('SELECT 1 FROM classroom_courses WHERE id=:id');$exists->execute([':id'=>$id]);if(!$exists->fetchColumn())errorResponse('Course not found.',404); }
    } else {
        $stmt=$db->prepare('INSERT INTO classroom_courses(title,description,description_bn,category,difficulty,thumbnail_url,instructor_id,status,estimated_duration) VALUES (:title,:description,:description_bn,:category,:difficulty,:thumbnail,:instructor,:status,:duration)');
        $stmt->execute([':title'=>$title,':description'=>$description,':description_bn'=>$descriptionBn ?: null,':category'=>$category ?: null,':difficulty'=>$difficulty,':thumbnail'=>$thumbnail ?: null,':instructor'=>$instructorId,':status'=>$status,':duration'=>$duration ?: null]);
        $id=(int)$db->lastInsertId();
    }
    logAudit((int)$user['id'],null,$input['id']?'update':'create','classroom_course',$id,null,['title'=>$title,'status'=>$status]);
    $db->commit();
    successResponse(['id'=>$id],'Course saved successfully');
} catch(Throwable $e){if(isset($db)&&$db->inTransaction())$db->rollBack();error_log('Classroom course save error: '.$e->getMessage());errorResponse('Could not save course.',500);}
