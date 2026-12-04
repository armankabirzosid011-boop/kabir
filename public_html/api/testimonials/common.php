<?php
require_once __DIR__ . '/../helpers.php';
require_once __DIR__ . '/../auth/middleware.php';

function testimonialAdmin(): array {
    return requirePermission('manage_homepage_content');
}

function testimonialRequirePermission(array $admin, string $permission): void {
    if (!hasPermission($admin, $permission)) {
        errorResponse('You do not have permission to perform this testimonial action.', 403);
    }
}

function testimonialText(string $value, int $limit, bool $required = false): string {
    $value = trim(strip_tags($value));
    if (function_exists('mb_substr')) $value = mb_substr($value, 0, $limit);
    if ($required && $value === '') errorResponse('Required testimonial text is missing.', 422);
    return $value;
}

function testimonialAudit(PDO $db, int $testimonialId, array $admin, string $action, ?array $old, ?array $new): void {
    logAudit(
        isset($admin['id']) ? (int) $admin['id'] : null,
        null,
        $action,
        'testimonial',
        $testimonialId,
        $old,
        $new
    );
}
