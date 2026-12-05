<?php
require_once __DIR__ . "/../database.php";
require_once __DIR__ . "/../helpers.php";
require_once __DIR__ . "/../auth/middleware.php";
handleCors();
requireMethod("GET");
$user = requireAuth();
requireAnyPermission(['view_total_income', 'view_financial_reports', 'view_all_finances']);
try {
    $db = Database::getInstance();
    $from = trim((string) getParam("from", ""));
    $to = trim((string) getParam("to", ""));
    $providerId = (int) getParam("provider_id", 0);
    $paymentMethod = strtolower(trim((string) getParam("payment_method", "")));

    if ($from !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}(?:[T ]\d{2}:\d{2}(?::\d{2})?)?$/', $from)) {
        errorResponse('Invalid from date.', 422);
    }
    if ($to !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}(?:[T ]\d{2}:\d{2}(?::\d{2})?)?$/', $to)) {
        errorResponse('Invalid to date.', 422);
    }
    if ($providerId && !hasPermission($user, 'view_provider_income')) {
        errorResponse('You do not have permission to view provider-wise income.', 403);
    }

    $paymentParams = [];
    $paymentWhere = ["p.status='completed'"];
    if ($from !== '') {
        $paymentWhere[] = "p.payment_date >= :from";
        $paymentParams[':from'] = strlen($from) === 10 ? $from . ' 00:00:00' : str_replace('T', ' ', $from);
    }
    if ($to !== '') {
        $paymentWhere[] = "p.payment_date < :to";
        $paymentParams[':to'] = strlen($to) === 10
            ? date('Y-m-d 00:00:00', strtotime($to . ' +1 day'))
            : str_replace('T', ' ', $to);
    }
    if ($paymentMethod !== '') {
        $paymentWhere[] = "p.payment_method=:payment_method";
        $paymentParams[':payment_method'] = $paymentMethod;
    }

    $scopeParams = [];
    $scope = patientScopeFilter($user, $scopeParams, 'p.patient_id');
    if ($scope !== null) $paymentWhere[] = $scope;

    $paymentSqlWhere = implode(' AND ', $paymentWhere);
    $paymentStmt = $db->prepare("
        SELECT COUNT(*) AS transaction_count,
               COALESCE(SUM(p.amount),0) AS payments_received,
               COALESCE(AVG(p.amount),0) AS average_payment
        FROM payments p
        WHERE {$paymentSqlWhere}
    ");
    $paymentStmt->execute(array_merge($paymentParams, $scopeParams));
    $payments = $paymentStmt->fetch();

    $refundWhere = ["fr.status='processed'"];
    $refundParams = [];
    if ($from !== '') {
        $refundWhere[] = "fr.processed_at>=:refund_from";
        $refundParams[':refund_from'] = strlen($from) === 10 ? $from . ' 00:00:00' : str_replace('T', ' ', $from);
    }
    if ($to !== '') {
        $refundWhere[] = "fr.processed_at<:refund_to";
        $refundParams[':refund_to'] = strlen($to) === 10 ? date('Y-m-d 00:00:00', strtotime($to . ' +1 day')) : str_replace('T', ' ', $to);
    }
    $refundStmt = $db->prepare("
        SELECT COUNT(*) AS refund_count,
               COALESCE(SUM(fr.refund_amount),0) AS completed_refunds
        FROM financial_refunds fr
        WHERE " . implode(' AND ', $refundWhere)
    );
    $refundStmt->execute($refundParams);
    $refunds = $refundStmt->fetch();

    $invoiceWhere = ["i.status!='cancelled'"];
    $invoiceParams = [];
    if ($from !== '') {
        $invoiceWhere[] = 'i.invoice_date>=:invoice_from';
        $invoiceParams[':invoice_from'] = strlen($from) === 10 ? $from : substr(str_replace('T', ' ', $from), 0, 10);
    }
    if ($to !== '') {
        $invoiceWhere[] = 'i.invoice_date<=:invoice_to';
        $invoiceParams[':invoice_to'] = strlen($to) === 10 ? $to : substr(str_replace('T', ' ', $to), 0, 10);
    }
    $invoiceScopeParams = [];
    $invoiceScope = patientScopeFilter($user, $invoiceScopeParams, 'i.patient_id');
    if ($invoiceScope !== null) $invoiceWhere[] = $invoiceScope;
    $invoiceStmt = $db->prepare("
        SELECT COALESCE(SUM(i.total),0) AS gross_charges,
               COALESCE(SUM(GREATEST(i.total
                   - (SELECT COALESCE(SUM(pa.allocated_amount),0) FROM payment_allocations pa WHERE pa.invoice_id=i.id)
                   + (SELECT COALESCE(SUM(fr.refund_amount),0) FROM financial_refunds fr WHERE fr.invoice_id=i.id AND fr.status='processed'),0)),0) AS outstanding
        FROM invoices i
        WHERE " . implode(' AND ', $invoiceWhere)
    );
    $invoiceStmt->execute(array_merge($invoiceParams, $invoiceScopeParams));
    $invoices = $invoiceStmt->fetch();

    $advanceStmt = $db->prepare("
        SELECT COALESCE(SUM(p.amount),0) AS advance_received,
               COALESCE(SUM(COALESCE(p.unallocated_amount,p.amount)),0) AS available_advance
        FROM payments p
        WHERE p.status='completed' AND p.payment_type='advance'
    ");
    $advanceParams = [];
    $advanceScope = patientScopeFilter($user, $advanceParams, 'p.patient_id');
    if ($advanceScope !== null) {
        $advanceStmt = $db->prepare("
            SELECT COALESCE(SUM(p.amount),0) AS advance_received,
                   COALESCE(SUM(COALESCE(p.unallocated_amount,p.amount)),0) AS available_advance
            FROM payments p
            WHERE p.status='completed' AND p.payment_type='advance' AND " . $advanceScope
        );
    }
    $advanceStmt->execute($advanceParams);
    $advances = $advanceStmt->fetch();

    $methodWhere = ["p.status='completed'"];
    $methodParams = [];
    if ($from !== '') {
        $methodWhere[] = "p.payment_date>=:method_from";
        $methodParams[':method_from'] = strlen($from) === 10 ? $from . ' 00:00:00' : str_replace('T', ' ', $from);
    }
    if ($to !== '') {
        $methodWhere[] = "p.payment_date<:method_to";
        $methodParams[':method_to'] = strlen($to) === 10 ? date('Y-m-d 00:00:00', strtotime($to . ' +1 day')) : str_replace('T', ' ', $to);
    }
    $methodScopeParams = [];
    $methodScope = patientScopeFilter($user, $methodScopeParams, 'p.patient_id');
    if ($methodScope !== null) $methodWhere[] = $methodScope;
    $methodStmt = $db->prepare("
        SELECT p.payment_method,
               COUNT(*) AS transaction_count,
               COALESCE(SUM(p.amount),0) AS amount
        FROM payments p
        WHERE " . implode(' AND ', $methodWhere) . "
        GROUP BY p.payment_method
        ORDER BY amount DESC
    ");
    $methodStmt->execute(array_merge($methodParams, $methodScopeParams));

    $categoryWhere = ["i.status!='cancelled'"];
    $categoryParams = [];
    if ($from !== '') {
        $categoryWhere[] = 'i.invoice_date>=:category_from';
        $categoryParams[':category_from'] = strlen($from) === 10 ? $from : substr(str_replace('T', ' ', $from), 0, 10);
    }
    if ($to !== '') {
        $categoryWhere[] = 'i.invoice_date<=:category_to';
        $categoryParams[':category_to'] = strlen($to) === 10 ? $to : substr(str_replace('T', ' ', $to), 0, 10);
    }
    $categoryScopeParams = [];
    $categoryScope = patientScopeFilter($user, $categoryScopeParams, 'i.patient_id');
    if ($categoryScope !== null) $categoryWhere[] = $categoryScope;
    $categoryStmt = $db->prepare("
        SELECT COALESCE(ii.source_module,'other') AS category,
               COALESCE(SUM(ii.quantity*ii.unit_price-ii.discount),0) AS amount
        FROM invoices i
        JOIN invoice_items ii ON ii.invoice_id=i.id
        WHERE " . implode(' AND ', $categoryWhere) . "
        GROUP BY ii.source_module
        ORDER BY amount DESC
    ");
    $categoryStmt->execute(array_merge($categoryParams, $categoryScopeParams));

    $trendWhere = ["p.status='completed'"];
    $trendParams = [];
    if ($from !== '') {
        $trendWhere[] = "p.payment_date>=:trend_from";
        $trendParams[':trend_from'] = strlen($from) === 10 ? $from . ' 00:00:00' : str_replace('T', ' ', $from);
    }
    if ($to !== '') {
        $trendWhere[] = "p.payment_date<:trend_to";
        $trendParams[':trend_to'] = strlen($to) === 10 ? date('Y-m-d 00:00:00', strtotime($to . ' +1 day')) : str_replace('T', ' ', $to);
    }
    $trendScopeParams = [];
    $trendScope = patientScopeFilter($user, $trendScopeParams, 'p.patient_id');
    if ($trendScope !== null) $trendWhere[] = $trendScope;
    $trendStmt = $db->prepare("
        SELECT DATE(p.payment_date) AS report_date,
               COALESCE(SUM(p.amount),0) AS amount
        FROM payments p
        WHERE " . implode(' AND ', $trendWhere) . "
        GROUP BY DATE(p.payment_date)
        ORDER BY report_date ASC
    ");
    $trendStmt->execute(array_merge($trendParams, $trendScopeParams));

    $paymentsReceived = (float) $payments['payments_received'];
    $completedRefunds = (float) $refunds['completed_refunds'];
    $response = [
        'summary' => [
            'gross_charges' => round((float) $invoices['gross_charges'], 2),
            'payments_received' => round($paymentsReceived, 2),
            'completed_refunds' => round($completedRefunds, 2),
            'net_cash_received' => round($paymentsReceived - $completedRefunds, 2),
            'outstanding_balance' => round((float) $invoices['outstanding'], 2),
            'advance_received' => round((float) $advances['advance_received'], 2),
            'available_advance' => round((float) $advances['available_advance'], 2),
            'transaction_count' => (int) $payments['transaction_count'],
        ],
        'payment_methods' => $methodStmt->fetchAll(),
        'revenue_by_category' => $categoryStmt->fetchAll(),
        'daily_trend' => $trendStmt->fetchAll(),
        'provider_breakdown' => [],
        'department_breakdown' => [],
        'reconciliation' => [
            'duplicate_receipt_references' => (int) $db->query("SELECT COUNT(*) FROM (SELECT receipt_number FROM financial_receipts GROUP BY receipt_number HAVING COUNT(*)>1) duplicates")->fetchColumn(),
            'orphan_allocations' => (int) $db->query("SELECT COUNT(*) FROM payment_allocations pa LEFT JOIN payments p ON p.id=pa.payment_id LEFT JOIN invoices i ON i.id=pa.invoice_id WHERE p.id IS NULL OR i.id IS NULL")->fetchColumn(),
        ],
        'period' => ['from' => $from ?: null, 'to' => $to ?: null, 'timezone' => 'Asia/Dhaka'],
    ];
    successResponse($response);
} catch (\Exception $e) {
    error_log("Total income error: " . $e->getMessage());
    errorResponse("Failed to calculate total income", 500);
}
