<?php
require_once __DIR__ . '/common.php';

handleCors();
requireMethod('POST');
$doctor = learningVideoDoctor();
requireCsrfToken();
$input = getJsonInput();

$id = filter_var($input['id'] ?? null, FILTER_VALIDATE_INT);
$videoId = filter_var($input['video_id'] ?? null, FILTER_VALIDATE_INT);
$patientId = filter_var($input['patient_id'] ?? null, FILTER_VALIDATE_INT);
$status = $input['status'] ?? 'draft';
$priority = $input['priority'] ?? 'normal';
$message = trim((string) ($input['personal_message'] ?? ''));
$advice = trim((string) ($input['advice_override'] ?? ''));
$followUp = trim((string) ($input['follow_up_date'] ?? ''));
$instructions = $input['instructions'] ?? [];

if (!$videoId || $videoId < 1 || !$patientId || $patientId < 1) {
    errorResponse('A valid video and patient are required.', 422);
}
if (!in_array($status, ['draft', 'published', 'withdrawn'], true)
    || !in_array($priority, ['low', 'normal', 'high', 'urgent'], true)
    || $message === '' || mb_strlen($message) > 5000
    || mb_strlen($advice) > 5000
    || !is_array($instructions)) {
    errorResponse('Invalid recommendation data.', 422);
}
if ($followUp !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $followUp)) {
    errorResponse('Invalid follow-up date.', 422);
}

try {
    $db = Database::getInstance();
    $video = $db->prepare('SELECT id FROM learning_videos WHERE id = :id AND is_published = 1 AND deleted_at IS NULL');
    $video->execute([':id' => $videoId]);
    if (!$video->fetchColumn()) errorResponse('The selected video is not published.', 404);

    $patient = $db->prepare("SELECT id FROM patients WHERE id = :id AND status = 'Active'");
    $patient->execute([':id' => $patientId]);
    if (!$patient->fetchColumn()) errorResponse('The selected patient is not authorized.', 404);
    requirePatientScope($doctor, $patientId);

    $db->beginTransaction();
    $recommendedAt = $status === 'published' ? date('Y-m-d H:i:s') : null;
    if ($id !== false && $id !== null) {
        $own = $db->prepare('SELECT doctor_user_id FROM learning_video_recommendations WHERE id = :id');
        $own->execute([':id' => $id]);
        $ownerId = $own->fetchColumn();
        if ($ownerId === false) errorResponse('Recommendation not found.', 404);
        if ((int) $ownerId !== (int) $doctor['id']) errorResponse('You can edit only your own recommendations.', 403);
        $stmt = $db->prepare(
            'UPDATE learning_video_recommendations SET video_id = :video_id, patient_id = :patient_id, '
            . 'personal_message = :message, advice_override = :advice, follow_up_date = :follow_up, '
            . 'priority = :priority, status = :status, '
            . 'recommended_at = CASE WHEN :status2 = "published" AND recommended_at IS NULL THEN NOW() ELSE recommended_at END '
            . 'WHERE id = :id'
        );
        $stmt->execute([
            ':video_id' => $videoId, ':patient_id' => $patientId, ':message' => $message,
            ':advice' => $advice !== '' ? $advice : null,
            ':follow_up' => $followUp !== '' ? $followUp : null,
            ':priority' => $priority, ':status' => $status, ':status2' => $status, ':id' => $id,
        ]);
    } else {
        $duplicate = $db->prepare(
            'SELECT id FROM learning_video_recommendations '
            . 'WHERE video_id=:video_id AND patient_id=:patient_id AND doctor_user_id=:doctor_id '
            . 'AND status=:status AND archived_at IS NULL LIMIT 1'
        );
        $duplicate->execute([
            ':video_id'=>$videoId, ':patient_id'=>$patientId, ':doctor_id'=>(int)$doctor['id'], ':status'=>$status,
        ]);
        if ($existingId = $duplicate->fetchColumn()) {
            $db->commit();
            successResponse(['id'=>(int)$existingId,'duplicate_reused'=>true], 'Existing recommendation reused');
        }
        $stmt = $db->prepare(
            'INSERT INTO learning_video_recommendations '
            . '(video_id, patient_id, doctor_user_id, personal_message, advice_override, follow_up_date, priority, status, recommended_at) '
            . 'VALUES (:video_id, :patient_id, :doctor_id, :message, :advice, :follow_up, :priority, :status, :recommended_at)'
        );
        $stmt->execute([
            ':video_id' => $videoId, ':patient_id' => $patientId, ':doctor_id' => (int) $doctor['id'],
            ':message' => $message, ':advice' => $advice !== '' ? $advice : null,
            ':follow_up' => $followUp !== '' ? $followUp : null,
            ':priority' => $priority, ':status' => $status, ':recommended_at' => $recommendedAt,
        ]);
        $id = (int) $db->lastInsertId();
    }

    $delete = $db->prepare('DELETE FROM learning_video_recommendation_instructions WHERE recommendation_id = :id');
    $delete->execute([':id' => $id]);
    $insert = $db->prepare(
        'INSERT INTO learning_video_recommendation_instructions '
        . '(recommendation_id, instruction_title, instruction_content, display_order, is_important, timing) '
        . 'VALUES (:recommendation_id, :title, :content, :position, :important, :timing)'
    );
    foreach (array_slice($instructions, 0, 50) as $position => $instruction) {
        if (!is_array($instruction)) continue;
        $content = trim((string) ($instruction['instruction_content'] ?? ''));
        if ($content === '' || mb_strlen($content) > 5000) continue;
        $insert->execute([
            ':recommendation_id' => $id,
            ':title' => mb_substr(trim((string) ($instruction['instruction_title'] ?? '')), 0, 255) ?: null,
            ':content' => $content,
            ':position' => (int) ($instruction['display_order'] ?? $position),
            ':important' => filter_var($instruction['is_important'] ?? false, FILTER_VALIDATE_BOOLEAN) ? 1 : 0,
            ':timing' => mb_substr(trim((string) ($instruction['timing'] ?? '')), 0, 255) ?: null,
        ]);
    }

    $db->commit();
    successResponse(['id' => (int) $id], $status === 'published' ? 'Recommendation published' : 'Recommendation saved');
} catch (Throwable $e) {
    if (isset($db) && $db->inTransaction()) $db->rollBack();
    error_log('Recommendation save error: ' . $e->getMessage());
    errorResponse('Could not save the recommendation.', 500);
}
