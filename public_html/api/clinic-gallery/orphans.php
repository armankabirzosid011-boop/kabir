<?php
require_once __DIR__ . '/common.php';

handleCors();
requireMethod('GET', 'POST');
$admin = clinicGalleryAdmin();
if (getMethod() === 'POST') requireCsrfToken();

try {
    $db = Database::getInstance();
    $root = clinicGalleryStorageRoot() . '/clinic-gallery';
    if (!is_dir($root)) {
        successResponse(['files' => [], 'deleted' => 0], 'No gallery storage files found');
    }

    $referenced = $db->query(
        'SELECT image_path AS path FROM clinic_gallery_images UNION '
        . 'SELECT thumbnail_path AS path FROM clinic_gallery_images WHERE thumbnail_path IS NOT NULL'
    )->fetchAll(PDO::FETCH_COLUMN);
    $referenced = array_fill_keys(array_map('strval', $referenced), true);
    $orphans = [];
    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS)
    );
    foreach ($iterator as $file) {
        if (!$file->isFile()) continue;
        $extension = strtolower($file->getExtension());
        if (!in_array($extension, ['jpg', 'jpeg', 'png', 'webp'], true)) continue;
        $relative = 'clinic-gallery/' . str_replace(DIRECTORY_SEPARATOR, '/', substr($file->getPathname(), strlen($root) + 1));
        if (!isset($referenced[$relative])) {
            $orphans[] = [
                'path' => $relative,
                'size' => $file->getSize(),
                'modified_at' => date(DATE_ATOM, $file->getMTime()),
            ];
        }
    }

    if (getMethod() === 'POST') {
        $input = getJsonInput();
        $requested = $input['paths'] ?? [];
        if (($input['confirm'] ?? false) !== true || !is_array($requested) || count($requested) > 200) {
            errorResponse('Explicit confirmation and a list of orphan paths are required.', 422);
        }
        $candidates = array_fill_keys(array_column($orphans, 'path'), true);
        $deleted = 0;
        foreach ($requested as $relative) {
            if (!is_string($relative) || !isset($candidates[$relative])) {
                errorResponse('The orphan file list changed. Refresh and review it again.', 409);
            }
            if (clinicGalleryDeletePhysicalIfUnused($db, $relative)) $deleted++;
        }
        clinicGalleryAudit($db, null, $admin, 'orphan_cleanup', null, ['deleted_count' => $deleted]);
        successResponse(['deleted' => $deleted], 'Confirmed orphan files removed');
    }

    successResponse(['files' => $orphans], 'Gallery orphan files inspected');
} catch (Throwable $e) {
    error_log('Clinic gallery orphan inspection error: ' . $e->getMessage());
    errorResponse('Could not inspect gallery storage.', 500);
}
