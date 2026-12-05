<?php
require_once __DIR__ . '/../database.php';
require_once __DIR__ . '/../helpers.php';
require_once __DIR__ . '/../auth/middleware.php';
handleCors();
requireMethod('POST');
$user = requireAuth();
requirePermission('manage_other_payment_categories');
try {
    $db = Database::getInstance();
    $db->beginTransaction();
    $sql = file_get_contents(__DIR__ . '/other-migration.sql');
    if (!is_string($sql) || trim($sql) === '') throw new RuntimeException('Other payment migration unavailable.');
    foreach (array_filter(array_map('trim', preg_split('/;\s*(?:\r?\n|$)/', $sql) ?: [])) as $statement) {
        if ($statement !== '') $db->exec($statement);
    }
    $seed = [
        'Admission Fee' => [500, 'editable'],
        'Registration Fee' => [200, 'fixed'],
        'Bed Charge (per day)' => [800, 'editable'],
        'Attendant Charge' => [300, 'editable'],
        'Medical Certificate' => [500, 'editable'],
        'Report Collection Fee' => [100, 'editable'],
    ];
    $insert = $db->prepare("
        INSERT IGNORE INTO financial_payment_categories
            (category_name, default_amount, amount_mode, patient_required, invoice_required, is_active, created_by)
        VALUES (:name, :amount, :mode, 1, 1, 1, :actor)
    ");
    foreach ($seed as $name => [$amount, $mode]) {
        $insert->execute([':name' => $name, ':amount' => $amount, ':mode' => $mode, ':actor' => (int) $user['id']]);
    }
    $db->commit();
    logAudit((int) $user['id'], null, 'migrate', 'other_payments', null, null, ['migration' => 'other payment categories']);
    successResponse(['migrated' => true], 'Other payment migration completed');
} catch (Throwable $e) {
    if ($db->inTransaction()) $db->rollBack();
    error_log('Other payment migration failed: ' . $e->getMessage());
    errorResponse('Other payment migration failed.', 500);
}
