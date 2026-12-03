<?php
require_once __DIR__ . '/common.php';

handleCors();
requireMethod('POST');
learningVideoAdmin();
requireCsrfToken();

$videoId = filter_var($_POST['video_id'] ?? null, FILTER_VALIDATE_INT);
$resourceType = $_POST['resource_type'] ?? 'document';
if (!$videoId || $videoId < 1 || !in_array($resourceType, ['picture', 'article_image', 'pdf', 'document'], true)) {
    errorResponse('Invalid resource request.', 422);
}
if (!isset($_FILES['file']) || !is_uploaded_file($_FILES['file']['tmp_name'])) {
    errorResponse('No uploaded file received.', 422);
}
$file = $_FILES['file'];
if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) errorResponse('The upload failed.', 422);
if ((int) $file['size'] > 10 * 1024 * 1024) errorResponse('File exceeds the 10 MB size limit.', 413);

$allowed = [
    'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png',
    'webp' => 'image/webp', 'pdf' => 'application/pdf',
    'doc' => 'application/msword',
    'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
];
$originalName = (string) $file['name'];
$ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
if (!isset($allowed[$ext])) errorResponse('This file type is not allowed.', 415);
$mime = function_exists('finfo_open')
    ? (finfo_file(finfo_open(FILEINFO_MIME_TYPE), $file['tmp_name']) ?: '')
    : (string) $file['type'];
$mime = is_string($mime) ? $mime : '';
if ($allowed[$ext] !== $mime) errorResponse('The uploaded file MIME type is not allowed.', 415);

try {
    $db = Database::getInstance();
    $exists = $db->prepare('SELECT id FROM learning_videos WHERE id = :id AND deleted_at IS NULL');
    $exists->execute([':id' => $videoId]);
    if (!$exists->fetchColumn()) errorResponse('Video not found.', 404);

    $storageDir = __DIR__ . '/../../../../server-data/learning-video-resources';
    if (!is_dir($storageDir) && !mkdir($storageDir, 0750, true) && !is_dir($storageDir)) {
        errorResponse('Secure storage is unavailable.', 500);
    }
    $randomName = bin2hex(random_bytes(16)) . '.' . $ext;
    $destination = $storageDir . '/' . $randomName;
    if (!move_uploaded_file($file['tmp_name'], $destination)) errorResponse('Could not store the upload.', 500);
    @chmod($destination, 0640);

    $stmt = $db->prepare(
        'INSERT INTO learning_video_resources '
        . '(video_id, resource_type, title, description, storage_path, mime_type, file_size, caption, alt_text, display_order) '
        . 'VALUES (:video_id, :resource_type, :title, :description, :storage_path, :mime_type, :file_size, :caption, :alt_text, :display_order)'
    );
    $stmt->execute([
        ':video_id' => $videoId,
        ':resource_type' => $resourceType,
        ':title' => mb_substr(trim((string) ($_POST['title'] ?? $originalName)), 0, 255),
        ':description' => mb_substr(trim((string) ($_POST['description'] ?? '')), 0, 2000) ?: null,
        ':storage_path' => 'learning-video-resources/' . $randomName,
        ':mime_type' => $mime,
        ':file_size' => (int) $file['size'],
        ':caption' => mb_substr(trim((string) ($_POST['caption'] ?? '')), 0, 255) ?: null,
        ':alt_text' => mb_substr(trim((string) ($_POST['alt_text'] ?? '')), 0, 255) ?: null,
        ':display_order' => max(0, (int) ($_POST['display_order'] ?? 0)),
    ]);
    successResponse(['id' => (int) $db->lastInsertId(), 'resource_type' => $resourceType], 'Resource uploaded');
} catch (Throwable $e) {
    error_log('Learning video resource upload error: ' . $e->getMessage());
    errorResponse('Could not upload the resource.', 500);
}
