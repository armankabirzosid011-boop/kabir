<?php
require_once __DIR__ . '/common.php';

handleCors();
requireMethod('POST');
$admin = clinicGalleryAdmin();
requireCsrfToken();
$id = filter_var(getJsonInput()['id'] ?? null, FILTER_VALIDATE_INT);
if (!$id || $id < 1) errorResponse('A valid image ID is required.', 422);

try {
    $db = Database::getInstance();
    $db->beginTransaction();
    $find = $db->prepare('SELECT * FROM clinic_gallery_images WHERE id = :id FOR UPDATE');
    $find->execute([':id' => $id]);
    $image = $find->fetch(PDO::FETCH_ASSOC);
    if (!$image) errorResponse('Gallery image not found.', 404);
    clinicGalleryAudit($db, $id, $admin, 'delete', [
        'title' => $image['title'],
        'image_path' => $image['image_path'],
        'thumbnail_path' => $image['thumbnail_path'],
    ], null);
    $delete = $db->prepare('DELETE FROM clinic_gallery_images WHERE id = :id');
    $delete->execute([':id' => $id]);
    $db->commit();
    $filesRemoved = clinicGalleryDeletePhysicalIfUnused($db, (string) $image['image_path']);
    if ($image['thumbnail_path'] && $image['thumbnail_path'] !== $image['image_path']) {
        $filesRemoved = clinicGalleryDeletePhysicalIfUnused($db, (string) $image['thumbnail_path']) && $filesRemoved;
    }
    if (!$filesRemoved) {
        error_log('Clinic gallery delete left an orphan file; use the gallery orphan inspection endpoint.');
    }
    successResponse(['id' => $id, 'cleanup_pending' => !$filesRemoved], 'Gallery image deleted');
} catch (Throwable $e) {
    if (isset($db) && $db->inTransaction()) $db->rollBack();
    error_log('Clinic gallery delete error: ' . $e->getMessage());
    errorResponse('Could not delete the gallery image.', 500);
}
