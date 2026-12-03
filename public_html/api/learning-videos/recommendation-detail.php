<?php
require_once __DIR__ . '/common.php';

handleCors();
requireMethod('GET');
$auth = requireAuth();
requireCsrfToken();
$id = filter_var(getParam('id'), FILTER_VALIDATE_INT);
if (!$id || $id < 1) errorResponse('A valid recommendation ID is required.', 422);

try {
    $db = Database::getInstance();
    $stmt = $db->prepare(
        'SELECT r.*, v.title, v.description, v.detailed_description, v.category, v.thumbnail_url, '
        . 'v.youtube_video_id, v.youtube_url, v.language, '
        . 'u.full_name AS doctor_name '
        . 'FROM learning_video_recommendations r '
        . 'JOIN learning_videos v ON v.id = r.video_id '
        . 'JOIN users u ON u.id = r.doctor_user_id '
        . 'WHERE r.id = :id'
    );
    $stmt->execute([':id' => $id]);
    $recommendation = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$recommendation) errorResponse('Recommendation not found.', 404);

    $sessionType = $auth['session_type'] ?? '';
    if ($sessionType === 'patient') {
        if ((int) $recommendation['patient_id'] !== (int) $auth['patient_id']) {
            errorResponse('You cannot access another patient\'s recommendation.', 403);
        }
        if ($recommendation['status'] !== 'published') {
            errorResponse('This recommendation is not available.', 403);
        }
    } elseif ($sessionType === 'user') {
        $role = (string) ($auth['role'] ?? '');
        $isDoctor = in_array($role, ['admin', 'consultant_doctor', 'medical_officer', 'assistant_registrar', 'registrar', 'intern_doctor', 'doctor'], true);
        if (!$isDoctor || (int) $recommendation['doctor_user_id'] !== (int) $auth['id']) {
            errorResponse('You cannot access this recommendation.', 403);
        }
    } else {
        errorResponse('Access denied.', 403);
    }

    $videoId = (int) $recommendation['video_id'];
    $advice = $db->prepare('SELECT advice_title, advice_content FROM learning_video_advice WHERE video_id = :id ORDER BY id');
    $advice->execute([':id' => $videoId]);
    $instructions = $db->prepare('SELECT instruction_title, instruction_content, display_order, is_important, timing FROM learning_video_instructions WHERE video_id = :id ORDER BY display_order, id');
    $instructions->execute([':id' => $videoId]);
    $article = $db->prepare('SELECT * FROM learning_video_articles WHERE video_id = :id AND status = "published"');
    $article->execute([':id' => $videoId]);
    $articleRow = $article->fetch(PDO::FETCH_ASSOC);
    if ($articleRow) $articleRow['content_html'] = learningVideoSanitizeHtml((string) $articleRow['content_html']);
    $resources = $db->prepare('SELECT id, resource_type, title, description, storage_path, mime_type, caption, alt_text, display_order FROM learning_video_resources WHERE video_id = :id ORDER BY display_order, id');
    $resources->execute([':id' => $videoId]);
    $resourceRows = $resources->fetchAll(PDO::FETCH_ASSOC);
    foreach ($resourceRows as &$resourceRow) {
        $resourceRow['download_url'] = '/api/learning-videos/resource-download.php?id=' . (int) $resourceRow['id'];
    }
    unset($resourceRow);
    $patientInstructions = $db->prepare('SELECT instruction_title, instruction_content, display_order, is_important, timing FROM learning_video_recommendation_instructions WHERE recommendation_id = :id ORDER BY display_order, id');
    $patientInstructions->execute([':id' => $id]);

    if (($auth['session_type'] ?? '') === 'patient') {
        $activity = $db->prepare(
            'INSERT INTO learning_video_patient_activity (recommendation_id, patient_id, event_type) '
            . 'VALUES (:recommendation_id, :patient_id, "opened")'
        );
        $activity->execute([':recommendation_id' => $id, ':patient_id' => (int) $auth['patient_id']]);
    }

    successResponse([
        'recommendation' => $recommendation,
        'advice' => $advice->fetchAll(PDO::FETCH_ASSOC),
        'instructions' => $instructions->fetchAll(PDO::FETCH_ASSOC),
        'article' => $articleRow,
        'resources' => $resourceRows,
        'patient_instructions' => $patientInstructions->fetchAll(PDO::FETCH_ASSOC),
    ], 'Recommendation detail retrieved');
} catch (Throwable $e) {
    error_log('Recommendation detail error: ' . $e->getMessage());
    errorResponse('Could not load the recommendation.', 500);
}
