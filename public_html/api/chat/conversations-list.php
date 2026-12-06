<?php
require_once __DIR__ . '/../database.php';
require_once __DIR__ . '/../helpers.php';
require_once __DIR__ . '/../auth/middleware.php';
handleCors();
requireMethod('GET');
$user = requireAuth();

try {
    $db = Database::getInstance();
    $where = [];
    $params = [];
    if (($user['session_type'] ?? '') === 'patient') {
        $patientId = (int)($user['patient_id'] ?? 0);
        if ($patientId < 1) errorResponse('Patient identity is required.', 403);
        $where[] = 'c.patient_id=:patient_id';
        $params[':patient_id'] = $patientId;
        $where[] = 'EXISTS (SELECT 1 FROM chat_participants cp WHERE cp.conversation_id=c.id AND cp.participant_type="patient" AND cp.patient_id=:participant_patient_id AND cp.left_at IS NULL)';
        $params[':participant_patient_id'] = $patientId;
    } else {
        if (!hasPermission($user, 'view_assigned_patients') && !hasPermission($user, 'view_all_patients') && !hasPermission($user, 'view_patients')) {
            errorResponse('You cannot access conversations.', 403);
        }
        $patientId = (int)getParam('patient_id', 0);
        if ($patientId > 0) {
            requirePatientReadScope($user, $patientId, 'manage_patient_records');
            $where[] = 'c.patient_id=:patient_id';
            $params[':patient_id'] = $patientId;
        }
        if (!hasPermission($user, 'view_all_patients') && !hasPermission($user, 'view_patients')) {
            $where[] = 'EXISTS (SELECT 1 FROM chat_participants cp WHERE cp.conversation_id=c.id AND cp.participant_type="staff" AND cp.user_id=:staff_id AND cp.left_at IS NULL)';
            $params[':staff_id'] = (int)$user['id'];
        }
    }
    $pagination = getPaginationParams();
    $whereClause = $where ? 'WHERE '.implode(' AND ', $where) : '';
    $count = $db->prepare("SELECT COUNT(*) FROM chat_conversations c $whereClause");
    $count->execute($params);
    $total = (int)$count->fetchColumn();
    $stmt = $db->prepare("
        SELECT c.*, p.full_name AS patient_name,
               (SELECT COUNT(*) FROM chat_messages m
                WHERE m.conversation_id=c.id AND m.deleted_at IS NULL) AS message_count
        FROM chat_conversations c
        LEFT JOIN patients p ON p.id=c.patient_id
        $whereClause
        ORDER BY COALESCE(c.last_message_at,c.updated_at,c.created_at) DESC, c.id DESC
        LIMIT :limit OFFSET :offset
    ");
    foreach ($params as $key=>$value) $stmt->bindValue($key,$value);
    $stmt->bindValue(':limit',$pagination['limit'],PDO::PARAM_INT);
    $stmt->bindValue(':offset',$pagination['offset'],PDO::PARAM_INT);
    $stmt->execute();
    paginatedResponse($stmt->fetchAll(),$total,$pagination['page'],$pagination['limit']);
} catch (Throwable $e) {
    error_log('Chat conversations list error: '.$e->getMessage());
    errorResponse('Unable to load conversations.',500);
}
