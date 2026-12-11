<?php
require_once __DIR__ . '/../database.php';
require_once __DIR__ . '/../helpers.php';
require_once __DIR__ . '/../auth/middleware.php';
require_once __DIR__ . '/authorization.php';

function announcementAdmin(): array {
    $user = requireAuth();
    if (!isAnnouncementAdministrator($user)) {
        errorResponse('Only the Administrator account can manage announcements.', 403);
    }
    if (!hasPermission($user, 'manage_announcements')) {
        errorResponse('You do not have permission to manage announcements.', 403);
    }
    return $user;
}

function announcementUserId(array $user): ?int {
    return ($user['session_type'] ?? '') === 'user' ? (int) $user['id'] : null;
}

function sanitizeAnnouncementHtml(string $html): string {
    $allowed = '<p><br><strong><b><em><i><u><ul><ol><li><blockquote><a><span>';
    $clean = strip_tags($html, $allowed);
    $clean = preg_replace('/\s+on[a-zA-Z0-9_-]+\s*=\s*(["\']).*?\1/iu', '', $clean);
    $clean = preg_replace('/\s+style\s*=\s*(["\']).*?\1/iu', '', $clean);
    $clean = preg_replace_callback('/<([a-z]+)\b[^>]*>/iu', static function (array $match): string {
        $tag = strtolower($match[1]);
        if ($tag !== 'a') return '<' . $tag . '>';
        if (preg_match('/\bhref\s*=\s*(["\'])(.*?)\1/iu', $match[0], $href)) {
            $url = trim(html_entity_decode($href[2], ENT_QUOTES | ENT_HTML5, 'UTF-8'));
            $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));
            if (str_starts_with($url, '/') || in_array($scheme, ['http', 'https'], true)) {
                return '<a href="' . htmlspecialchars($url, ENT_QUOTES | ENT_HTML5, 'UTF-8') . '">';
            }
        }
        return '<a>';
    }, $clean);
    $clean = preg_replace('/javascript\s*:/iu', '', $clean);
    return trim($clean);
}

function validateAnnouncementUrl(mixed $value): ?string {
    if ($value === null || $value === '') return null;
    if (!is_string($value)) errorResponse('Button URL must be text.', 422);
    $url = trim($value);
    if (strlen($url) > 1000) errorResponse('Button URL is too long.', 422);
    if (preg_match('/\s/', $url)) errorResponse('Button URL is invalid.', 422);
    if (str_starts_with($url, '/') && !str_starts_with($url, '//')) return $url;
    $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));
    if (!in_array($scheme, ['http', 'https'], true)) errorResponse('Button URL must use HTTP or HTTPS.', 422);
    return $url;
}

function normalizeAnnouncementDate(mixed $value, bool $required = false): ?string {
    if ($value === null || $value === '') return null;
    if (!is_string($value)) errorResponse('Dates must be text values.', 422);
    $timestamp = strtotime(trim($value));
    if ($timestamp === false) errorResponse('Invalid announcement date.', 422);
    return date('Y-m-d H:i:s', $timestamp);
}

function announcementRow(PDOStatement $stmt): array {
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return $row ?: [];
}
