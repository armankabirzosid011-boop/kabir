<?php
require_once __DIR__ . '/common.php';

handleCors();
requireMethod('POST');
$admin = clinicGalleryAdmin();
requireCsrfToken();
$input = getJsonInput();
$action = $input['action'] ?? '';
$ids = $input['ids'] ?? [];
if (!in_array($action, ['publish', 'unpublish', 'delete'], true)
    || !is_array($ids) || count($ids) < 1 || count($ids) > 100) {
    errorResponse('Choose up to 100 images and a valid bulk action.', 422);
}
$ids = array_values(array_unique(array_filter(array_map(
    static fn ($value) => filter_var($value, FILTER_VALIDATE_INT),
    $ids
), static fn ($value) => $value !== false && $value > 0)));
if (count($ids) < 1) errorResponse('No valid image IDs were supplied.', 422);
if ($action === 'delete' && ($input['confirm'] ?? false) !== true) {
    errorResponse('Bulk deletion requires explicit confirmation.', 422);
}

$db = Database::getInstance();
try {
    $db->beginTransaction();
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $select = $db->prepare("SELECT * FROM clinic_gallery_images WHERE id IN ($placeholders) FOR UPDATE");
    $select->execute($ids);
    $images = $select->fetchAll(PDO::FETCH_ASSOC);
    if (count($images) !== count($ids)) errorResponse('One or more selected gallery images were not found.', 404);

    if ($action === 'delete') {
        $delete = $db->prepare("DELETE FROM clinic_gallery_images WHERE id IN ($placeholders)");
        $delete->execute($ids);
        foreach ($images as $image) {
            clinicGalleryAudit($db, (int) $image['id'], $admin, 'bulk_delete', [
                'title' => $image['title'],
                'image_path' => $image['image_path'],
                'thumbnail_path' => $image['thumbnail_path'],
            ], null);
        }
    } else {
        $published = $action === 'publish' ? 1 : 0;
        $update = $db->prepare("UPDATE clinic_gallery_images SET is_published = ? WHERE id IN ($placeholders)");
        $update->execute(array_merge([$published], $ids));
        foreach ($images as $image) {
            clinicGalleryAudit($db, (int) $image['id'], $admin, 'bulk_' . $action,
                ['is_published' => (bool) $image['is_published']],
                ['is_published' => (bool) $published]
            );
        }
    }
    $db->commit();

    $cleanupPending = false;
    if ($action === 'delete') {
        foreach ($images as $image) {
            foreach ([$image['image_path'], $image['thumbnail_path']] as $path) {
                if ($path && !clinicGalleryDeletePhysicalIfUnused($db, (string) $path)) {
                    $cleanupPending = true;
                }
            }
        }
    }
    successResponse(['count' => count($ids), 'cleanup_pending' => $cleanupPending], 'Bulk gallery action completed');
} catch (Throwable $e) {
    if ($db->inTransaction()) $db->rollBack();
    error_log('Clinic gallery bulk action error: ' . $e->getMessage());
    errorResponse('Could not complete the bulk gallery action.', 500);
}
