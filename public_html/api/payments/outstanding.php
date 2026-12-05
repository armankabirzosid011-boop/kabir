<?php
require_once __DIR__ . '/../database.php';
require_once __DIR__ . '/../helpers.php';
require_once __DIR__ . '/../auth/middleware.php';

handleCors();
requireMethod('GET');
$user = requireAuth();
requireAnyPermission(['view_finances', 'view_all_finances']);
$pagination = getPaginationParams();

try {
    $db = Database::getInstance();
    $patientId = (int) getParam('patientId', getParam('patient_id', 0));
    $status = strtolower(trim((string) getParam('payment_status', getParam('status', ''))));
    $where = ["i.status NOT IN ('cancelled','paid')"];
    $params = [];

    if ($patientId) {
        $where[] = 'i.patient_id = :patient_id';
        $params[':patient_id'] = $patientId;
        requirePatientReadScope($user, $patientId, 'view_finances');
    } else {
        $scope = patientScopeFilter($user, $params, 'i.patient_id');
        if ($scope !== null) $where[] = $scope;
    }

    $invoiceNumber = trim((string) getParam('invoice_number', getParam('invoiceNumber', '')));
    if ($invoiceNumber !== '') {
        $where[] = 'i.invoice_number LIKE :invoice_number';
        $params[':invoice_number'] = '%' . $invoiceNumber . '%';
    }

    $search = trim((string) getParam('search', ''));
    if ($search !== '') {
        $where[] = '(p.full_name LIKE :search OR p.register_number LIKE :search OR p.phone LIKE :search)';
        $params[':search'] = '%' . $search . '%';
    }

    $dateFrom = trim((string) getParam('date_from', ''));
    if ($dateFrom !== '') {
        $where[] = 'i.invoice_date >= :date_from';
        $params[':date_from'] = $dateFrom;
    }
    $dateTo = trim((string) getParam('date_to', ''));
    if ($dateTo !== '') {
        $where[] = 'i.invoice_date <= :date_to';
        $params[':date_to'] = $dateTo;
    }

    $allocSql = "(SELECT COALESCE(SUM(pa.allocated_amount),0) FROM payment_allocations pa WHERE pa.invoice_id=i.id)";
    $refundSql = "(SELECT COALESCE(SUM(fr.refund_amount),0) FROM financial_refunds fr WHERE fr.invoice_id=i.id AND fr.status='processed')";
    $sql = "
        SELECT i.id, i.patient_id, i.invoice_number, i.invoice_date, i.due_date, i.total, i.status,
               i.currency, i.source_module,
               p.full_name AS patient_name, p.register_number, p.phone,
               {$allocSql} AS allocated_amount,
               {$refundSql} AS refunded_amount,
               GREATEST(i.total - {$allocSql} + {$refundSql}, 0) AS outstanding_amount,
               (SELECT MAX(pay.payment_date) FROM payment_allocations pa
                JOIN payments pay ON pay.id=pa.payment_id WHERE pa.invoice_id=i.id) AS last_payment_date
        FROM invoices i
        LEFT JOIN patients p ON p.id=i.patient_id
        WHERE " . implode(' AND ', $where);

    $scopeParams = $params;
    $countStmt = $db->prepare("SELECT COUNT(*) FROM invoices i LEFT JOIN patients p ON p.id=i.patient_id WHERE " . implode(' AND ', $where));
    $countStmt->execute($params);
    $total = (int) $countStmt->fetchColumn();

    $sql .= " ORDER BY GREATEST(i.total - {$allocSql} + {$refundSql}, 0) DESC,
              i.invoice_date DESC
              LIMIT :limit OFFSET :offset";
    $stmt = $db->prepare($sql);
    foreach ($params as $key => $value) $stmt->bindValue($key, $value);
    $stmt->bindValue(':limit', $pagination['limit'], PDO::PARAM_INT);
    $stmt->bindValue(':offset', $pagination['offset'], PDO::PARAM_INT);
    $stmt->execute();

    $items = [];
    foreach ($stmt->fetchAll() as $row) {
        $totalAmount = (float) $row['total'];
        $allocated = (float) $row['allocated_amount'];
        $refunded = (float) $row['refunded_amount'];
        $outstanding = max(0, round($totalAmount - $allocated + $refunded, 2));
        if ($outstanding <= 0) continue;
        $paymentStatus = 'outstanding';
        if ($allocated > 0 && $outstanding > 0) $paymentStatus = 'partial';
        if ($row['due_date'] && $row['due_date'] < date('Y-m-d') && $outstanding > 0) $paymentStatus = 'overdue';
        if ($status !== '' && $status !== $paymentStatus) continue;

        $items[] = [
            'invoice_id' => (int) $row['id'],
            'invoice_number' => $row['invoice_number'],
            'invoice_date' => $row['invoice_date'],
            'due_date' => $row['due_date'],
            'patient_id' => $row['patient_id'] ?? null,
            'patient_name' => $row['patient_name'],
            'register_number' => $row['register_number'],
            'phone' => $row['phone'],
            'total_billed' => round($totalAmount, 2),
            'total_paid' => round($allocated, 2),
            'refunded_amount' => round($refunded, 2),
            'advance_credit' => 0,
            'balance_due' => $outstanding,
            'payment_status' => $paymentStatus,
            'last_payment_date' => $row['last_payment_date'],
            'currency' => $row['currency'] ?: 'BDT',
            'source_module' => $row['source_module'],
        ];
    }

    paginatedResponse($items, $total, $pagination['page'], $pagination['limit']);
} catch (Throwable $e) {
    error_log('Outstanding balances error: ' . $e->getMessage());
    errorResponse('Failed to fetch outstanding balances', 500);
}
