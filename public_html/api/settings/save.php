<?php
/**
 * Settings API - Save
 * 
 * POST /api/settings/save.php
 * Headers: Authorization: Bearer <token>
 * Body: { "key": "clinic_name", "value": "My Clinic" }
 */

require_once __DIR__ . '/../database.php';
require_once __DIR__ . '/../helpers.php';
require_once __DIR__ . '/../auth/middleware.php';

handleCors();
requireMethod('POST');

$user = requirePermission('manage_settings');
requireCsrfToken();

$input = getJsonInput();
$missing = validateRequired($input, ['key']);
if ($missing) {
    errorResponse('Missing required fields', 400, ['missing_fields' => $missing]);
}

$key = sanitizeString($input['key']);
$allowedClinicKeys = ['care_management_settings_v1', 'practice'];
if (!in_array($key, $allowedClinicKeys, true)) {
    errorResponse('This setting key is not configurable by this API.', 422);
}
$value = $input['value'] ?? '';
$group = isset($input['group']) ? sanitizeString($input['group']) : 'general';
if ($key === 'care_management_settings_v1') {
    if (!is_array($value)) errorResponse('Care management settings must be a structured object.', 422);
    $requiredSections = ['practice', 'doctors', 'hospital', 'patients', 'billing', 'general'];
    foreach ($requiredSections as $section) {
        if (!array_key_exists($section, $value)) {
            errorResponse('The settings object is missing the ' . $section . ' section.', 422);
        }
    }
    if (!is_array($value['practice']) || trim((string) ($value['practice']['name'] ?? '')) === '') {
        errorResponse('Practice name is required.', 422);
    }
    if (($value['practice']['timeZone'] ?? '') !== 'Asia/Dhaka'
        && !preg_match('/^[A-Za-z_]+\/[A-Za-z_]+$/', (string) ($value['practice']['timeZone'] ?? ''))) {
        errorResponse('Invalid practice timezone.', 422);
    }
    if (!is_array($value['doctors'])) errorResponse('Doctor configuration must be a list.', 422);
    foreach ($value['doctors'] as $doctor) {
        if (!is_array($doctor) || trim((string) ($doctor['name'] ?? '')) === '') {
            errorResponse('Each doctor requires a name.', 422);
        }
        $fee = (float) ($doctor['chamber']['consultationFee'] ?? 0);
        $slot = (int) ($doctor['chamber']['slotMinutes'] ?? 0);
        $limit = (int) ($doctor['chamber']['dailyLimit'] ?? 0);
        if ($fee < 0 || $slot < 1 || $limit < 1) {
            errorResponse('Invalid doctor appointment or fee configuration.', 422);
        }
    }
    $sequenceDigits = (int) ($value['patients']['sequenceDigits'] ?? 0);
    if ($sequenceDigits < 1 || $sequenceDigits > 12) {
        errorResponse('Patient ID sequence length must be between 1 and 12.', 422);
    }
    $printCopies = (int) ($value['general']['printCopies'] ?? 0);
    if ($printCopies < 1 || $printCopies > 10) {
        errorResponse('Print copies must be between 1 and 10.', 422);
    }
    if (($value['billing']['currency'] ?? 'BDT') !== 'BDT') {
        errorResponse('Only BDT is currently configured as the clinic currency.', 422);
    }
}

// Encode value as JSON if it's an array/object, otherwise store as-is
if (is_array($value) || is_object($value)) {
    $storedValue = json_encode($value, JSON_UNESCAPED_UNICODE);
} else {
    $storedValue = $value;
}

try {
    $db = Database::getInstance();
    
    // Check if setting exists
    $stmt = $db->prepare('SELECT setting_value FROM site_settings WHERE setting_key = :key LIMIT 1');
    $stmt->execute([':key' => $key]);
    $existing = $stmt->fetch();
    $oldValue = $existing ? $existing['setting_value'] : null;
    
    if ($existing) {
        $stmt = $db->prepare('UPDATE site_settings SET setting_value = :value, setting_group = :sgroup, updated_by = :updated_by, updated_at = NOW() WHERE setting_key = :key');
        $stmt->execute([
            ':value' => $storedValue,
            ':sgroup' => $group,
            ':updated_by' => ($user['session_type'] ?? 'user') === 'user' ? $user['id'] : null,
            ':key' => $key,
        ]);
    } else {
        $stmt = $db->prepare('INSERT INTO site_settings (setting_key, setting_value, setting_group, updated_by, created_at, updated_at) VALUES (:key, :value, :sgroup, :updated_by, NOW(), NOW())');
        $stmt->execute([
            ':key' => $key,
            ':value' => $storedValue,
            ':sgroup' => $group,
            ':updated_by' => ($user['session_type'] ?? 'user') === 'user' ? $user['id'] : null,
        ]);
    }
    logAudit(
        (int) $user['id'],
        null,
        $existing ? 'settings_updated' : 'settings_created',
        'settings',
        null,
        $oldValue !== null ? ['value' => $oldValue] : null,
        ['key' => $key, 'value' => $value, 'group' => $group]
    );
    
    successResponse([
        'key' => $key,
        'value' => $value,
        'group' => $group,
    ], 'Setting saved successfully');
    
} catch (\Exception $e) {
    error_log('Save settings error: ' . $e->getMessage());
    errorResponse('Failed to save setting', 500);
}
