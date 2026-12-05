<?php
require_once __DIR__ . '/../database.php';
require_once __DIR__ . '/../helpers.php';
require_once __DIR__ . '/../auth/middleware.php';

handleCors();
requireMethod('GET');
$user = requireAuth();
requireAnyPermission(['view_audit_logs', 'view_clinical_audit', 'view_financial_audit', 'view_staff_security_audit', 'view_authentication_audit']);
$pagination = getPaginationParams();

try {
    $db = Database::getInstance();
    $where = [];
    $params = [];
    $search = trim((string) getParam('search', ''));
    $actorId = (int) getParam('user_id', 0);
    $patientId = (int) getParam('patient_id', 0);
    $entityType = trim((string) getParam('entity_type', ''));
    $entityId = (int) getParam('entity_id', 0);
    $module = trim((string) getParam('module', ''));
    $action = trim((string) getParam('action', ''));
    $from = trim((string) getParam('from', ''));
    $to = trim((string) getParam('to', ''));
    $result = trim((string) getParam('result', ''));

    if ($patientId) {
        requirePermission('view_clinical_audit');
        $where[] = 'al.patient_id=:patient_id';
        $params[':patient_id'] = $patientId;
    }
    if ($actorId) {
        $where[] = 'al.user_id=:actor_id';
        $params[':actor_id'] = $actorId;
    }
    if ($entityType !== '') {
        $where[] = 'al.entity_type=:entity_type';
        $params[':entity_type'] = $entityType;
    }
    if ($entityId) {
        $where[] = 'al.entity_id=:entity_id';
        $params[':entity_id'] = $entityId;
    }
    if ($module !== '') {
        $where[] = 'COALESCE(al.module, al.entity_type)=:module';
        $params[':module'] = $module;
    }
    if ($action !== '') {
        $where[] = 'al.action=:action';
        $params[':action'] = $action;
    }
    if ($from !== '') {
        $where[] = 'al.created_at>=:from';
        $params[':from'] = strlen($from) === 10 ? $from . ' 00:00:00' : str_replace('T', ' ', $from);
    }
    if ($to !== '') {
        $where[] = 'al.created_at<:to';
        $params[':to'] = strlen($to) === 10 ? date('Y-m-d 00:00:00', strtotime($to . ' +1 day')) : str_replace('T', ' ', $to);
    }
    if ($result !== '') {
        $where[] = 'COALESCE(al.result,\'success\')=:result';
        $params[':result'] = $result;
    }
    if ($search !== '') {
        $where[] = '(u.full_name LIKE :search OR u.email LIKE :search OR al.action LIKE :search OR al.entity_type LIKE :search OR CAST(al.entity_id AS CHAR) LIKE :search)';
        $params[':search'] = '%' . $search . '%';
    }

    $columns = $db->query("SHOW COLUMNS FROM audit_logs")->fetchAll(PDO::FETCH_COLUMN);
    $hasModule = in_array('module', $columns, true);
    $hasResult = in_array('result', $columns, true);
    $hasMetadata = in_array('metadata', $columns, true);

    $whereClause = $where ? 'WHERE ' . implode(' AND ', $where) : '';
    $countStmt = $db->prepare("SELECT COUNT(*) FROM audit_logs al LEFT JOIN users u ON u.id=al.user_id $whereClause");
    $countStmt->execute($params);
    $total = (int) $countStmt->fetchColumn();

    $moduleSelect = $hasModule ? 'al.module' : 'al.entity_type';
    $resultSelect = $hasResult ? 'al.result' : "'success'";
    $metadataSelect = $hasMetadata ? 'al.metadata' : 'NULL';
    $stmt = $db->prepare("
        SELECT al.id, al.user_id, al.patient_id, al.action,
               {$moduleSelect} AS module,
               al.entity_type, al.entity_id,
               {$resultSelect} AS result,
               {$metadataSelect} AS metadata,
               al.old_values, al.new_values, al.ip_address, al.user_agent,
               al.created_at, u.full_name AS user_name, u.email AS user_email,
               pt.full_name AS patient_name
        FROM audit_logs al
        LEFT JOIN users u ON u.id=al.user_id
        LEFT JOIN patients pt ON pt.id=al.patient_id
        $whereClause
        ORDER BY al.created_at DESC, al.id DESC
        LIMIT :limit OFFSET :offset
    ");
    foreach ($params as $key => $value) $stmt->bindValue($key, $value);
    $stmt->bindValue(':limit', $pagination['limit'], PDO::PARAM_INT);
    $stmt->bindValue(':offset', $pagination['offset'], PDO::PARAM_INT);
    $stmt->execute();
    $items = $stmt->fetchAll();
    foreach ($items as &$item) {
        unset($item['ip_address'], $item['user_agent'], $item['metadata']);
    }
    paginatedResponse($items, $total, $pagination['page'], $pagination['limit']);
} catch (Throwable $e) {
    error_log('Audit list error: ' . $e->getMessage());
    errorResponse('Unable to load audit log.', 500);
}
