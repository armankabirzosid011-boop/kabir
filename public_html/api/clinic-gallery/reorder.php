<?php
require_once __DIR__ . '/common.php';

handleCors();
requireMethod('POST');
$admin = clinicGalleryAdmin();
requireCsrfToken();
$ids = getJsonInput()['ids'] ?? null;
if (!is_array($ids) || count($ids) > 1000) errorResponse('A valid image ordering is required.', 422);
$ids = array_map(static fn ($id) => filter_var($id, FILTER_VALIDATE_INT), $ids);
if (in_array(false, $ids, true) || count(array_unique($ids)) !== count($ids)) {
    errorResponse('Image ordering contains an invalid or duplicate ID.', 422);
}

try {
    $db = Database::getInstance();
    $db->beginTransaction();
    if ($ids !== []) {
        $check = $db->query('SELECT id FROM clinic_gallery_images ORDER BY sort_order, id');
        $allIds = array_map('intval', $check->fetchAll(PDO::FETCH_COLUMN));
        if (count($ids) > count($allIds)) errorResponse('One or more gallery images were not found.', 404);
        $firstPage = array_slice($allIds, 0, count($ids));
        if (array_diff($ids, $firstPage) !== [] || array_diff($firstPage, $ids) !== []) {
            errorResponse('Refresh the gallery before reordering images.', 409);
        }
        $ordered = array_merge($ids, array_slice($allIds, count($ids)));
    } else {
        $ordered = [];
    }
    $update = $db->prepare('UPDATE clinic_gallery_images SET sort_order = :sort_order WHERE id = :id');
    foreach ($ordered as $index => $id) {
        $update->execute([':sort_order' => ($index + 1) * 10, ':id' => $id]);
    }
    clinicGalleryAudit($db, null, $admin, 'reorder', null, ['image_ids' => $ids]);
    $db->commit();
    successResponse(['count' => count($ids)], 'Gallery order saved');
} catch (Throwable $e) {
    if (isset($db) && $db->inTransaction()) $db->rollBack();
    error_log('Clinic gallery reorder error: ' . $e->getMessage());
    errorResponse('Could not save gallery order.', 500);
}
