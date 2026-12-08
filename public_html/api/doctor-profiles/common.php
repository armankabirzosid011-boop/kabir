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

function decorateDoctorProfileIdentity(array $profile): array {
    $doctorId = (int) ($profile['id'] ?? 0);
    $profile['doctor_id'] = $doctorId > 0 ? $doctorId : null;
    $profile['display_name'] = trim((string) ($profile['name'] ?? ''));
    $profile['professional_title'] = trim((string) (
        $profile['designation']
        ?? $profile['specialty']
        ?? ''
    ));

    $status = trim((string) ($profile['status'] ?? 'draft'));
    if (!empty($profile['suspended_at'])) {
        $status = 'suspended';
    }
    $profile['profile_status'] = $status;
    $profile['user_id'] = isset($profile['user_id']) && (int) $profile['user_id'] > 0
        ? (int) $profile['user_id']
        : null;
    return $profile;
}
