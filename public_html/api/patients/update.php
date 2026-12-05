<?php
/**
 * Update Patient API
 * 
 * POST /api/patients/update.php
 * Body: { id, fullName, nameBn, dateOfBirth, gender, phone, email, ... }
 */

require_once __DIR__ . '/../database.php';
require_once __DIR__ . '/../helpers.php';
require_once __DIR__ . '/../auth/middleware.php';

handleCors();
requireMethod('POST');

$user = requireAuth();
requireCsrfToken();
if (!hasPermission($user, 'manage_patient_records')) {
    errorResponse('Access denied. You cannot edit patient records.', 403);
}
$input = getJsonInput();

$id = (int)($input['id'] ?? 0);
if (!$id) {
    errorResponse('Patient ID is required', 400);
}

try {
    $db = Database::getInstance();
    
    // Fetch existing patient
    $stmt = $db->prepare('SELECT * FROM patients WHERE id = :id');
    $stmt->execute([':id' => $id]);
    $existing = $stmt->fetch();
    
    if (!$existing) {
        errorResponse('Patient not found', 404);
    }
    requirePatientScope($user, $id);
    
    // Build update fields
    $updates = [];
    $params = [':id' => $id];
    
    $fields = [
        'full_name' => 'fullName',
        'name_bn' => 'nameBn',
        'gender' => 'gender',
        'phone' => 'phone',
        'email' => 'email',
        'address' => 'address',
        'blood_group' => 'bloodGroup',
        'patient_type' => 'patientType',
        'photo_url' => 'photo',
        'status' => 'status',
        'registration_complete' => 'registrationComplete',
    ];
    
    foreach ($fields as $dbField => $inputKey) {
        if (array_key_exists($inputKey, $input)) {
            $value = null;
            if ($inputKey === 'gender') {
                $value = in_array($input[$inputKey], ['male', 'female', 'other']) ? $input[$inputKey] : 'male';
            } elseif ($inputKey === 'patientType') {
                $value = in_array($input[$inputKey], ['outdoor', 'indoor', 'emergency', 'admitted']) ? $input[$inputKey] : 'outdoor';
            } elseif ($inputKey === 'phone') {
                $value = sanitizePhone($input[$inputKey]);
                if ($value !== null && $value !== '' && !preg_match('/^[0-9+() .-]{7,32}$/', $value)) {
                    errorResponse('Invalid phone number', 422);
                }
            } elseif ($inputKey === 'email') {
                $value = sanitizeEmail($input[$inputKey]);
                if ($value !== null && $value !== '' && !filter_var($value, FILTER_VALIDATE_EMAIL)) {
                    errorResponse('Invalid email address', 422);
                }
            } elseif ($inputKey === 'bloodGroup') {
                $value = $input[$inputKey] === 'unknown' ? null : sanitizeString($input[$inputKey]);
            } elseif ($inputKey === 'registrationComplete') {
                $value = filter_var(
                    $input[$inputKey],
                    FILTER_VALIDATE_BOOLEAN,
                    FILTER_NULL_ON_FAILURE
                );
                if ($value === null) {
                    errorResponse('Invalid registrationComplete value', 422);
                }
                $value = $value ? 1 : 0;
            } else {
                $rawValue = $input[$inputKey];
                $value = $rawValue === null || $rawValue === '' ? null : sanitizeString($rawValue);
            }
            $updates[] = "$dbField = :$dbField";
            $params[":$dbField"] = $value ?: null;
        }
    }
    
    // Handle numeric fields
    if (array_key_exists('weight', $input)) {
        if ($input['weight'] === null || $input['weight'] === '') {
            $updates[] = 'weight = NULL';
        } else {
        if (!is_numeric($input['weight']) || (float) $input['weight'] < 0) {
            errorResponse('Invalid weight value', 422);
        }
        $updates[] = 'weight = :weight';
        $params[':weight'] = floatval($input['weight']) ?: null;
        }
    }
    if (array_key_exists('height', $input)) {
        if ($input['height'] === null || $input['height'] === '') {
            $updates[] = 'height = NULL';
        } else {
        if (!is_numeric($input['height']) || (float) $input['height'] < 0) {
            errorResponse('Invalid height value', 422);
        }
        $updates[] = 'height = :height';
        $params[':height'] = floatval($input['height']) ?: null;
        }
    }
    if (array_key_exists('dateOfBirth', $input)) {
        if ($input['dateOfBirth'] === null || $input['dateOfBirth'] === '') {
            $updates[] = 'date_of_birth = NULL';
        } else {
        $dob = (string) $input['dateOfBirth'];
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $dob) || strtotime($dob) === false) {
            errorResponse('Invalid date of birth', 422);
        }
        if (strtotime($dob) > time()) {
            errorResponse('Date of birth cannot be in the future', 422);
        }
        $updates[] = 'date_of_birth = :date_of_birth';
        $params[':date_of_birth'] = $input['dateOfBirth'] ?: null;
        }
    }
    
    // Handle JSON fields
    if (array_key_exists('allergies', $input)) {
        if (!is_array($input['allergies'])) errorResponse('Invalid allergies value', 422);
        $updates[] = 'allergies = :allergies';
        $params[':allergies'] = json_encode($input['allergies']);
    }
    if (array_key_exists('chronicConditions', $input)) {
        if (!is_array($input['chronicConditions'])) errorResponse('Invalid chronicConditions value', 422);
        $updates[] = 'chronic_conditions = :chronic_conditions';
        $params[':chronic_conditions'] = json_encode($input['chronicConditions']);
    }
    if (array_key_exists('pastSurgicalHistory', $input)) {
        $updates[] = 'past_surgical_history = :past_surgical_history';
        $params[':past_surgical_history'] = $input['pastSurgicalHistory'] === null || $input['pastSurgicalHistory'] === ''
            ? null
            : sanitizeString($input['pastSurgicalHistory']);
    }
    
    if (empty($updates)) {
        errorResponse('No fields to update', 400);
    }
    
    $updates[] = 'updated_at = NOW()';
    $updateStr = implode(', ', $updates);
    
    $db->beginTransaction();
    
    $updateStmt = $db->prepare("UPDATE patients SET $updateStr WHERE id = :id");
    $updateStmt->execute($params);
    
    // Fetch updated patient
    $fetchStmt = $db->prepare('SELECT * FROM patients WHERE id = :id');
    $fetchStmt->execute([':id' => $id]);
    $updated = $fetchStmt->fetch();
    
    $db->commit();
    
    logAudit($user['id'], $id, 'update', 'patient', $id, $existing, $updated);
    
    successResponse($updated, 'Patient updated successfully');
    
} catch (\Exception $e) {
    if (isset($db) && $db->inTransaction()) {
        $db->rollBack();
    }
    error_log('Update patient error: ' . $e->getMessage());
    errorResponse('Failed to update patient', 500);
}
