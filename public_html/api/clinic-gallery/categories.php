<?php
require_once __DIR__ . '/common.php';

handleCors();
requireMethod('GET');
$admin = clinicGalleryAdmin();

try {
    $rows = Database::getInstance()->query(
        'SELECT c.id, c.name, c.description, c.sort_order, c.is_active, COUNT(i.id) AS image_count '
        . 'FROM clinic_gallery_categories c LEFT JOIN clinic_gallery_images i ON i.category_id = c.id '
        . 'GROUP BY c.id ORDER BY c.sort_order, c.name'
    )->fetchAll(PDO::FETCH_ASSOC);
    $categories = array_map(static fn (array $row): array => [
        'id' => (int) $row['id'],
        'name' => (string) $row['name'],
        'description' => $row['description'],
        'sort_order' => (int) $row['sort_order'],
        'is_active' => (bool) $row['is_active'],
        'image_count' => (int) $row['image_count'],
    ], $rows);
    successResponse(['categories' => $categories], 'Gallery categories retrieved');
} catch (Throwable $e) {
    error_log('Clinic gallery category list error: ' . $e->getMessage());
    errorResponse('Could not load gallery categories.', 500);
}
