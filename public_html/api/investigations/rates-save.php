<?php
require_once __DIR__ . '/../database.php';
require_once __DIR__ . '/../helpers.php';
require_once __DIR__ . '/../auth/middleware.php';

handleCors();
requireMethod('POST');
$user = requireAuth();
$input = getJsonInput();
$name = trim((string) ($input['test_name'] ?? $input['name'] ?? ''));
$price = round((float) ($input['price'] ?? $input['current_price'] ?? $input['price_snapshot'] ?? 0), 2);
if ($name === '' || $price < 0) errorResponse('Test name and a valid non-negative price are required.', 422);

try {
    requirePermission('manage_investigation_catalogue');
    $db = Database::getInstance();
    $db->beginTransaction();
    $id = (int) ($input['id'] ?? 0);
    $active = filter_var($input['is_active'] ?? true, FILTER_VALIDATE_BOOLEAN);
    if ($id) {
        $check = $db->prepare('SELECT * FROM investigation_catalogue WHERE id=:id');
        $check->execute([':id' => $id]);
        $existing = $check->fetch();
        if (!$existing) throw new InvalidArgumentException('Investigation rate not found.');
        $db->prepare("
            UPDATE investigation_catalogue
            SET test_name=:name, test_category=:category, description=:description,
                preparation_instructions=:preparation, sample_type=:sample_type,
                turnaround_hours=:turnaround, price_snapshot=:price, is_active=:active
            WHERE id=:id
        ")->execute([
            ':name' => $name,
            ':category' => trim((string) ($input['test_category'] ?? $input['category'] ?? '')) ?: null,
            ':description' => trim((string) ($input['description'] ?? '')) ?: null,
            ':preparation' => trim((string) ($input['preparation_instructions'] ?? '')) ?: null,
            ':sample_type' => trim((string) ($input['sample_type'] ?? '')) ?: null,
            ':turnaround' => isset($input['turnaround_hours']) ? max(0, (int) $input['turnaround_hours']) : null,
            ':price' => $price,
            ':active' => $active ? 1 : 0,
            ':id' => $id,
        ]);
    } else {
        $db->prepare("
            INSERT INTO investigation_catalogue
                (test_name, test_category, description, preparation_instructions, sample_type,
                 turnaround_hours, price_snapshot, is_active, created_by)
            VALUES
                (:name, :category, :description, :preparation, :sample_type,
                 :turnaround, :price, :active, :actor)
        ")->execute([
            ':name' => $name,
            ':category' => trim((string) ($input['test_category'] ?? $input['category'] ?? '')) ?: null,
            ':description' => trim((string) ($input['description'] ?? '')) ?: null,
            ':preparation' => trim((string) ($input['preparation_instructions'] ?? '')) ?: null,
            ':sample_type' => trim((string) ($input['sample_type'] ?? '')) ?: null,
            ':turnaround' => isset($input['turnaround_hours']) ? max(0, (int) $input['turnaround_hours']) : null,
            ':price' => $price,
            ':active' => $active ? 1 : 0,
            ':actor' => (int) $user['id'],
        ]);
        $id = (int) $db->lastInsertId();
    }

    $db->prepare("
        INSERT INTO investigation_rate_versions
            (catalogue_id, test_name, test_code, price, currency, effective_start,
             effective_end, is_active, changed_by)
        VALUES
            (:catalogue_id, :test_name, :test_code, :price, 'BDT', :effective_start,
             NULL, :active, :actor)
    ")->execute([
        ':catalogue_id' => $id,
        ':test_name' => $name,
        ':test_code' => trim((string) ($input['test_code'] ?? '')) ?: null,
        ':price' => $price,
        ':effective_start' => trim((string) ($input['effective_start'] ?? date('Y-m-d'))),
        ':active' => $active ? 1 : 0,
        ':actor' => (int) $user['id'],
    ]);
    $db->commit();
    logAudit((int) $user['id'], null, 'investigation_rate_saved', 'investigation_catalogue', $id, null, ['test_name' => $name, 'price' => $price]);
    successResponse(['id' => $id], 'Investigation rate saved');
} catch (InvalidArgumentException $e) {
    if (isset($db) && $db->inTransaction()) $db->rollBack();
    errorResponse($e->getMessage(), 422);
} catch (Throwable $e) {
    if (isset($db) && $db->inTransaction()) $db->rollBack();
    error_log('Investigation rate save error: ' . $e->getMessage());
    errorResponse('Unable to save investigation rate.', 500);
}
