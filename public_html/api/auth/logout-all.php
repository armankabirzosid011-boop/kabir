<?php
/**
 * Revoke every active session belonging to the authenticated account.
 */

require_once __DIR__ . '/../database.php';
require_once __DIR__ . '/../helpers.php';
require_once __DIR__ . '/middleware.php';

handleCors();
requireMethod('POST');

$user = requireAuth();

try {
    $revoked = revokeAllSessionsForAuthenticatedUser($user);

    if (isset($_COOKIE['session_token'])) {
        setcookie('session_token', '', [
            'expires' => 1,
            'path' => '/',
            'domain' => '',
            'secure' => isSecureCookieRequest(),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        unset($_COOKIE['session_token']);
    }

    logAudit((int) ($user['id'] ?? 0), null, 'logout_all', 'session', null, null, [
        'session_type' => (string) ($user['session_type'] ?? ''),
        'revoked' => $revoked,
    ]);
    successResponse(['revoked' => $revoked], 'All sessions revoked successfully.');
} catch (Throwable $e) {
    error_log('Logout all failed: ' . $e->getMessage());
    errorResponse('Could not revoke all sessions.', 500);
}
