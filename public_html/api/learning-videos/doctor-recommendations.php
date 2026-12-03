<?php
require_once __DIR__ . '/common.php';

handleCors();
requireMethod('GET');
$doctor = learningVideoDoctor();
$search = trim((string) getParam('search', ''));
$status = trim((string) getParam('status', ''));
$videoId = filter_var(getParam('video_id'), FILTER_VALIDATE_INT);

try {
    $db = Database::getInstance();
    $where = 'WHERE r.doctor_user_id = :doctor_id AND r.archived_at IS NULL';
    $params = [':doctor_id' => (int) $doctor['id']];
    if ($search !== '') {
        $where .= ' AND (p.full_name LIKE :search OR p.register_number LIKE :search)';
        $params[':search'] = '%' . $search . '%';
    }
    if ($status !== '' && in_array($status, ['draft', 'published', 'withdrawn'], true)) {
        $where .= ' AND r.status = :status';
        $params[':status'] = $status;
    }
    if ($videoId !== false && $videoId !== null) {
        $where .= ' AND r.video_id = :video_id';
        $params[':video_id'] = $videoId;
    }
    $stmt = $db->prepare(
        'SELECT r.*, v.title AS video_title, p.full_name AS patient_name, p.register_number '
        . 'FROM learning_video_recommendations r '
        . 'JOIN learning_videos v ON v.id = r.video_id '
        . 'JOIN patients p ON p.id = r.patient_id '
        . "$where ORDER BY r.updated_at DESC, r.id DESC"
    );
    $stmt->execute($params);
    successResponse(['recommendations' => $stmt->fetchAll(PDO::FETCH_ASSOC)], 'Recommendation history retrieved');
} catch (Throwable $e) {
    error_log('Doctor recommendation history error: ' . $e->getMessage());
    errorResponse('Could not load recommendation history.', 500);
}
