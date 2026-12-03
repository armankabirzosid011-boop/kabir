<?php
require_once __DIR__ . '/common.php';

handleCors();
requireMethod('POST');
$admin = clinicGalleryAdmin();
requireCsrfToken();
$id = filter_var(getJsonInput()['id'] ?? null, FILTER_VALIDATE_INT);
if (!$id || $id < 1) errorResponse('A valid category ID is required.', 422);

try {
    $db = Database::getInstance();
    $db->beginTransaction();
    $find = $db->prepare('SELECT id, name, description FROM clinic_gallery_categories WHERE id = :id FOR UPDATE');
    $find->execute([':id' => $id]);
    $category = $find->fetch(PDO::FETCH_ASSOC);
    if (!$category) errorResponse('Gallery category not found.', 404);
    $images = $db->prepare('SELECT COUNT(*) FROM clinic_gallery_images WHERE category_id = :id');
    $images->execute([':id' => $id]);
    if ((int) $images->fetchColumn() > 0) {
        errorResponse('Reassign images before deleting this category.', 409);
    }
    $delete = $db->prepare('DELETE FROM clinic_gallery_categories WHERE id = :id');
    $delete->execute([':id' => $id]);
    clinicGalleryAudit($db, null, $admin, 'category_delete', $category, null);
    $db->commit();
    successResponse(['id' => $id], 'Gallery category deleted');
} catch (Throwable $e) {
    if (isset($db) && $db->inTransaction()) $db->rollBack();
    error_log('Clinic gallery category delete error: ' . $e->getMessage());
    errorResponse('Could not delete gallery category.', 500);
}
