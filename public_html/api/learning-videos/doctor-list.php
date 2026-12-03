<?php
require_once __DIR__ . '/common.php';

handleCors();
requireMethod('GET');
learningVideoDoctor();

$search = trim((string) getParam('search', ''));
$category = trim((string) getParam('category', ''));
$page = max(1, (int) getParam('page', 1));
$limit = min(50, max(1, (int) getParam('limit', 12)));
$offset = ($page - 1) * $limit;

try {
    $db = Database::getInstance();
    $where = 'WHERE v.is_published = 1 AND v.deleted_at IS NULL';
    $params = [];
    if ($search !== '') {
        $where .= ' AND (v.title LIKE :search OR v.description LIKE :search)';
        $params[':search'] = '%' . $search . '%';
    }
    if ($category !== '') {
        $where .= ' AND v.category = :category';
        $params[':category'] = $category;
    }

    $count = $db->prepare("SELECT COUNT(*) FROM learning_videos v $where");
    $count->execute($params);
    $total = (int) $count->fetchColumn();

    $sql = 'SELECT v.id, v.title, v.description, v.category, v.thumbnail_url, '
        . 'v.duration_seconds, v.youtube_video_id, '
        . 'CASE WHEN a.id IS NULL THEN 0 ELSE 1 END AS has_article, '
        . 'CASE WHEN adv.id IS NULL THEN 0 ELSE 1 END AS has_advice, '
        . 'CASE WHEN ins.id IS NULL THEN 0 ELSE 1 END AS has_instructions '
        . 'FROM learning_videos v '
        . 'LEFT JOIN learning_video_articles a ON a.video_id = v.id AND a.status = "published" '
        . 'LEFT JOIN learning_video_advice adv ON adv.video_id = v.id '
        . 'LEFT JOIN learning_video_instructions ins ON ins.video_id = v.id '
        . "$where GROUP BY v.id "
        . 'ORDER BY v.updated_at DESC, v.id DESC LIMIT :limit OFFSET :offset';
    $stmt = $db->prepare($sql);
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value);
    }
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();

    successResponse([
        'videos' => $stmt->fetchAll(PDO::FETCH_ASSOC),
        'pagination' => ['page' => $page, 'limit' => $limit, 'total' => $total],
    ], 'Published video library retrieved');
} catch (Throwable $e) {
    error_log('Doctor video library error: ' . $e->getMessage());
    errorResponse('Could not load the published video library.', 500);
}
