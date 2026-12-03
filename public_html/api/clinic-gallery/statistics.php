<?php
require_once __DIR__ . '/common.php';

handleCors();
requireMethod('GET');
clinicGalleryAdmin();

try {
    $db = Database::getInstance();
    $stats = $db->query(
        'SELECT COUNT(*) AS total_images, '
        . 'COALESCE(SUM(is_published = 1), 0) AS published_images, '
        . 'COALESCE(SUM(is_published = 0), 0) AS draft_images, '
        . 'COALESCE(SUM(is_featured = 1), 0) AS featured_images, '
        . 'COALESCE(SUM(file_size), 0) AS storage_bytes '
        . 'FROM clinic_gallery_images'
    )->fetch(PDO::FETCH_ASSOC);
    foreach ($stats as &$value) {
        $value = (int) $value;
    }
    unset($value);
    $recent = $db->query(
        'SELECT id, title, created_at, file_size, is_published, image_path, thumbnail_path '
        . 'FROM clinic_gallery_images ORDER BY created_at DESC, id DESC LIMIT 5'
    )->fetchAll(PDO::FETCH_ASSOC);
    foreach ($recent as &$image) {
        $image['id'] = (int) $image['id'];
        $image['file_size'] = (int) $image['file_size'];
        $image['is_published'] = (int) $image['is_published'];
        $image['thumbnail_url'] = clinicGalleryPublicUrl((string) ($image['thumbnail_path'] ?: $image['image_path']));
        unset($image['image_path'], $image['thumbnail_path']);
    }
    unset($image);
    successResponse([
        'statistics' => $stats,
        'recent' => $recent,
        'limits' => [
            'file_size_bytes' => clinicGalleryEffectiveMaxUploadBytes(),
            'max_dimension' => CLINIC_GALLERY_MAX_DIMENSION,
            'max_pixels' => CLINIC_GALLERY_MAX_PIXELS,
        ],
    ], 'Gallery statistics retrieved');
} catch (Throwable $e) {
    error_log('Clinic gallery statistics error: ' . $e->getMessage());
    errorResponse('Could not load gallery statistics.', 500);
}
