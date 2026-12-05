<?php
require_once __DIR__ . '/../database.php';
require_once __DIR__ . '/../helpers.php';
require_once __DIR__ . '/../auth/middleware.php';

handleCors();
requireMethod('GET');
$user = requireAuth();
requireAnyPermission(['view_finances', 'view_all_finances']);
$patientId = (int) getParam('patient_id', 0);
$paymentId = (int) getParam('payment_id', 0);

try {
    $db = Database::getInstance();
    $where = [];
    $params = [];
    if ($patientId) {
        requirePatientReadScope($user, $patientId, 'view_finances');
        $where[] = 'r.patient_id=:patient_id';
        $params[':patient_id'] = $patientId;
    }
    if ($paymentId) {
        $where[] = 'r.payment_id=:payment_id';
        $params[':payment_id'] = $paymentId;
    }
    $scope = patientScopeFilter($user, $params, 'r.patient_id');
    if ($scope !== null) $where[] = $scope;

    $sql = "
        SELECT r.*, u.full_name AS received_by_name,
               p.full_name AS patient_name, p.register_number,
               pay.transaction_reference, pay.external_reference
        FROM financial_receipts r
        LEFT JOIN users u ON u.id=r.received_by
        LEFT JOIN patients p ON p.id=r.patient_id
        LEFT JOIN payments pay ON pay.id=r.payment_id
    ";
    if ($where) $sql .= ' WHERE ' . implode(' AND ', $where);
    $sql .= ' ORDER BY r.receipt_date DESC, r.id DESC';
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    successResponse(['items' => $stmt->fetchAll()], 'Financial receipts loaded');
} catch (Throwable $e) {
    error_log('Financial receipts error: ' . $e->getMessage());
    errorResponse('Unable to load receipts.', 500);
}
