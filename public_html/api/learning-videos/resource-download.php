<?php
require_once __DIR__ . '/common.php';

handleCors();
requireMethod('GET');
$auth = requireAuth();
$id = filter_var(getParam('id'), FILTER_VALIDATE_INT);
if (!$id || $id < 1) errorResponse('A valid resource ID is required.', 422);

try {
    $db = Database::getInstance();
    $stmt = $db->prepare(
        'SELECT r.*, v.is_published, v.deleted_at '
        . 'FROM learning_video_resources r '
        . 'JOIN learning_videos v ON v.id = r.video_id '
        . 'WHERE r.id = :id'
    );
    $stmt->execute([':id' => $id]);
    $resource = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$resource || (int) $resource['is_published'] !== 1 || $resource['deleted_at'] !== null) {
        errorResponse('Resource not found.', 404);
    }

    $allowed = false;
    $sessionType = $auth['session_type'] ?? '';
    if ($sessionType === 'admin_content') {
        $allowed = true;
    } elseif ($sessionType === 'patient') {
        $check = $db->prepare(
            'SELECT 1 FROM learning_video_recommendations r '
            . 'WHERE r.video_id = :video_id AND r.patient_id = :patient_id '
            . 'AND r.status = "published" AND r.archived_at IS NULL'
        );
        $check->execute([':video_id' => (int) $resource['video_id'], ':patient_id' => (int) $auth['patient_id']]);
        $allowed = (bool) $check->fetchColumn();
    } elseif ($sessionType === 'user') {
        $role = (string) ($auth['role'] ?? '');
        $allowed = in_array($role, ['admin', 'consultant_doctor', 'medical_officer', 'assistant_registrar', 'registrar', 'intern_doctor', 'doctor'], true);
    }
    if (!$allowed) errorResponse('You are not authorized to download this resource.', 403);

    $relative = str_replace(['../', '..\\'], '', (string) $resource['storage_path']);
    $base = __DIR__ . '/../../../../server-data';
    $path = realpath($base . '/' . $relative);
    $baseReal = realpath($base);
    if (!$path || !$baseReal || !str_starts_with($path, $baseReal . DIRECTORY_SEPARATOR) || !is_readable($path)) {
        errorResponse('Stored resource is unavailable.', 404);
    }
    $mime = (string) ($resource['mime_type'] ?: 'application/octet-stream');
    header('Content-Type: ' . $mime);
    header('Content-Disposition: inline; filename="' . preg_replace('/[^A-Za-z0-9._-]/', '_', (string) $resource['title']) . '"');
    header('Content-Length: ' . filesize($path));
    header('X-Content-Type-Options: nosniff');
    readfile($path);
    exit;
} catch (Throwable $e) {
    error_log('Learning video resource download error: ' . $e->getMessage());
    errorResponse('Could not retrieve the resource.', 500);
}
