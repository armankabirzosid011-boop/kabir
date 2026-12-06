<?php
require_once __DIR__ . '/../database.php';
require_once __DIR__ . '/../helpers.php';
require_once __DIR__ . '/../auth/middleware.php';

handleCors();
requireMethod('GET');
$user = requireAuth();

try {
    $db = Database::getInstance();
    $patientId = (int) getParam('patient_id', 0);
    $where = [];
    $params = [];
    if ($patientId) {
        requirePatientReadScope($user, $patientId, 'view_investigation_orders');
        $where[] = 'i.patient_id=:patient_id';
        $params[':patient_id'] = $patientId;
    } else {
        $scope = patientScopeFilter($user, $params, 'i.patient_id');
        if ($scope !== null) $where[] = $scope;
    }

    $sql = "
        SELECT i.*, p.full_name AS patient_name, p.register_number,
               u.full_name AS ordered_by_name,
               ifl.invoice_id, ifl.invoice_item_id, ifl.fee_snapshot,
               inv.invoice_number, inv.total AS invoice_total, inv.status AS invoice_status,
               inv.paid_amount, inv.due_amount
        FROM investigations i
        LEFT JOIN patients p ON p.id=i.patient_id
        LEFT JOIN users u ON u.id=i.ordered_by
        LEFT JOIN investigation_financial_links ifl ON ifl.investigation_id=i.id
        LEFT JOIN invoices inv ON inv.id=ifl.invoice_id
    ";
    if ($where) $sql .= ' WHERE ' . implode(' AND ', $where);
    $sql .= ' ORDER BY i.ordered_at DESC, i.id DESC';
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    $items = [];
    foreach ($stmt->fetchAll() as $row) {
        $paid = 0.0;
        $refunded = 0.0;
        $invoiceId = (int) ($row['invoice_id'] ?? 0);
        if ($invoiceId) {
            $allocation = $db->prepare('SELECT COALESCE(SUM(allocated_amount),0) FROM payment_allocations WHERE invoice_id=:id');
            $allocation->execute([':id' => $invoiceId]);
            $paid = (float) $allocation->fetchColumn();
            $refund = $db->prepare("SELECT COALESCE(SUM(refund_amount),0) FROM financial_refunds WHERE invoice_id=:id AND status='processed'");
            $refund->execute([':id' => $invoiceId]);
            $refunded = (float) $refund->fetchColumn();
            $receipt = $db->prepare('SELECT id, receipt_number, receipt_date, amount_received, status FROM financial_receipts WHERE invoice_id=:id ORDER BY receipt_date DESC');
            $receipt->execute([':id' => $invoiceId]);
            $row['receipts'] = $receipt->fetchAll();
        } else {
            $row['receipts'] = [];
        }
        $total = $invoiceId ? (float) $row['invoice_total'] : (float) ($row['price_snapshot'] ?? 0);
        $outstanding = max(0, round($total - $paid + $refunded, 2));
        $status = $invoiceId
            ? ($outstanding <= 0.001 ? 'paid' : ($paid > $refunded ? 'partially_paid' : 'invoiced'))
            : 'ordered';
        $row['charge_amount'] = $total;
        $row['amount_paid'] = round($paid - $refunded, 2);
        $row['outstanding'] = $outstanding;
        $row['payment_status'] = $status;
        $row['refund_status'] = $refunded > 0 ? 'partially_refunded' : null;
        $row['invoice_id'] = $invoiceId ?: null;
        $items[] = $row;
    }
    successResponse(['items' => $items], 'Investigation billing records loaded');
} catch (Throwable $e) {
    error_log('Investigation billing list error: ' . $e->getMessage());
    errorResponse('Unable to load investigation billing records.', 500);
}
