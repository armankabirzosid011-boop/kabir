<?php
/**
 * Reassign User Role API
 * 
 * POST /api/auth/reassign_role.php
 * Headers: Authorization: Bearer <admin-token>
 * Body: { "user_id": 123, "role": "consultant_doctor" }
 * 
 * Only admins can reassign roles.
 */

require_once __DIR__ . '/../database.php';
require_once __DIR__ . '/../helpers.php';
require_once __DIR__ . '/middleware.php';

handleCors();
requireMethod('POST');

$user = requirePermission('staff.assign_role');
requireCsrfToken();

$input = getJsonInput();
$missing = validateRequired($input, ['user_id', 'role']);
if ($missing) {
    errorResponse('Missing required fields', 400, ['missing_fields' => $missing]);
}

$targetUserId = (int)$input['user_id'];
$newRole = trim($input['role']);

$allowedRoles = [
    'consultant_doctor', 'medical_officer', 'intern_doctor',
    'nurse', 'staff', 'reception', 'doctor',
    'assistant_registrar', 'registrar',
    'assistant_professor', 'associate_professor', 'professor',
    'pharmacist', 'laboratory_staff', 'accountant'
];
if (!in_array($newRole, $allowedRoles)) {
    errorResponse('Invalid role', 400);
}

try {
    $db = Database::getInstance();
    
    // Find the user
    $stmt = $db->prepare('SELECT id, email, full_name, role FROM users WHERE id = :id LIMIT 1');
    $stmt->execute([':id' => $targetUserId]);
    $targetUser = $stmt->fetch();
    
    if (!$targetUser) {
        errorResponse('User not found', 404);
    }
    
    $oldRole = $targetUser['role'];
    
    // Update role
    $stmt = $db->prepare('UPDATE users SET role = :role, updated_at = NOW() WHERE id = :id');
    $stmt->execute([
        ':role' => $newRole,
        ':id' => $targetUserId,
    ]);
    $roleRow = $db->prepare('SELECT id FROM admin_roles WHERE slug=:slug LIMIT 1');
    $roleRow->execute([':slug'=>$newRole]);
    $roleId = (int)$roleRow->fetchColumn();
    if ($roleId > 0) {
        $db->prepare('DELETE FROM user_roles WHERE user_id=:user_id')
            ->execute([':user_id'=>$targetUserId]);
        $db->prepare('INSERT IGNORE INTO user_roles (user_id,role_id,assigned_by) VALUES (:user_id,:role_id,:assigned_by)')
            ->execute([
                ':user_id'=>$targetUserId,
                ':role_id'=>$roleId,
                ':assigned_by'=>(int)$user['id'],
            ]);
    }
    
    // Log audit
    logAudit($user['id'], null, 'update', 'user', $targetUserId,
        ['role' => $oldRole],
        ['role' => $newRole]
    );
    
    successResponse([
        'user_id' => $targetUserId,
        'email' => $targetUser['email'],
        'full_name' => $targetUser['full_name'],
        'old_role' => $oldRole,
        'new_role' => $newRole,
    ], 'Role reassigned successfully');
    
} catch (\Exception $e) {
    error_log('Reassign role error: ' . $e->getMessage());
    errorResponse('Failed to reassign role', 500);
}
