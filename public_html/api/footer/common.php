<?php
require_once __DIR__ . '/../database.php';
require_once __DIR__ . '/../helpers.php';
require_once __DIR__ . '/../auth/middleware.php';

function footerAdmin(): array {
    return requirePermission('manage_footer');
}

function footerAdminUserId(array $user): ?int {
    return ($user['session_type'] ?? '') === 'user' ? (int) $user['id'] : null;
}

function footerSafeUrl(mixed $value, bool $allowRelative = true): ?string {
    if ($value === null || $value === '') return null;
    if (!is_string($value)) errorResponse('A URL must be text.', 422);
    $url = trim($value);
    if (strlen($url) > 1000 || preg_match('/[\r\n]/', $url)) errorResponse('Invalid URL.', 422);
    if ($allowRelative && str_starts_with($url, '/') && !str_starts_with($url, '//')) return $url;
    if (str_starts_with($url, '#')) return $url;
    $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));
    if (!in_array($scheme, ['http', 'https'], true)) errorResponse('Only HTTP, HTTPS, or safe internal routes are allowed.', 422);
    return $url;
}

function footerSafeText(mixed $value, int $max = 500): ?string {
    if ($value === null) return null;
    if (!is_string($value)) errorResponse('Text fields must contain strings.', 422);
    $value = trim($value);
    if (mb_strlen($value) > $max) errorResponse('A text field is too long.', 422);
    return $value === '' ? null : $value;
}

function footerStableId(mixed $value = null): string {
    if (is_string($value) && preg_match('/^[a-f0-9-]{36}$/i', $value)) return strtolower($value);
    return sprintf('%04x%04x-%04x-%04x-%04x-%04x%04x%04x',
        random_int(0,65535), random_int(0,65535), random_int(0,65535),
        random_int(0,65535), random_int(0,65535), random_int(0,65535),
        random_int(0,65535), random_int(0,65535));
}
