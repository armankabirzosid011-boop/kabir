<?php
/** Request a single-use password recovery link. */
require_once __DIR__ . '/../database.php';
require_once __DIR__ . '/../helpers.php';
require_once __DIR__ . '/middleware.php';
require_once __DIR__ . '/password_recovery.php';

handleCors();
requireMethod('POST');
requireCsrfToken();

$ip = (string) ($_SERVER['REMOTE_ADDR'] ?? 'unknown');
checkRateLimit('password_recovery_ip_' . $ip, 5, 900);

$input = getJsonInput();
$emailInput = $input['email'] ?? null;
if (!is_string($emailInput)) {
    errorResponse('Enter a valid email address.', 422);
}
$email = sanitizeEmail($emailInput);
if ($email === '') {
    errorResponse('Enter a valid email address.', 422);
}
checkRateLimit('password_recovery_email_' . hash('sha256', $email), 3, 3600);

$mailConfig = requirePasswordRecoveryMailConfig();

try {
    $db = Database::getInstance();
    $db->beginTransaction();

    // Fail uniformly for all addresses until the deployment migration is applied.
    $db->query('SELECT id FROM password_reset_tokens LIMIT 0');

    $userQuery = $db->prepare(
        "SELECT id, email, full_name, role
         FROM users
         WHERE email = :email AND role <> 'student'
         FOR UPDATE"
    );
    $userQuery->execute([':email' => $email]);
    $accounts = [];
    foreach ($userQuery->fetchAll() as $user) {
        $accounts[] = [
            'account_type' => 'user',
            'account_id' => (int) $user['id'],
            'email' => (string) $user['email'],
            'portal' => in_array($user['role'], doctorRoles(), true) ? 'doctor' : 'staff',
        ];
    }

    $patientQuery = $db->prepare(
        'SELECT pl.id AS account_id, p.email
         FROM patient_login pl
         JOIN patients p ON p.id = pl.patient_id
         WHERE p.email = :email
         FOR UPDATE'
    );
    $patientQuery->execute([':email' => $email]);
    foreach ($patientQuery->fetchAll() as $patient) {
        $accounts[] = [
            'account_type' => 'patient',
            'account_id' => (int) $patient['account_id'],
            'email' => (string) $patient['email'],
            'portal' => 'patient',
        ];
    }

    $messages = [];
    foreach ($accounts as $account) {
        $token = issuePasswordRecoveryToken(
            $db,
            $account['account_type'],
            $account['account_id'],
            $account['email']
        );
        $messages[] = [
            'email' => $account['email'],
            'portal' => $account['portal'],
            'link' => makePasswordRecoveryLink(
                $mailConfig,
                $token,
                $account['portal']
            ),
        ];
    }

    $db->commit();

    foreach ($messages as $message) {
        sendPasswordRecoveryMessage(
            $mailConfig,
            $message['email'],
            $mailConfig['app_name'] . ' password recovery',
            recoveryMailBody($mailConfig, $message['link'])
        );
    }

    successResponse(null, PASSWORD_RECOVERY_PUBLIC_MESSAGE);
} catch (Throwable $error) {
    if (isset($db) && $db->inTransaction()) {
        $db->rollBack();
    }
    authError('password_recovery.request', 'Could not create recovery instructions.', [
        'request_id' => getRequestId(),
    ]);
    errorResponse('Password recovery could not be processed. Please try again later.', 500);
}
