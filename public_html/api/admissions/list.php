<?php
/**
 * List Admissions API
 * GET /api/admissions/list.php?status=admitted
 */
require_once __DIR__ . '/../database.php';
require_once __DIR__ . '/../helpers.php';
require_once __DIR__ . '/../auth/middleware.php';
require_once __DIR__ . '/../doctor_identity.php';
handleCors();
requireMethod('GET');
$user = requireAuth();
requirePermission('view_admissions');
$pagination = getPaginationParams();
try {
    $db = Database::getInstance();
    $where = ['1=1'];
    $params = [];
    $status = getParam('status', '');
    if ($status) { $where[] = 'a.status = :status'; $params[':status'] = $status; }
    $patientId = getParam('patientId', '');
    if ($patientId) { $where[] = 'a.patient_id = :patient_id'; $params[':patient_id'] = (int)$patientId; }
    $ward = getParam('ward', '');
    if ($ward) { $where[] = 'a.ward = :ward'; $params[':ward'] = $ward; }
    $department = getParam('department', '');
    if ($department) { $where[] = 'a.department = :department'; $params[':department'] = $department; }
    $consultant = getParam('consultantId', '');
    if ($consultant) { $where[] = 'a.admitting_doctor = :consultant'; $params[':consultant'] = (int)$consultant; }
    $from = getParam('from', '');
    if ($from) { $where[] = 'a.admission_date >= :from_date'; $params[':from_date'] = $from; }
    $to = getParam('to', '');
    if ($to) { $where[] = 'a.admission_date <= :to_date'; $params[':to_date'] = $to; }
    $search = trim(getParam('search', ''));
    if ($search) {
        $where[] = '(p.full_name LIKE :search OR p.register_number LIKE :search2 OR CAST(a.id AS CHAR) LIKE :search3 OR a.bed_number LIKE :search4)';
        $params[':search'] = "%$search%";
        $params[':search2'] = "%$search%";
        $params[':search3'] = "%$search%";
        $params[':search4'] = "%$search%";
    }
    $bedStatus = getParam('bedStatus', '');
    if ($bedStatus === 'assigned') {
        $where[] = 'a.bed_number IS NOT NULL';
    } elseif ($bedStatus === 'unassigned') {
        $where[] = '(a.bed_number IS NULL OR a.bed_number = "")';
    }
    $scope = patientScopeFilter($user, $params, 'a.patient_id');
    if ($scope !== null) { $where[] = $scope; }
    if (($user['session_type'] ?? '') === 'user'
        && in_array((string) ($user['role'] ?? ''), doctorRoles(), true)) {
        $ownProfile = resolveDoctorProfileForUser($db, (int) ($user['id'] ?? 0));
        if (!$ownProfile) {
            errorResponse('No unique active doctor profile is linked to this account.', 403);
        }
        $ownership = [];
        if (doctorIdentityTableColumnExists($db, 'admissions', 'responsible_doctor_profile_id')) {
            $ownership[] = 'a.responsible_doctor_profile_id=:own_profile_id';
            $params[':own_profile_id'] = (int) $ownProfile['id'];
        }
        $legacyDoctorId = resolveLegacyUserIdForDoctorProfile($db, (int) $ownProfile['id']);
        if ($legacyDoctorId !== null) {
            $ownership[] = 'a.admitting_doctor=:own_doctor_id';
            $params[':own_doctor_id'] = $legacyDoctorId;
        }
        if (!$ownership) {
            errorResponse('No active doctor account is linked to this profile.', 403);
        }
        $where[] = '(' . implode(' OR ', $ownership) . ')';
    }
    $whereClause = 'WHERE ' . implode(' AND ', $where);
    $countStmt = $db->prepare("SELECT COUNT(*) as total FROM admissions a $whereClause");
    $countStmt->execute($params);
    $total = (int)$countStmt->fetch()['total'];
    $stmt = $db->prepare("SELECT a.*, u.full_name as doctor_name, p.full_name as patient_name, p.register_number as register_number, p.phone as patient_phone FROM admissions a LEFT JOIN users u ON a.admitting_doctor = u.id LEFT JOIN patients p ON a.patient_id = p.id $whereClause ORDER BY a.created_at DESC LIMIT :limit OFFSET :offset");
    foreach ($params as $key => $val) $stmt->bindValue($key, $val);
    $stmt->bindValue(':limit', $pagination['limit'], PDO::PARAM_INT);
    $stmt->bindValue(':offset', $pagination['offset'], PDO::PARAM_INT);
    $stmt->execute();
    $admissions = $stmt->fetchAll();
    foreach ($admissions as &$admission) {
        $responsible = canonicalDoctorFields(
            $db,
            null,
            $admission['responsible_doctor_profile_id'] ?? null
        );
        $admission['responsible_doctor_id'] = $responsible['doctor_id'];
        $admission['created_by_user_id'] = isset($admission['created_by']) ? (int) $admission['created_by'] : null;
    }
    unset($admission);
    paginatedResponse($admissions, $total, $pagination['page'], $pagination['limit']);
} catch (\Exception $e) {
    error_log('List admissions error: ' . $e->getMessage());
    errorResponse('Failed to fetch admissions', 500);
}
