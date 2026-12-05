<?php
require_once __DIR__ . '/../database.php';
require_once __DIR__ . '/../helpers.php';
require_once __DIR__ . '/../auth/middleware.php';

handleCors();
$user = requireAuth();
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

try {
    $db = Database::getInstance();
    if ($method === 'GET') {
        requirePermission('view_investigation_catalogue');
        $activeOnly = filter_var(getParam('active_only', 'true'), FILTER_VALIDATE_BOOLEAN);
        $where = $activeOnly ? 'WHERE is_active = 1' : '';
        $stmt = $db->prepare("
            SELECT id, test_name, test_category, description, preparation_instructions,
                   sample_type, turnaround_hours, price_snapshot, is_active, created_at, updated_at
            FROM investigation_catalogue
            {$where}
            ORDER BY test_category, test_name
        ");
        $stmt->execute();
        successResponse(['items' => $stmt->fetchAll()], 'Investigation catalogue loaded');
    }

    requireMethod('POST');
    requirePermission('manage_investigation_catalogue');
    $input = getJsonInput();
    $testName = trim((string) ($input['test_name'] ?? $input['testName'] ?? ''));
    if ($testName === '') errorResponse('Test name is required', 422);

    $price = max(0, (float) ($input['price_snapshot'] ?? $input['price'] ?? 0));
    $id = (int) ($input['id'] ?? 0);
    $isActive = filter_var($input['is_active'] ?? true, FILTER_VALIDATE_BOOLEAN);

    if ($id) {
        $stmt = $db->prepare("
            UPDATE investigation_catalogue
            SET test_name=:test_name, test_category=:test_category, description=:description,
                preparation_instructions=:preparation_instructions, sample_type=:sample_type,
                turnaround_hours=:turnaround_hours, price_snapshot=:price_snapshot,
                is_active=:is_active
            WHERE id=:id
        ");
        $stmt->execute([
            ':test_name' => $testName,
            ':test_category' => trim((string) ($input['test_category'] ?? $input['testCategory'] ?? '')) ?: null,
            ':description' => trim((string) ($input['description'] ?? '')) ?: null,
            ':preparation_instructions' => trim((string) ($input['preparation_instructions'] ?? $input['preparationInstructions'] ?? '')) ?: null,
            ':sample_type' => trim((string) ($input['sample_type'] ?? $input['sampleType'] ?? '')) ?: null,
            ':turnaround_hours' => isset($input['turnaround_hours']) ? max(0, (int) $input['turnaround_hours']) : null,
            ':price_snapshot' => $price,
            ':is_active' => $isActive ? 1 : 0,
            ':id' => $id,
        ]);
        logAudit((int) $user['id'], null, 'update', 'investigation_catalogue', $id, null, ['test_name' => $testName]);
        successResponse(['id' => $id], 'Catalogue entry updated');
    }

    $stmt = $db->prepare("
        INSERT INTO investigation_catalogue
            (test_name, test_category, description, preparation_instructions, sample_type,
             turnaround_hours, price_snapshot, is_active, created_by)
        VALUES
            (:test_name, :test_category, :description, :preparation_instructions, :sample_type,
             :turnaround_hours, :price_snapshot, :is_active, :created_by)
    ");
    $stmt->execute([
        ':test_name' => $testName,
        ':test_category' => trim((string) ($input['test_category'] ?? $input['testCategory'] ?? '')) ?: null,
        ':description' => trim((string) ($input['description'] ?? '')) ?: null,
        ':preparation_instructions' => trim((string) ($input['preparation_instructions'] ?? $input['preparationInstructions'] ?? '')) ?: null,
        ':sample_type' => trim((string) ($input['sample_type'] ?? $input['sampleType'] ?? '')) ?: null,
        ':turnaround_hours' => isset($input['turnaround_hours']) ? max(0, (int) $input['turnaround_hours']) : null,
        ':price_snapshot' => $price,
        ':is_active' => $isActive ? 1 : 0,
        ':created_by' => (int) $user['id'],
    ]);
    $catalogueId = (int) $db->lastInsertId();
    logAudit((int) $user['id'], null, 'create', 'investigation_catalogue', $catalogueId, null, ['test_name' => $testName]);
    successResponse(['id' => $catalogueId], 'Catalogue entry created');
} catch (Throwable $e) {
    error_log('investigation catalog: ' . $e->getMessage());
    errorResponse('Unable to process investigation catalogue.', 500);
}
