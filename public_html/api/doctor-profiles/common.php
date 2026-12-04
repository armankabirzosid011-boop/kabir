<?php
require_once __DIR__ . '/../database.php';
require_once __DIR__ . '/../helpers.php';
require_once __DIR__ . '/../auth/middleware.php';

function doctorProfileAdmin(): array {
    return requirePermission('view_doctor_profiles');
}

function doctorProfileRequire(array $admin, string $permission): void {
    if (!hasPermission($admin, $permission)) {
        errorResponse('You do not have permission to perform this doctor profile action.', 403);
    }
}

function doctorProfileSlug(string $value): string {
    $value = strtolower(trim($value));
    $value = preg_replace('/[^a-z0-9]+/i', '-', $value) ?: '';
    $value = trim($value, '-');
    return mb_substr($value, 0, 191);
}
