<?php
/**
 * Protected installer endpoint. Credentials are read only from server config.
 */

require_once __DIR__ . '/../database.php';
require_once __DIR__ . '/../helpers.php';
require_once __DIR__ . '/super_admin_bootstrap_service.php';

handleCors();
requireMethod('POST');

$configuredToken = (string) cfg('SUPER_ADMIN_BOOTSTRAP_TOKEN', '');
$providedToken = (string) ($_SERVER['HTTP_X_BOOTSTRAP_TOKEN'] ?? '');
if ($configuredToken === '' || $providedToken === '' || !hash_equals($configuredToken, $providedToken)) {
    errorResponse('Super Admin bootstrap is not available.', 403);
}

$username = cfg('SUPER_ADMIN_USERNAME');
$password = cfg('SUPER_ADMIN_PASSWORD');
if (!is_string($username) || !is_string($password)) {
    errorResponse('Configure SUPER_ADMIN_USERNAME and SUPER_ADMIN_PASSWORD in the protected server environment.', 503);
}

try {
    $result = provisionInitialSuperAdmin(Database::getInstance(), $username, $password);
    successResponse([
        'created' => $result['created'],
        'account_id' => $result['account_id'],
        'username' => $result['username'],
        'role' => 'super_admin',
        'status' => 'approved',
        'is_active' => true,
    ], $result['created'] ? 'Super Admin created and verified.' : 'Existing Super Admin verified; credentials were not changed.');
} catch (Throwable $e) {
    errorResponse('Super Admin installation failed: ' . $e->getMessage(), 500);
}
