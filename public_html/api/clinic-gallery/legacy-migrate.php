<?php
require_once __DIR__ . '/common.php';
require_once __DIR__ . '/../frontpage/storage.php';

handleCors();
requireMethod('POST');
$admin = clinicGalleryAdmin();
requireCsrfToken();

try {
    $db = Database::getInstance();
    $content = loadFrontPageContent($db);
    $photos = $content['siteConfig']['gallerySection']['photos'] ?? [];
    if (!is_array($photos)) errorResponse('Legacy gallery photos are not in the expected format.', 422);

    $migrated = [];
    $skipped = [];
    $failed = [];
    foreach (array_values($photos) as $index => $photo) {
        if (!is_array($photo)) {
            $failed[] = ['index' => $index, 'message' => 'Legacy photo record is invalid.'];
            continue;
        }
        $sourceId = trim((string) ($photo['id'] ?? 'legacy-' . $index));
        if ($sourceId === '') $sourceId = 'legacy-' . $index;
        $exists = $db->prepare('SELECT id FROM clinic_gallery_images WHERE legacy_source_id = :source_id');
        $exists->execute([':source_id' => $sourceId]);
        if ($exists->fetchColumn()) {
            $skipped[] = $sourceId;
            continue;
        }

        $dataUrl = $photo['dataUrl'] ?? $photo['data_url'] ?? '';
        if (!is_string($dataUrl) || $dataUrl === '') {
            $failed[] = ['id' => $sourceId, 'message' => 'Legacy image data is missing.'];
            continue;
        }
        $stored = null;
        try {
            $filename = (string) ($photo['filename'] ?? $photo['title'] ?? 'legacy-gallery-photo');
            $stored = clinicGalleryStoreLegacyDataUrl($dataUrl, $filename);
            $title = trim((string) ($photo['title'] ?? ''));
            $caption = trim((string) ($photo['caption'] ?? ''));
            $captionBn = trim((string) ($photo['captionBn'] ?? $photo['caption_bn'] ?? ''));
            $oldId = filter_var($sourceId, FILTER_VALIDATE_INT);
            $idCollision = false;
            if ($oldId !== false && $oldId !== null && $oldId > 0) {
                $idCheck = $db->prepare('SELECT id FROM clinic_gallery_images WHERE id = :id');
                $idCheck->execute([':id' => $oldId]);
                $idCollision = (bool) $idCheck->fetchColumn();
            }
            $fields = [
                ':legacy_source_id' => $sourceId,
                ':title' => mb_substr($title !== '' ? $title : ($caption !== '' ? $caption : 'Clinic photo'), 0, 255),
                ':caption' => mb_substr($caption, 0, 5000),
                ':caption_bn' => mb_substr($captionBn, 0, 5000),
                ':alt_text' => mb_substr((string) ($photo['altText'] ?? $caption), 0, 255),
                ':image_path' => $stored['image_path'],
                ':thumbnail_path' => $stored['thumbnail_path'],
                ':filename' => $stored['original_filename'],
                ':mime' => $stored['mime_type'],
                ':size' => $stored['size'],
                ':width' => $stored['width'],
                ':height' => $stored['height'],
                ':sort_order' => ($index + 1) * 10,
                ':uploaded_by' => (int) ($admin['id'] ?? 0) ?: null,
            ];
            $db->beginTransaction();
            $idColumn = !$idCollision && $oldId !== false && $oldId !== null && $oldId > 0
                ? ', id' : '';
            $idValue = $idColumn !== '' ? ', :legacy_numeric_id' : '';
            if ($idColumn !== '') $fields[':legacy_numeric_id'] = $oldId;
            $insert = $db->prepare(
                'INSERT INTO clinic_gallery_images '
                . '(legacy_source_id, title, caption, caption_bn, alt_text, image_path, thumbnail_path, '
                . 'original_filename, mime_type, file_size, image_width, image_height, sort_order, '
                . 'is_featured, is_published, uploaded_by' . $idColumn . ') '
                . 'VALUES (:legacy_source_id, :title, :caption, :caption_bn, :alt_text, :image_path, '
                . ':thumbnail_path, :filename, :mime, :size, :width, :height, :sort_order, 0, 1, :uploaded_by'
                . $idValue . ')'
            );
            $insert->execute($fields);
            $newId = (int) $db->lastInsertId();
            if ($newId < 1 && isset($oldId) && $oldId !== false) $newId = (int) $oldId;

            $verifyFile = clinicGallerySafePath($stored['image_path']);
            $verify = $db->prepare('SELECT id FROM clinic_gallery_images WHERE legacy_source_id = :source_id');
            $verify->execute([':source_id' => $sourceId]);
            $verifiedId = (int) $verify->fetchColumn();
            if ($verifyFile === null || $verifiedId < 1) {
                throw new RuntimeException('Migrated image did not pass storage verification.');
            }
            clinicGalleryAudit($db, $verifiedId, $admin, 'legacy_migrate', null, [
                'legacy_source_id' => $sourceId,
                'image_id' => $verifiedId,
            ]);
            $db->commit();
            $migrated[] = ['legacy_id' => $sourceId, 'image_id' => $verifiedId];
        } catch (Throwable $e) {
            if ($db->inTransaction()) $db->rollBack();
            if ($stored !== null) {
                clinicGalleryDeletePhysicalIfUnused($db, $stored['image_path']);
                if ($stored['thumbnail_path'] !== $stored['image_path']) {
                    clinicGalleryDeletePhysicalIfUnused($db, $stored['thumbnail_path']);
                }
            }
            error_log('Clinic gallery legacy photo migration failed for ' . $sourceId . ': ' . $e->getMessage());
            $failed[] = [
                'id' => $sourceId,
                'message' => $e instanceof RuntimeException ? $e->getMessage() : 'This legacy photo could not be migrated.',
            ];
        }
    }
    successResponse([
        'migrated' => $migrated,
        'skipped' => $skipped,
        'failed' => $failed,
        'legacy_total' => count($photos),
    ], 'Legacy Clinic Gallery migration processed');
} catch (Throwable $e) {
    error_log('Clinic gallery legacy migration error: ' . $e->getMessage());
    errorResponse('Could not migrate legacy gallery photos.', 500);
}
