<?php
require_once __DIR__ . '/../database.php';
require_once __DIR__ . '/../helpers.php';
require_once __DIR__ . '/../auth/middleware.php';
handleCors();
requireMethod('POST');
$user = requireAuth();
$input = getJsonInput();
$id = (int)($input['id'] ?? null);
if (!$id) errorResponse('Payment ID is required', 400);
try {
    $db = Database::getInstance();
    $stmt = $db->prepare('SELECT * FROM payments WHERE id = :id');
    $stmt->execute([':id' => $id]);
    $existing = $stmt->fetch();
    if (!$existing) errorResponse('Payment not found', 404);
    requirePatientScope($user, (int) $existing['patient_id']);
    requirePermission('request_refunds');
    $reason = trim((string) ($input['reason'] ?? ''));
    if ($reason === '') errorResponse('Refund reason is required', 422);
    $amount = isset($input['amount']) ? round((float) $input['amount'], 2) : (float) $existing['amount'];
    if ($amount <= 0) errorResponse('Refund amount must be greater than zero', 422);
    $db->beginTransaction();
    $stmt = $db->prepare("
        INSERT INTO financial_refunds
            (original_payment_id, patient_id, refund_amount, refund_date, refund_method, reason, status, requested_by)
        VALUES (:payment_id, :patient_id, :amount, NOW(), :method, :reason, 'requested', :actor)
    ");
    $stmt->execute([
        ':payment_id' => $id,
        ':patient_id' => (int) $existing['patient_id'],
        ':amount' => $amount,
        ':method' => strtolower((string) ($existing['payment_method'] ?? 'cash')),
        ':reason' => $reason,
        ':actor' => (int) $user['id'],
    ]);
    $refundId = (int) $db->lastInsertId();
    $db->commit();
    logAudit($user['id'], $existing['patient_id'], 'refund_requested', 'refund', $refundId, null, ['payment_id' => $id, 'amount' => $amount]);
    successResponse(['refund_id' => $refundId], 'Refund request created; original payment preserved');
} catch (\Exception $e) {
    error_log('Delete payment error: ' . $e->getMessage());
    errorResponse('Failed to cancel payment', 500);
}
