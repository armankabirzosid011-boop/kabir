<?php
require_once __DIR__ . '/../database.php';
require_once __DIR__ . '/../helpers.php';
require_once __DIR__ . '/../auth/middleware.php';

handleCors();
requireMethod('GET');
$user = requireAuth();
requirePermission('view_investigation_catalogue');

try {
    $db = Database::getInstance();
    $activeOnly = filter_var(getParam('active_only', 'true'), FILTER_VALIDATE_BOOLEAN);
    $where = $activeOnly ? 'WHERE is_active=1' : '';
    $stmt = $db->prepare("
        SELECT id, test_name, test_category, description, preparation_instructions,
               sample_type, turnaround_hours, price_snapshot AS current_price,
               price_snapshot, is_active, created_at, updated_at
        FROM investigation_catalogue
        {$where}
        ORDER BY test_category, test_name
    ");
    $stmt->execute();
    successResponse(['items' => $stmt->fetchAll()], 'Investigation rates loaded');
} catch (Throwable $e) {
    error_log('Investigation rates list error: ' . $e->getMessage());
    errorResponse('Unable to load investigation rates.', 500);
}
