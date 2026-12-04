<?php

const PASSWORD_RECOVERY_PUBLIC_MESSAGE =
    'If an account exists with this email address, password recovery instructions will be sent.';
const PASSWORD_RECOVERY_INVALID_TOKEN_MESSAGE =
    'This password reset link is invalid or has expired. Request a new link and try again.';

function passwordRecoveryMailConfig(): ?array
{
    $appUrl = defined('APP_URL') ? trim((string) APP_URL) : (string) configGetValue('APP_URL', '');
    $urlParts = $appUrl !== '' ? parse_url($appUrl) : false;
    $validAppUrl = is_array($urlParts)
        && strtolower((string) ($urlParts['scheme'] ?? '')) === 'https'
        && !empty($urlParts['host'])
        && !isset($urlParts['user'])
        && !isset($urlParts['pass'])
        && !isset($urlParts['query'])
        && !isset($urlParts['fragment'])
        && filter_var($appUrl, FILTER_VALIDATE_URL) !== false;

    $fromEmail = trim((string) (getenv('MAIL_FROM_EMAIL')
        ?: configGetValue('MAIL_FROM_EMAIL', defined('MAIL_FROM_EMAIL') ? MAIL_FROM_EMAIL : '')));
    $validFromEmail = filter_var($fromEmail, FILTER_VALIDATE_EMAIL) !== false;

    if (!$validAppUrl || !$validFromEmail || !function_exists('mail')) {
        authErrorNotice(
            'password_recovery.config',
            'Recovery email is unavailable; configure a trusted HTTPS APP_URL, MAIL_FROM_EMAIL, and PHP mail transport.'
        );
        return null;
    }

    $appName = defined('APP_NAME')
        ? (string) APP_NAME
        : (string) configGetValue('APP_NAME', "Dr. Arman Kabir's Care");
    $appName = trim(preg_replace('/[\r\n]+/', '', $appName) ?? '');
    if ($appName === '') {
        $appName = "Dr. Arman Kabir's Care";
    }

    return [
        'app_url' => rtrim($appUrl, '/'),
        'app_name' => $appName,
        'from_email' => $fromEmail,
    ];
}

function requirePasswordRecoveryMailConfig(): array
{
    $config = passwordRecoveryMailConfig();
    if ($config === null) {
        errorResponse('Password recovery is temporarily unavailable. Please contact the clinic.', 503);
    }
    return $config;
}

function sendPasswordRecoveryMessage(array $config, string $recipient, string $subject, string $body): bool
{
    $fromName = str_replace(['\\', '"'], ['\\\\', '\\"'], $config['app_name']);
    $headers = implode("\r\n", [
        'From: "' . $fromName . '" <' . $config['from_email'] . '>',
        'MIME-Version: 1.0',
        'Content-Type: text/plain; charset=UTF-8',
    ]);

    try {
        $sent = mail($recipient, $subject, $body, $headers);
    } catch (Throwable $error) {
        authError('password_recovery.mail', 'Configured mail transport raised an error.');
        return false;
    }

    if (!$sent) {
        authError('password_recovery.mail', 'Configured mail transport did not accept the message.');
    }
    return $sent;
}

function makePasswordRecoveryLink(array $config, string $token, string $portal): string
{
    return $config['app_url'] . '/reset-password#token='
        . rawurlencode($token) . '&portal=' . rawurlencode($portal);
}

function issuePasswordRecoveryToken(PDO $db, string $accountType, int $accountId, string $email): string
{
    if (!in_array($accountType, ['user', 'patient'], true)) {
        throw new InvalidArgumentException('Unsupported password recovery account type.');
    }

    $token = bin2hex(random_bytes(32));
    $tokenHash = hash('sha256', $token);
    $emailHash = hash('sha256', strtolower(trim($email)));

    $invalidate = $db->prepare(
        'UPDATE password_reset_tokens
         SET used_at = NOW()
         WHERE account_type = :account_type AND account_id = :account_id AND used_at IS NULL'
    );
    $invalidate->execute([
        ':account_type' => $accountType,
        ':account_id' => $accountId,
    ]);

    $insert = $db->prepare(
        'INSERT INTO password_reset_tokens
            (account_type, account_id, token_hash, email_hash, expires_at, request_ip)
         VALUES
            (:account_type, :account_id, :token_hash, :email_hash, DATE_ADD(NOW(), INTERVAL 30 MINUTE), :request_ip)'
    );
    $insert->execute([
        ':account_type' => $accountType,
        ':account_id' => $accountId,
        ':token_hash' => $tokenHash,
        ':email_hash' => $emailHash,
        ':request_ip' => isset($_SERVER['REMOTE_ADDR']) ? substr((string) $_SERVER['REMOTE_ADDR'], 0, 45) : null,
    ]);

    return $token;
}

function isValidPasswordRecoveryToken(string $token): bool
{
    return preg_match('/\A[a-f0-9]{64}\z/i', $token) === 1;
}

function recoveryMailBody(array $config, string $link): string
{
    return "A password reset was requested for an account at {$config['app_name']}.\n\n"
        . "To choose a new password, open this secure link:\n{$link}\n\n"
        . "This single-use link expires in 30 minutes. Do not share it with anyone.\n\n"
        . "If you did not request this change, you can ignore this message. "
        . "For help, contact the clinic using {$config['app_url']}.\n";
}

function passwordChangedMailBody(array $config): string
{
    return "The password for your account at {$config['app_name']} was changed.\n\n"
        . "If you did not make this change, contact the clinic immediately using {$config['app_url']}.\n";
}
