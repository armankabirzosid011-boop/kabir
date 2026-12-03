<?php
require_once __DIR__ . '/common.php';

handleCors();
requireMethod('GET');
try {
    $categories = Database::getInstance()->query(
        'SELECT id, name FROM clinic_gallery_categories WHERE is_active = 1 ORDER BY sort_order, name'
    )->fetchAll(PDO::FETCH_ASSOC);
    successResponse(['categories' => $categories], 'Public gallery categories retrieved');
} catch (Throwable $e) {
    error_log('Clinic gallery public categories error: ' . $e->getMessage());
    errorResponse('Could not load gallery categories.', 500);
}
