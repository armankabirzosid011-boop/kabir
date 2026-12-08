<?php
/**
 * Create Investigation API
 * 
 * POST /api/investigations/create.php
 */

require_once __DIR__ . '/../database.php';
require_once __DIR__ . '/../helpers.php';
require_once __DIR__ . '/../auth/middleware.php';
require_once __DIR__ . '/../doctor_identity.php';

handleCors();
requireMethod('POST');

$user = requireAuth();
$input = getJsonInput();

$missing = validateRequired($input, ['patient_id', 'test_name']);
if ($missing) {
    errorResponse('Missing required fields', 400, ['missing_fields' => $missing]);
}
requirePatientScope($user, (int) $input['patient_id']);

try {
    $db = Database::getInstance();
    $db->beginTransaction();

    $orderingProfile = null;
    $orderingProfileId = (int) (
        $input['ordering_doctor_profile_id']
        ?? $input['orderingDoctorProfileId']
        ?? 0
    );
    if ($orderingProfileId > 0) {
        $orderingProfile = requireDoctorAction($db, $user, [
            'doctor_profile_id' => $orderingProfileId,
        ]);
    }
    
    // Verify patient exists
    $check = $db->prepare('SELECT id FROM patients WHERE id = :id');
    $check->execute([':id' => (int)$input['patient_id']]);
    if (!$check->fetch()) {
        errorResponse('Patient not found', 404);
    }
    
    requirePermission('order_investigations');
    $testId = (int) ($input['test_id'] ?? 0);
    $priceSnapshot = null;
    $testName = trim((string) $input['test_name']);
    if ($testId > 0) {
        $catalogueStmt = $db->prepare('SELECT * FROM investigation_catalogue WHERE id=:id AND is_active=1');
        $catalogueStmt->execute([':id' => $testId]);
        $catalogue = $catalogueStmt->fetch();
        if (!$catalogue) throw new InvalidArgumentException('The selected investigation test is unavailable.');
        $testName = (string) $catalogue['test_name'];
        $priceSnapshot = (float) $catalogue['price_snapshot'];
    } elseif (isset($input['price_snapshot'])) {
        $priceSnapshot = max(0, (float) $input['price_snapshot']);
    }

    $sourceType = strtolower(trim((string) ($input['source_type'] ?? 'opd')));
    if (!in_array($sourceType, ['opd', 'emergency', 'ward', 'walk_in', 'follow_up'], true)) {
        $sourceType = 'opd';
    }
    $priority = strtolower(trim((string) ($input['priority'] ?? 'routine')));
    if (!in_array($priority, ['routine', 'urgent', 'stat'], true)) $priority = 'routine';

    $idempotencyKey = trim((string) ($input['idempotency_key'] ?? ''));
    if ($idempotencyKey !== '') {
        $existingStmt = $db->prepare("
            SELECT * FROM investigations
            WHERE patient_id=:patient_id AND test_name=:test_name
              AND ordered_at >= DATE_SUB(NOW(), INTERVAL 10 MINUTE)
              AND status!='cancelled'
              AND created_by=:actor
            LIMIT 1
        ");
        $existingStmt->execute([
            ':patient_id' => (int) $input['patient_id'],
            ':test_name' => $testName,
            ':actor' => (int) $user['id'],
        ]);
        $existing = $existingStmt->fetch();
        if ($existing) {
            $db->commit();
            successResponse($existing, 'Existing investigation order reused');
        }
    }

    $stmt = $db->prepare('
        INSERT INTO investigations (
            patient_id, visit_id, appointment_id, admission_id, encounter_id,
            test_id, test_name, test_category, instructions, status, ordered_by,
            source_type, priority, price_snapshot, payment_status
        )
        VALUES (
            :patient_id, :visit_id, :appointment_id, :admission_id, :encounter_id,
            :test_id, :test_name, :test_category, :instructions, :status, :ordered_by,
            :source_type, :priority, :price_snapshot, :payment_status
        )
    ');
    
    $stmt->execute([
        ':patient_id' => (int)$input['patient_id'],
        ':visit_id' => isset($input['visit_id']) ? (int)$input['visit_id'] : null,
        ':appointment_id' => isset($input['appointment_id']) ? (int)$input['appointment_id'] : null,
        ':admission_id' => isset($input['admission_id']) ? (int)$input['admission_id'] : null,
        ':encounter_id' => isset($input['encounter_id']) ? (int)$input['encounter_id'] : null,
        ':test_id' => $testId ?: null,
        ':test_name' => $testName,
        ':test_category' => $input['test_category'] ?? ($catalogue['test_category'] ?? null),
        ':instructions' => $input['instructions'] ?? null,
        ':status' => 'ordered',
        ':ordered_by' => $user['id'],
        ':source_type' => $sourceType,
        ':priority' => $priority,
        ':price_snapshot' => $priceSnapshot,
        ':payment_status' => 'unpaid',
    ]);
    
    $investigationId = (int)$db->lastInsertId();
    if ($orderingProfile
        && doctorIdentityTableColumnExists($db, 'investigations', 'ordering_doctor_profile_id')) {
        $db->prepare(
            'UPDATE investigations SET ordering_doctor_profile_id=:doctor_profile_id WHERE id=:id'
        )->execute([
            ':doctor_profile_id' => (int) $orderingProfile['id'],
            ':id' => $investigationId,
        ]);
    }
    $db->prepare("
        INSERT INTO investigation_events
            (investigation_id, actor_user_id, action, previous_status, new_status, metadata)
        VALUES (:investigation_id, :actor, 'created', NULL, 'ordered', :metadata)
    ")->execute([
        ':investigation_id' => $investigationId,
        ':actor' => (int) $user['id'],
        ':metadata' => json_encode(['source_type' => $sourceType, 'priority' => $priority]),
    ]);
    
    // Fetch created investigation
    $fetchStmt = $db->prepare('SELECT * FROM investigations WHERE id = :id');
    $fetchStmt->execute([':id' => $investigationId]);
    $investigation = $fetchStmt->fetch();
    
    $db->commit();
    logAudit($user['id'], $input['patient_id'], 'create', 'investigation', $investigationId);
    
    successResponse($investigation, 'Investigation ordered successfully');
    
} catch (\InvalidArgumentException $e) {
    if (isset($db) && $db->inTransaction()) $db->rollBack();
    errorResponse($e->getMessage(), 422);
} catch (\Throwable $e) {
    if (isset($db) && $db->inTransaction()) $db->rollBack();
    error_log('Create investigation error: ' . $e->getMessage());
    errorResponse('Failed to order investigation', 500);
}
