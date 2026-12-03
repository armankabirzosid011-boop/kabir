<?php
require_once __DIR__ . '/common.php';

handleCors();
requireMethod('POST');
$admin = clinicGalleryAdmin();
requireCsrfToken();
$input = getJsonInput();
$id = filter_var($input['id'] ?? null, FILTER_VALIDATE_INT);
if (!$id || $id < 1) errorResponse('A valid image ID is required.', 422);

$title = trim((string) ($input['title'] ?? ''));
$caption = trim((string) ($input['caption'] ?? ''));
$captionBn = trim((string) ($input['caption_bn'] ?? ''));
$altText = trim((string) ($input['alt_text'] ?? ''));
$categoryId = filter_var($input['category_id'] ?? null, FILTER_VALIDATE_INT);
$categoryId = $categoryId === false || $categoryId < 1 ? null : $categoryId;
$sortOrder = filter_var($input['sort_order'] ?? 0, FILTER_VALIDATE_INT);
$featured = filter_var($input['is_featured'] ?? false, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
$published = filter_var($input['is_published'] ?? false, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
if (mb_strlen($title) > 255 || mb_strlen($caption) > 5000 || mb_strlen($captionBn) > 5000
    || mb_strlen($altText) > 255 || $sortOrder === false || $sortOrder < 0
    || $featured === null || $published === null) {
    errorResponse('Invalid image metadata.', 422);
}

try {
    $db = Database::getInstance();
    $db->beginTransaction();
    if ($categoryId !== null) {
        $category = $db->prepare('SELECT id FROM clinic_gallery_categories WHERE id = :id');
        $category->execute([':id' => $categoryId]);
        if (!$category->fetchColumn()) errorResponse('Gallery category not found.', 422);
    }
    $find = $db->prepare('SELECT id, title, caption, caption_bn, alt_text, category_id, sort_order, is_featured, is_published FROM clinic_gallery_images WHERE id = :id FOR UPDATE');
    $find->execute([':id' => $id]);
    $old = $find->fetch(PDO::FETCH_ASSOC);
    if (!$old) errorResponse('Gallery image not found.', 404);
    $stmt = $db->prepare(
        'UPDATE clinic_gallery_images SET title = :title, caption = :caption, caption_bn = :caption_bn, '
        . 'alt_text = :alt_text, category_id = :category_id, sort_order = :sort_order, '
        . 'is_featured = :featured, is_published = :published WHERE id = :id'
    );
    $stmt->execute([
        ':title' => $title, ':caption' => $caption, ':caption_bn' => $captionBn,
        ':alt_text' => $altText, ':category_id' => $categoryId, ':sort_order' => $sortOrder,
        ':featured' => $featured ? 1 : 0, ':published' => $published ? 1 : 0, ':id' => $id,
    ]);
    clinicGalleryAudit($db, $id, $admin, 'update', $old, [
        'title' => $title, 'caption' => $caption, 'caption_bn' => $captionBn,
        'alt_text' => $altText, 'category_id' => $categoryId, 'sort_order' => $sortOrder,
        'is_featured' => $featured, 'is_published' => $published,
    ]);
    $db->commit();
    successResponse(['id' => $id], 'Gallery image updated');
} catch (Throwable $e) {
    if (isset($db) && $db->inTransaction()) $db->rollBack();
    error_log('Clinic gallery update error: ' . $e->getMessage());
    errorResponse('Could not update the gallery image.', 500);
}
