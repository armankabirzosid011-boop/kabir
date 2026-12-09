<?php
/**
 * Centralized doctor identity resolution.
 *
 * doctor_profiles.id is the canonical doctor_id.
 * users.id remains the authenticated actor/account or legacy clinical relationship.
 */

require_once __DIR__ . '/database.php';

function doctorIdentityTableColumnExists(PDO $db, string $table, string $column): bool
{
    $stmt = $db->prepare(
        'SELECT COUNT(*) FROM information_schema.COLUMNS '
        . 'WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=:table_name AND COLUMN_NAME=:column_name'
    );
    $stmt->execute([
        ':table_name' => $table,
        ':column_name' => $column,
    ]);
    return (int) $stmt->fetchColumn() > 0;
}

function doctorIdentityTableExists(PDO $db, string $table): bool
{
    $stmt = $db->prepare(
        'SELECT COUNT(*) FROM information_schema.TABLES '
        . 'WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=:table_name'
    );
    $stmt->execute([':table_name' => $table]);
    return (int) $stmt->fetchColumn() > 0;
}

function doctorIdentityProfileColumnExists(PDO $db): bool
{
    return doctorIdentityTableColumnExists($db, 'doctor_profiles', 'user_id');
}

function resolveDoctorProfile(PDO $db, int $doctorProfileId): ?array
{
    if ($doctorProfileId < 1) return null;
    $stmt = $db->prepare(
        'SELECT id, slug, doctor_key, user_id, name, name_bn, designation, designation_bn, '
        . 'specialty, specialty_bn, status, suspended_at, deleted_at, archived_at '
        . 'FROM doctor_profiles WHERE id=:id AND deleted_at IS NULL LIMIT 1'
    );
    $stmt->execute([':id' => $doctorProfileId]);
    $profile = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$profile) return null;
    if (!empty($profile['archived_at']) || !empty($profile['suspended_at'])) return null;
    if (in_array((string) ($profile['status'] ?? ''), ['trashed', 'archived', 'suspended'], true)) return null;
    return $profile;
}

function resolveDoctorProfileForHistoricalRead(PDO $db, int $doctorProfileId): ?array
{
    if ($doctorProfileId < 1) return null;
    $stmt = $db->prepare(
        'SELECT id, slug, doctor_key, user_id, name, name_bn, designation, designation_bn, '
        . 'specialty, specialty_bn, status, suspended_at, deleted_at, archived_at '
        . 'FROM doctor_profiles WHERE id=:id LIMIT 1'
    );
    $stmt->execute([':id' => $doctorProfileId]);
    return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
}

function resolveDoctorProfileForUser(PDO $db, int $userId): ?array
{
    if ($userId < 1 || !doctorIdentityProfileColumnExists($db)) return null;
    $stmt = $db->prepare(
        'SELECT id, slug, doctor_key, user_id, name, name_bn, designation, designation_bn, '
        . 'specialty, specialty_bn, status, suspended_at, deleted_at, archived_at '
        . 'FROM doctor_profiles '
        . 'WHERE user_id=:user_id AND deleted_at IS NULL'
    );
    $stmt->execute([':user_id' => $userId]);
    $profiles = $stmt->fetchAll(PDO::FETCH_ASSOC);
    if (count($profiles) !== 1) return null;
    $profile = $profiles[0];
    if (!empty($profile['archived_at']) || !empty($profile['suspended_at'])) return null;
    if (in_array((string) ($profile['status'] ?? ''), ['trashed', 'archived', 'suspended'], true)) return null;
    return $profile;
}

function resolveDoctorProfileForUserHistoricalRead(PDO $db, int $userId): ?array
{
    if ($userId < 1 || !doctorIdentityProfileColumnExists($db)) return null;
    $stmt = $db->prepare(
        'SELECT id, slug, doctor_key, user_id, name, name_bn, designation, designation_bn, '
        . 'specialty, specialty_bn, status, suspended_at, deleted_at, archived_at '
        . 'FROM doctor_profiles WHERE user_id=:user_id AND deleted_at IS NULL'
    );
    $stmt->execute([':user_id' => $userId]);
    $profiles = $stmt->fetchAll(PDO::FETCH_ASSOC);
    return count($profiles) === 1 ? $profiles[0] : null;
}

function resolveLegacyUserIdForDoctorProfile(PDO $db, int $doctorProfileId): ?int
{
    if ($doctorProfileId < 1 || !doctorIdentityProfileColumnExists($db)) return null;
    $profile = resolveDoctorProfile($db, $doctorProfileId);
    $userId = (int) ($profile['user_id'] ?? 0);
    if ($userId < 1) return null;
    $stmt = $db->prepare(
        'SELECT id FROM users WHERE id=:id AND is_active=1 LIMIT 1'
    );
    $stmt->execute([':id' => $userId]);
    $found = $stmt->fetchColumn();
    return $found ? (int) $found : null;
}

function doctorIdentityRequestedProfile(PDO $db, array $input, array $actor): ?array
{
    $requestedProfileId = (int) (
        $input['doctor_profile_id']
        ?? $input['doctorId']
        ?? $input['prescribing_doctor_profile_id']
        ?? $input['signing_doctor_profile_id']
        ?? $input['ordering_doctor_profile_id']
        ?? $input['responsible_doctor_profile_id']
        ?? 0
    );
    if ($requestedProfileId > 0) {
        return resolveDoctorProfile($db, $requestedProfileId);
    }

    $actorUserId = (int) ($actor['id'] ?? 0);
    return $actorUserId > 0 ? resolveDoctorProfileForUser($db, $actorUserId) : null;
}

function requireDoctorAction(PDO $db, array $actor, mixed $requestedDoctor): array
{
    $profile = null;
    if (is_int($requestedDoctor) || ctype_digit((string) $requestedDoctor)) {
        $profile = doctorIdentityRequestedProfile($db, [
            'doctor_profile_id' => (int) $requestedDoctor,
        ], $actor);
    } elseif (is_array($requestedDoctor)) {
        $profile = doctorIdentityRequestedProfile($db, $requestedDoctor, $actor);
    }

    if (!$profile) {
        errorResponse(
            'A valid, active, unambiguous doctor profile is required.',
            422
        );
    }

    $actorUserId = (int) ($actor['id'] ?? 0);
    $linkedProfile = resolveDoctorProfileForUser($db, $actorUserId);
    $actorIsSystemAdmin = (string) ($actor['role'] ?? '') === 'admin';
    if (!$actorIsSystemAdmin
        && $linkedProfile
        && (int) $linkedProfile['id'] !== (int) $profile['id']) {
        errorResponse('You are not authorized to act for another doctor.', 403);
    }

    return $profile;
}

function canonicalDoctorFields(PDO $db, mixed $legacyUserId, mixed $canonicalProfileId = null): array
{
    $profile = null;
    if ($canonicalProfileId !== null && (int) $canonicalProfileId > 0) {
        $profile = resolveDoctorProfileForHistoricalRead($db, (int) $canonicalProfileId);
    }
    if (!$profile && $legacyUserId !== null && (int) $legacyUserId > 0) {
        $profile = resolveDoctorProfileForUserHistoricalRead($db, (int) $legacyUserId);
    }
    return [
        'doctor_id' => $profile ? (int) $profile['id'] : null,
        'doctor_profile_id' => $profile ? (int) $profile['id'] : null,
        'doctor_name' => $profile ? (string) ($profile['name'] ?? '') : null,
        'doctor_slug' => $profile ? (string) ($profile['slug'] ?? '') : null,
    ];
}
