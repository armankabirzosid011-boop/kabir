<?php
require_once __DIR__ . '/common.php';

handleCors();
requireMethod('POST');
learningVideoAdmin();
requireCsrfToken();
$input = getJsonInput();
$videoId = filter_var($input['video_id'] ?? null, FILTER_VALIDATE_INT);
$title = trim((string) ($input['title'] ?? ''));
$summary = trim((string) ($input['summary'] ?? ''));
$content = (string) ($input['content_html'] ?? '');
$status = $input['status'] ?? 'draft';

if (!$videoId || $videoId < 1 || $title === '' || mb_strlen($title) > 255
    || mb_strlen($summary) > 2000 || mb_strlen($content) > 1000000
    || !in_array($status, ['draft', 'published', 'archived'], true)) {
    errorResponse('Invalid article data.', 422);
}

try {
    $db = Database::getInstance();
    $exists = $db->prepare('SELECT id FROM learning_videos WHERE id = :id AND deleted_at IS NULL');
    $exists->execute([':id' => $videoId]);
    if (!$exists->fetchColumn()) errorResponse('Video not found.', 404);

    $clean = learningVideoSanitizeHtml($content);
    $publishedAt = $status === 'published' ? date('Y-m-d H:i:s') : null;
    $author = mb_substr(trim((string) ($input['author'] ?? '')), 0, 255) ?: null;
    $sourceName = mb_substr(trim((string) ($input['source_name'] ?? '')), 0, 255) ?: null;
    $sourceUrl = trim((string) ($input['source_url'] ?? ''));
    if ($sourceUrl !== '' && !filter_var($sourceUrl, FILTER_VALIDATE_URL)) $sourceUrl = '';
    $featured = mb_substr(trim((string) ($input['featured_image_path'] ?? '')), 0, 1000) ?: null;

    $sql = 'INSERT INTO learning_video_articles '
        . '(video_id, title, summary, content_html, author, source_name, source_url, featured_image_path, status, published_at) '
        . 'VALUES (:video_id, :title, :summary, :content, :author, :source_name, :source_url, :featured, :status, :published_at) '
        . 'ON DUPLICATE KEY UPDATE title = VALUES(title), summary = VALUES(summary), content_html = VALUES(content_html), '
        . 'author = VALUES(author), source_name = VALUES(source_name), source_url = VALUES(source_url), '
        . 'featured_image_path = VALUES(featured_image_path), status = VALUES(status), '
        . 'published_at = CASE WHEN VALUES(status) = "published" THEN COALESCE(published_at, NOW()) ELSE NULL END';
    $stmt = $db->prepare($sql);
    $stmt->execute([
        ':video_id' => $videoId, ':title' => $title, ':summary' => $summary !== '' ? $summary : null,
        ':content' => $clean, ':author' => $author, ':source_name' => $sourceName,
        ':source_url' => $sourceUrl !== '' ? $sourceUrl : null, ':featured' => $featured,
        ':status' => $status, ':published_at' => $publishedAt,
    ]);
    successResponse(['video_id' => $videoId], 'Article saved');
} catch (Throwable $e) {
    error_log('Learning video article save error: ' . $e->getMessage());
    errorResponse('Could not save the article.', 500);
}
