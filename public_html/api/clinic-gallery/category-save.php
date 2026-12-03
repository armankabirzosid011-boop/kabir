<?php
require_once __DIR__ . '/common.php';

handleCors();
requireMethod('POST');
$admin = clinicGalleryAdmin();
requireCsrfToken();
$input = getJsonInput();
$id = isset($input['id']) ? filter_var($input['id'], FILTER_VALIDATE_INT) : null;
$name = trim((string) ($input['name'] ?? ''));
$description = trim((string) ($input['description'] ?? ''));
$sortOrder = filter_var($input['sort_order'] ?? 0, FILTER_VALIDATE_INT);
$active = filter_var($input['is_active'] ?? true, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
if (($id !== null && (!$id || $id < 1)) || $name === '' || mb_strlen($name) > 120
    || mb_strlen($description) > 500 || $sortOrder === false || $sortOrder < 0 || $active === null) {
    errorResponse('Invalid gallery category data.', 422);
}

try {
    $db = Database::getInstance();
    $db->beginTransaction();
    if ($id !== null) {
        $find = $db->prepare('SELECT id, name, description, sort_order, is_active FROM clinic_gallery_categories WHERE id = :id');
        $find->execute([':id' => $id]);
        $old = $find->fetch(PDO::FETCH_ASSOC);
        if (!$old) errorResponse('Gallery category not found.', 404);
        $stmt = $db->prepare('UPDATE clinic_gallery_categories SET name = :name, description = :description, sort_order = :sort_order, is_active = :active WHERE id = :id');
        $stmt->execute([':name' => $name, ':description' => $description ?: null, ':sort_order' => $sortOrder, ':active' => $active ? 1 : 0, ':id' => $id]);
        clinicGalleryAudit($db, null, $admin, 'category_update', $old, [
            'id' => $id, 'name' => $name, 'description' => $description,
            'sort_order' => $sortOrder, 'is_active' => $active,
        ]);
    } else {
        $stmt = $db->prepare('INSERT INTO clinic_gallery_categories (name, description, sort_order, is_active) VALUES (:name, :description, :sort_order, :active)');
        $stmt->execute([':name' => $name, ':description' => $description ?: null, ':sort_order' => $sortOrder, ':active' => $active ? 1 : 0]);
        $id = (int) $db->lastInsertId();
        clinicGalleryAudit($db, null, $admin, 'category_create', null, ['id' => $id, 'name' => $name]);
    }
    $db->commit();
    successResponse(['id' => (int) $id], 'Gallery category saved');
} catch (PDOException $e) {
    if (isset($db) && $db->inTransaction()) $db->rollBack();
    if ((string) $e->getCode() === '23000') errorResponse('A category with this name already exists.', 409);
    error_log('Clinic gallery category save error: ' . $e->getMessage());
    errorResponse('Could not save gallery category.', 500);
} catch (Throwable $e) {
    if (isset($db) && $db->inTransaction()) $db->rollBack();
    error_log('Clinic gallery category save error: ' . $e->getMessage());
    errorResponse('Could not save gallery category.', 500);
}
