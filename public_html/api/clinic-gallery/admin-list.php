<?php
require_once __DIR__ . '/common.php';

handleCors();
requireMethod('GET');
clinicGalleryAdmin();

$page = max(1, (int) getParam('page', 1));
$limit = min(100, max(1, (int) getParam('limit', 24)));
$search = trim((string) getParam('search', ''));
$status = getParam('status', '');
$categoryId = filter_var(getParam('category_id'), FILTER_VALIDATE_INT);
$featured = getParam('featured', '');
$dateFrom = trim((string) getParam('date_from', ''));
$dateTo = trim((string) getParam('date_to', ''));
$sort = getParam('sort', 'custom');
$offset = ($page - 1) * $limit;

try {
    $where = ['1 = 1'];
    $params = [];
    if ($search !== '') {
        $where[] = '(i.title LIKE :search_title OR i.caption LIKE :search_caption OR i.caption_bn LIKE :search_caption_bn)';
        $params[':search_title'] = '%' . $search . '%';
        $params[':search_caption'] = '%' . $search . '%';
        $params[':search_caption_bn'] = '%' . $search . '%';
    }
    if (in_array($status, ['published', 'draft'], true)) {
        $where[] = 'i.is_published = :published';
        $params[':published'] = $status === 'published' ? 1 : 0;
    }
    if ($categoryId !== false && $categoryId !== null && $categoryId > 0) {
        $where[] = 'i.category_id = :category_id';
        $params[':category_id'] = $categoryId;
    }
    if ($featured === '1' || $featured === '0') {
        $where[] = 'i.is_featured = :featured';
        $params[':featured'] = (int) $featured;
    }
    if ($dateFrom !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateFrom)) {
        $where[] = 'i.created_at >= :date_from';
        $params[':date_from'] = $dateFrom . ' 00:00:00';
    }
    if ($dateTo !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateTo)) {
        $where[] = 'i.created_at < DATE_ADD(:date_to, INTERVAL 1 DAY)';
        $params[':date_to'] = $dateTo;
    }
    $whereSql = implode(' AND ', $where);
    $sortSql = match ($sort) {
        'newest' => 'i.created_at DESC, i.id DESC',
        'oldest' => 'i.created_at ASC, i.id ASC',
        default => 'i.sort_order ASC, i.id ASC',
    };

    $db = Database::getInstance();
    $count = $db->prepare("SELECT COUNT(*) FROM clinic_gallery_images i WHERE $whereSql");
    $count->execute($params);
    $total = (int) $count->fetchColumn();
    $sql = 'SELECT i.*, c.name AS category FROM clinic_gallery_images i '
        . 'LEFT JOIN clinic_gallery_categories c ON c.id = i.category_id '
        . "WHERE $whereSql ORDER BY $sortSql LIMIT :limit OFFSET :offset";
    $stmt = $db->prepare($sql);
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
    }
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
    $images = $stmt->fetchAll(PDO::FETCH_ASSOC);
    foreach ($images as &$image) {
        $image['id'] = (int) $image['id'];
        $image['category_id'] = $image['category_id'] === null ? null : (int) $image['category_id'];
        $image['is_published'] = (bool) $image['is_published'];
        $image['is_featured'] = (bool) $image['is_featured'];
        $image['image_url'] = clinicGalleryPublicUrl((string) $image['image_path']);
        $image['thumbnail_url'] = clinicGalleryPublicUrl((string) ($image['thumbnail_path'] ?: $image['image_path']));
        unset($image['image_path'], $image['thumbnail_path']);
    }
    unset($image);
    successResponse([
        'images' => $images,
        'pagination' => ['page' => $page, 'limit' => $limit, 'total' => $total, 'has_more' => $offset + $limit < $total],
    ], 'Clinic gallery images retrieved');
} catch (Throwable $e) {
    error_log('Clinic gallery admin list error: ' . $e->getMessage());
    errorResponse('Could not load gallery images.', 500);
}
