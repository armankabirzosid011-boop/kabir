<?php
require_once __DIR__ . '/video_utils.php';
require_once __DIR__ . '/../helpers.php';
require_once __DIR__ . '/../auth/middleware.php';

function learningVideoUser(): array {
    $user = requireAuth();
    if (($user['session_type'] ?? '') !== 'user' || (int) ($user['id'] ?? 0) < 1) {
        errorResponse('A signed-in user account is required for video access.', 403);
    }
    return $user;
}

function learningVideoAdmin(): array {
    return requirePermission('manage_homepage_content');
}

function learningVideoDoctor(): array {
    $user = requireAuth();
    $role = (string) ($user['role'] ?? '');
    $doctorRoles = [
        'admin', 'consultant_doctor', 'medical_officer', 'assistant_registrar',
        'registrar', 'intern_doctor', 'doctor',
    ];
    if (($user['session_type'] ?? '') !== 'user' || !in_array($role, $doctorRoles, true)) {
        errorResponse('A doctor account is required.', 403);
    }
    return $user;
}

function learningVideoPatient(): array {
    $user = requireAuth();
    if (($user['session_type'] ?? '') !== 'patient' || (int) ($user['patient_id'] ?? 0) < 1) {
        errorResponse('A patient account is required.', 403);
    }
    return $user;
}

function learningVideoSanitizeHtml(string $html): string {
    $allowed = '<p><br><strong><b><em><i><u><h1><h2><h3><h4><h5><h6>'
        . '<ul><ol><li><blockquote><span><div><table><thead><tbody><tr><th><td>'
        . '<a><img><figure><figcaption><hr>';
    $clean = strip_tags($html, $allowed);

    if (preg_match_all('/<(a|img)\b[^>]*>/i', $clean, $matches)) {
        foreach ($matches[0] as $tag) {
            $allowedTag = preg_match('/^<a\b/i', $tag) ? 'a' : 'img';
            if ($allowedTag === 'a') {
                preg_match('/\bhref\s*=\s*(["\'])(.*?)\1/i', $tag, $href);
                $url = $href[2] ?? '';
                $safe = filter_var($url, FILTER_VALIDATE_URL)
                    && in_array(strtolower((string) parse_url($url, PHP_URL_SCHEME)), ['http', 'https'], true);
                $replacement = $safe
                    ? '<a href="' . htmlspecialchars($url, ENT_QUOTES, 'UTF-8') . '" rel="noopener noreferrer" target="_blank">'
                    : '<a>';
            } else {
                preg_match('/\bsrc\s*=\s*(["\'])(.*?)\1/i', $tag, $src);
                $url = $src[2] ?? '';
                $safe = str_starts_with($url, '/')
                    || (filter_var($url, FILTER_VALIDATE_URL)
                        && in_array(strtolower((string) parse_url($url, PHP_URL_SCHEME)), ['http', 'https'], true));
                $replacement = $safe
                    ? '<img src="' . htmlspecialchars($url, ENT_QUOTES, 'UTF-8') . '" alt="">'
                    : '<img alt="">';
            }
            $clean = str_replace($tag, $replacement, $clean);
        }
    }
    return $clean;
}
