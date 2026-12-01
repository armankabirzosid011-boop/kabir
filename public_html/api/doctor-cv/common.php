<?php
require_once __DIR__ . '/../database.php';
require_once __DIR__ . '/../helpers.php';
require_once __DIR__ . '/../auth/middleware.php';

function doctorCvAdmin(): array {
    $user = requirePermission('manage_doctor_cvs');
    if (($user['session_type'] ?? '') !== 'user' || ($user['role'] ?? '') !== 'admin') {
        errorResponse('Only a system administrator can manage doctor CVs.', 403);
    }
    return $user;
}

function doctorCvSafeText(mixed $value, int $max = 1000): ?string {
    if ($value === null) return null;
    if (!is_string($value)) errorResponse('CV entry values must be text.', 422);
    $value = trim(preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', $value) ?? '');
    if (mb_strlen($value) > $max) errorResponse('A CV entry is too long.', 422);
    return $value === '' ? null : $value;
}

function doctorCvKey(mixed $value): ?string {
    if (!is_string($value) || !preg_match('/^[a-zA-Z0-9_-]{1,50}$/', $value)) {
        errorResponse('Invalid doctor key.', 422);
    }
    return strtolower($value);
}
