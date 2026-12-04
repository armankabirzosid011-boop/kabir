<?php
/** Validate a recovery link without exposing account information. */
require_once __DIR__ . '/../database.php';
require_once __DIR__ . '/../helpers.php';
require_once __DIR__ . '/middleware.php';
require_once __DIR__ . '/password_recovery.php';

handleCors();
requireMethod('POST');
requireCsrfToken();
checkRateLimit('password_reset_validate_ip_' . (string) ($_SERVER['REMOTE_ADDR'] ?? 'unknown'), 30, 900);

$input = getJsonInput();
$token = $input['token'] ?? null;
if (!is_string($token) || !isValidPasswordRecoveryToken($token)) {
    errorResponse(PASSWORD_RECOVERY_INVALID_TOKEN_MESSAGE, 400);
}

try {
    $db = Database::getInstance();
    $stmt = $db->prepare(
        'SELECT id FROM password_reset_tokens
         WHERE token_hash = :token_hash AND used_at IS NULL AND expires_at > NOW()
         LIMIT 1'
    );
    $stmt->execute([':token_hash' => hash('sha256', strtolower($token))]);
    if (!$stmt->fetchColumn()) {
        errorResponse(PASSWORD_RECOVERY_INVALID_TOKEN_MESSAGE, 400);
    }

    successResponse(['valid' => true], 'Password reset link is valid.');
} catch (Throwable $error) {
    authError('password_recovery.validate', 'Could not validate a recovery link.', [
        'request_id' => getRequestId(),
    ]);
    errorResponse('Password reset could not be verified. Please try again later.', 500);
}
