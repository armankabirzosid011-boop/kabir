<?php
/**
 * Verify Session API
 * 
 * GET /api/auth/verify.php
 * Headers: Authorization: Bearer <token>
 * 
 * Returns current user info if session is valid.
 * Used on app load to restore session.
 */

require_once __DIR__ . '/../database.php';
require_once __DIR__ . '/../helpers.php';
require_once __DIR__ . '/middleware.php';

handleCors();
requireMethod('GET');

$user = requireAuth();
if (($user['session_type'] ?? 'user') !== 'user' || $user['role'] === 'student') {
    errorResponse('Staff session required.', 403);
}

if (($user['registration_status'] ?? 'approved') !== 'approved' || (int)($user['is_active'] ?? 0) !== 1) {
    $token = getBearerToken();
    if ($token) destroySession($token);
    errorResponse('Account is no longer approved or active.',403);
}

// Remove sensitive data
unset($user['password_hash']);
unset($user['token']);
unset($user['expires_at']);

$doctorProfile = null;
$doctorProfileColumn = Database::getInstance()->prepare(
    'SELECT COUNT(*) FROM information_schema.COLUMNS '
    . 'WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=\'doctor_profiles\' AND COLUMN_NAME=\'user_id\''
);
$doctorProfileColumn->execute();
if ((int) $doctorProfileColumn->fetchColumn() > 0) {
    $profileStmt = Database::getInstance()->prepare(
        'SELECT id,slug,name,designation,specialty,status,homepage_visible '
        . 'FROM doctor_profiles '
        . 'WHERE user_id=:user_id AND deleted_at IS NULL LIMIT 1'
    );
    $profileStmt->execute([':user_id' => (int) $user['id']]);
    $doctorProfile = $profileStmt->fetch(PDO::FETCH_ASSOC) ?: null;
}

successResponse([
    'user' => [
        'id' => (int)$user['id'],
        'doctor_id' => $doctorProfile ? (int) $doctorProfile['id'] : null,
        'doctor_profile' => $doctorProfile ? [
            'doctor_id' => (int) $doctorProfile['id'],
            'slug' => $doctorProfile['slug'],
            'display_name' => $doctorProfile['name'],
            'professional_title' => $doctorProfile['designation'] ?: $doctorProfile['specialty'],
            'profile_status' => $doctorProfile['status'],
            'homepage_visible' => (bool) $doctorProfile['homepage_visible'],
        ] : null,
        'email' => $user['email'],
        'full_name' => $user['full_name'],
        'name_bn' => $user['name_bn'],
        'role' => $user['role'],
        'specialization' => $user['specialization'],
        'phone' => $user['phone'],
        'photo_url' => $user['photo_url'],
        'signature_url' => $user['signature_url'],
        'bmdc_registration' => $user['bmdc_registration'],
        'is_active' => (bool)$user['is_active'],
        'last_login_at' => $user['last_login_at'],
    ],
], 'Session valid');
