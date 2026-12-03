<?php
require_once __DIR__ . '/common.php';

handleCors();
requireMethod('POST');
$admin = clinicGalleryAdmin();
requireCsrfToken();

$files = $_FILES['files'] ?? ($_FILES['file'] ?? null);
if (!is_array($files)) errorResponse('Select one or more images to upload.', 422);
$multiple = is_array($files['name'] ?? null);
$count = $multiple ? count($files['name']) : 1;
if ($count < 1 || $count > 20) errorResponse('Upload between 1 and 20 images at a time.', 422);
$categoryId = filter_var($_POST['category_id'] ?? null, FILTER_VALIDATE_INT);
$categoryId = $categoryId === false || $categoryId < 1 ? null : $categoryId;

try {
    $db = Database::getInstance();
    if ($categoryId !== null) {
        $category = $db->prepare('SELECT id FROM clinic_gallery_categories WHERE id = :id AND is_active = 1');
        $category->execute([':id' => $categoryId]);
        if (!$category->fetchColumn()) errorResponse('Select an active gallery category.', 422);
    }

    $nextOrder = (int) $db->query('SELECT COALESCE(MAX(sort_order), 0) + 10 FROM clinic_gallery_images')->fetchColumn();
    $uploaded = [];
    $failed = [];
    $insert = $db->prepare(
        'INSERT INTO clinic_gallery_images '
        . '(title, caption, caption_bn, alt_text, category_id, image_path, thumbnail_path, original_filename, '
        . 'mime_type, file_size, image_width, image_height, sort_order, uploaded_by) '
        . 'VALUES (:title, :caption, :caption_bn, :alt_text, :category_id, :image_path, :thumbnail_path, '
        . ':original_filename, :mime_type, :file_size, :width, :height, :sort_order, :uploaded_by)'
    );

    for ($index = 0; $index < $count; $index++) {
        $file = $multiple
            ? [
                'name' => $files['name'][$index] ?? '',
                'type' => $files['type'][$index] ?? '',
                'tmp_name' => $files['tmp_name'][$index] ?? '',
                'error' => $files['error'][$index] ?? UPLOAD_ERR_NO_FILE,
                'size' => $files['size'][$index] ?? 0,
            ]
            : $files;
        $stored = null;
        $db->beginTransaction();
        try {
            $stored = clinicGalleryStoreUpload($file);
            $title = pathinfo($stored['original_filename'], PATHINFO_FILENAME);
            $insert->execute([
                ':title' => mb_substr($title, 0, 255),
                ':caption' => '',
                ':caption_bn' => '',
                ':alt_text' => mb_substr($title, 0, 255),
                ':category_id' => $categoryId,
                ':image_path' => $stored['image_path'],
                ':thumbnail_path' => $stored['thumbnail_path'],
                ':original_filename' => $stored['original_filename'],
                ':mime_type' => $stored['mime_type'],
                ':file_size' => $stored['size'],
                ':width' => $stored['width'],
                ':height' => $stored['height'],
                ':sort_order' => $nextOrder,
                ':uploaded_by' => (int) ($admin['id'] ?? 0) ?: null,
            ]);
            $id = (int) $db->lastInsertId();
            clinicGalleryAudit($db, $id, $admin, 'upload', null, [
                'filename' => $stored['original_filename'],
                'mime_type' => $stored['mime_type'],
                'file_size' => $stored['size'],
            ]);
            $db->commit();
            $uploaded[] = ['id' => $id, 'name' => $stored['original_filename']];
            $nextOrder += 10;
        } catch (Throwable $e) {
            if ($db->inTransaction()) $db->rollBack();
            if ($stored !== null) {
                foreach (array_unique([$stored['image_path'], $stored['thumbnail_path']]) as $path) {
                    clinicGalleryDeletePhysicalIfUnused($db, $path);
                }
            }
            $failed[] = [
                'name' => is_string($file['name'] ?? null) ? (string) $file['name'] : 'Unknown file',
                'message' => $e instanceof RuntimeException ? $e->getMessage() : 'This image could not be uploaded.',
            ];
            if (!$e instanceof RuntimeException) {
                error_log('Clinic gallery image upload failed: ' . $e->getMessage());
            }
        }
    }
    successResponse(['uploaded' => $uploaded, 'failed' => $failed], 'Gallery upload processed');
} catch (Throwable $e) {
    error_log('Clinic gallery upload error: ' . $e->getMessage());
    errorResponse('Could not process gallery uploads.', 500);
}
