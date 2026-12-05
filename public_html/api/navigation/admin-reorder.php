<?php

require_once __DIR__ . '/bootstrap.php';

handleCors();
requireMethod('POST');

$user = navigationRequireAdmin();
$input = getJsonInput();
$items = $input['items'] ?? null;
if (!is_array($items) || empty($items)) {
    errorResponse('A non-empty items array is required.', 422);
}

try {
    $db = Database::getInstance();
    $db->beginTransaction();
    $check = $db->prepare('SELECT id, sort_order FROM app_navigation_items WHERE id=:id');
    $update = $db->prepare('UPDATE app_navigation_items SET sort_order=:sort_order, section_id=:section_id WHERE id=:id');
    $seen = [];

    foreach ($items as $position => $item) {
        if (!is_array($item) || !isset($item['id'])) {
            throw new InvalidArgumentException('Invalid reorder entry.');
        }
        $id = (int) $item['id'];
        $sectionId = (int) ($item['section_id'] ?? 0);
        $sortOrder = (int) ($item['sort_order'] ?? ($position + 1) * 10);
        if ($id <= 0 || $sectionId <= 0 || isset($seen[$id])) {
            throw new InvalidArgumentException('Invalid or duplicate navigation item.');
        }
        $seen[$id] = true;

        $check->execute([':id' => $id]);
        $old = $check->fetch();
        if (!$old) {
            throw new InvalidArgumentException('Navigation item not found.');
        }
        $sectionCheck = $db->prepare('SELECT id FROM app_navigation_sections WHERE id=:id');
        $sectionCheck->execute([':id' => $sectionId]);
        if (!$sectionCheck->fetchColumn()) {
            throw new InvalidArgumentException('Navigation section not found.');
        }

        $update->execute([
            ':sort_order' => max(0, $sortOrder),
            ':section_id' => $sectionId,
            ':id' => $id,
        ]);
        navigationAudit($db, $user, 'reorder', $id,
            ['sort_order' => (int) $old['sort_order']],
            ['sort_order' => max(0, $sortOrder), 'section_id' => $sectionId]);
    }

    $db->commit();
    successResponse(['updated' => count($seen)], 'Navigation order updated');
} catch (InvalidArgumentException $e) {
    if (isset($db) && $db->inTransaction()) {
        $db->rollBack();
    }
    errorResponse($e->getMessage(), 422);
} catch (Throwable $e) {
    if (isset($db) && $db->inTransaction()) {
        $db->rollBack();
    }
    error_log('navigation/admin-reorder.php: ' . $e->getMessage());
    errorResponse('Unable to reorder navigation items.', 500);
}
