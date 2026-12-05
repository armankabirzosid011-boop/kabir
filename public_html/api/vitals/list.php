<?php
/**
 * List Vitals API
 * 
 * GET /api/vitals/list.php?patient_id=123
 */

require_once __DIR__ . '/../database.php';
require_once __DIR__ . '/../helpers.php';
require_once __DIR__ . '/../auth/middleware.php';

handleCors();
requireMethod('GET');

$user = requireAuth();
$patientId = (int)getParam('patient_id', 0);

if (!$patientId) {
    errorResponse('Patient ID is required', 400);
}
requirePatientReadScope($user, $patientId, 'view_vitals');

try {
    $db = Database::getInstance();
    $pagination = getPaginationParams();
    $where = ['v.patient_id = :patient_id'];
    $params = [':patient_id' => $patientId];
    $columns = $db->query("SHOW COLUMNS FROM vital_signs")->fetchAll(PDO::FETCH_COLUMN);
    if (in_array('status', $columns, true)) {
        $where[] = "COALESCE(v.status,'valid')='valid'";
    }
    $dateFrom = trim((string) getParam('date_from', getParam('from', '')));
    $dateTo = trim((string) getParam('date_to', getParam('to', '')));
    if ($dateFrom !== '') {
        $where[] = 'v.recorded_at >= :date_from';
        $params[':date_from'] = strlen($dateFrom) === 10 ? $dateFrom . ' 00:00:00' : str_replace('T', ' ', $dateFrom);
    }
    if ($dateTo !== '') {
        $where[] = 'v.recorded_at < :date_to';
        $params[':date_to'] = strlen($dateTo) === 10 ? date('Y-m-d 00:00:00', strtotime($dateTo . ' +1 day')) : str_replace('T', ' ', $dateTo);
    }
    $whereClause = 'WHERE ' . implode(' AND ', $where);
    $countStmt = $db->prepare("SELECT COUNT(*) FROM vital_signs v $whereClause");
    $countStmt->execute($params);
    $total = (int) $countStmt->fetchColumn();
    $stmt = $db->prepare('
        SELECT v.*, u.full_name as recorded_by_name
        FROM vital_signs v
        LEFT JOIN users u ON v.recorded_by = u.id
        ' . $whereClause . '
        ORDER BY v.recorded_at DESC
        LIMIT :limit OFFSET :offset
    ');
    foreach ($params as $key => $value) $stmt->bindValue($key, $value);
    $stmt->bindValue(':limit', $pagination['limit'], PDO::PARAM_INT);
    $stmt->bindValue(':offset', $pagination['offset'], PDO::PARAM_INT);
    $stmt->execute();
    
    paginatedResponse($stmt->fetchAll(), $total, $pagination['page'], $pagination['limit']);
    
} catch (\Exception $e) {
    error_log('List vitals error: ' . $e->getMessage());
    errorResponse('Failed to fetch vitals', 500);
}
