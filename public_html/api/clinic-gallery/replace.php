<?php
require_once __DIR__ . '/common.php';

handleCors();
requireMethod('POST');
$admin = clinicGalleryAdmin();
requireCsrfToken();
$id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
if (!$id || $id < 1) errorResponse('A valid image ID is required.', 422);
$file = $_FILES['file'] ?? null;
if (!is_array($file)) errorResponse('Select a replacement image.', 422);
$stored = null;

try {
    $db = Database::getInstance();
    $db->beginTransaction();
    $find = $db->prepare('SELECT * FROM clinic_gallery_images WHERE id = :id FOR UPDATE');
    $find->execute([':id' => $id]);
    $old = $find->fetch(PDO::FETCH_ASSOC);
    if (!$old) {
        $db->rollBack();
        errorResponse('Gallery image not found.', 404);
    }
    $stored = clinicGalleryStoreUpload($file);
    $stmt = $db->prepare(
        'UPDATE clinic_gallery_images SET image_path = :image_path, thumbnail_path = :thumbnail_path, '
        . 'original_filename = :filename, mime_type = :mime, file_size = :size, image_width = :width, '
        . 'image_height = :height WHERE id = :id'
    );
    $stmt->execute([
        ':image_path' => $stored['image_path'], ':thumbnail_path' => $stored['thumbnail_path'],
        ':filename' => $stored['original_filename'], ':mime' => $stored['mime_type'],
        ':size' => $stored['size'], ':width' => $stored['width'], ':height' => $stored['height'],
        ':id' => $id,
    ]);
    clinicGalleryAudit($db, $id, $admin, 'replace', [
        'image_path' => $old['image_path'],
        'thumbnail_path' => $old['thumbnail_path'],
    ], [
        'mime_type' => $stored['mime_type'],
        'file_size' => $stored['size'],
    ]);
    $db->commit();
    $cleanup = true;
    try {
        foreach ([$old['thumbnail_path'], $old['image_path']] as $oldPath) {
            if ($oldPath && $oldPath !== $stored['image_path'] && $oldPath !== $stored['thumbnail_path']) {
                $cleanup = clinicGalleryDeletePhysicalIfUnused($db, (string) $oldPath) && $cleanup;
            }
        }
    } catch (Throwable $cleanupError) {
        $cleanup = false;
        error_log('Clinic gallery replacement cleanup failed: ' . $cleanupError->getMessage());
    }
    successResponse(['id' => $id, 'cleanup_pending' => !$cleanup], 'Gallery image replaced');
} catch (Throwable $e) {
    if (isset($db) && $db->inTransaction()) $db->rollBack();
    if ($stored !== null) {
        try {
            clinicGalleryDeletePhysicalIfUnused(Database::getInstance(), $stored['image_path']);
            if ($stored['thumbnail_path'] !== $stored['image_path']) {
                clinicGalleryDeletePhysicalIfUnused(Database::getInstance(), $stored['thumbnail_path']);
            }
        } catch (Throwable $cleanupError) {
            error_log('Clinic gallery failed replacement cleanup: ' . $cleanupError->getMessage());
        }
    }
    error_log('Clinic gallery replacement error: ' . $e->getMessage());
    errorResponse($e instanceof RuntimeException ? $e->getMessage() : 'Could not replace the gallery image.', 500);
}
