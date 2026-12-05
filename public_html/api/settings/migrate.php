<?php
require_once __DIR__ . '/../database.php';
require_once __DIR__ . '/../helpers.php';
require_once __DIR__ . '/../auth/middleware.php';
require_once __DIR__ . '/../preferences/bootstrap.php';

handleCors();
requireMethod('POST');
$user = requirePermission('manage_settings');

try {
    $db = Database::getInstance();
    $db->beginTransaction();

    $prefDb = preferencesDb();
    $prefStmt = $prefDb->prepare(
        'SELECT pref_value FROM user_preferences
         WHERE owner_key=:owner AND pref_key=:key
         LIMIT 1'
    );
    $prefStmt->execute([
        ':owner' => 'clinic:1',
        ':key' => 'care_management_settings_v1',
    ]);
    $legacy = $prefStmt->fetchColumn();
    $migrated = false;
    if (is_string($legacy) && trim($legacy) !== '') {
        $decoded = json_decode($legacy, true);
        if (!is_array($decoded)) throw new InvalidArgumentException('Legacy settings value is not valid JSON.');

        $settingStmt = $db->prepare(
            'SELECT setting_value FROM site_settings WHERE setting_key=:key LIMIT 1'
        );
        $settingStmt->execute([':key' => 'care_management_settings_v1']);
        $existing = $settingStmt->fetchColumn();

        if ($existing === false) {
            $insert = $db->prepare("
                INSERT INTO site_settings
                    (setting_key, setting_value, setting_group, description, updated_by, created_at, updated_at)
                VALUES
                    (:key, :value, 'practice', 'Migrated clinic settings', :actor, NOW(), NOW())
            ");
            $insert->execute([
                ':key' => 'care_management_settings_v1',
                ':value' => json_encode($decoded, JSON_UNESCAPED_UNICODE),
                ':actor' => (int) $user['id'],
            ]);
            $migrated = true;
        }
    }

    $db->commit();
    logAudit(
        (int) $user['id'],
        null,
        'settings_migrated',
        'settings',
        null,
        null,
        ['key' => 'care_management_settings_v1', 'migrated' => $migrated]
    );
    successResponse(['migrated' => $migrated], 'Settings migration completed');
} catch (\InvalidArgumentException $e) {
    if (isset($db) && $db->inTransaction()) $db->rollBack();
    errorResponse($e->getMessage(), 422);
} catch (Throwable $e) {
    if (isset($db) && $db->inTransaction()) $db->rollBack();
    error_log('Settings migration failed: ' . $e->getMessage());
    errorResponse('Settings migration failed.', 500);
}
