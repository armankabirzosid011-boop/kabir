<?php
require_once __DIR__ . '/common.php';

handleCors();
requireMethod('POST');
$patient = learningVideoPatient();
requireCsrfToken();
$input = getJsonInput();
$id = filter_var($input['recommendation_id'] ?? null, FILTER_VALIDATE_INT);
$event = $input['event_type'] ?? '';

if (!$id || $id < 1 || !in_array($event, ['read', 'acknowledged', 'bookmarked', 'unbookmarked'], true)) {
    errorResponse('Invalid activity data.', 422);
}

try {
    $db = Database::getInstance();
    $check = $db->prepare('SELECT patient_id, status FROM learning_video_recommendations WHERE id = :id');
    $check->execute([':id' => $id]);
    $row = $check->fetch(PDO::FETCH_ASSOC);
    if (!$row) errorResponse('Recommendation not found.', 404);
    if ((int) $row['patient_id'] !== (int) $patient['patient_id'] || $row['status'] !== 'published') {
        errorResponse('You cannot update this recommendation.', 403);
    }
    $stmt = $db->prepare(
        'INSERT INTO learning_video_patient_activity (recommendation_id, patient_id, event_type) '
        . 'VALUES (:recommendation_id, :patient_id, :event_type)'
    );
    $stmt->execute([
        ':recommendation_id' => $id,
        ':patient_id' => (int) $patient['patient_id'],
        ':event_type' => $event,
    ]);
    successResponse(['event_type' => $event], 'Activity recorded');
} catch (Throwable $e) {
    error_log('Recommendation activity error: ' . $e->getMessage());
    errorResponse('Could not record activity.', 500);
}
