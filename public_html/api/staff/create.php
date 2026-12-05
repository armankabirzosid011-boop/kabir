<?php
/**
 * Create Staff / User API
 * 
 * POST /api/staff/create.php
 */

require_once __DIR__ . '/../database.php';
require_once __DIR__ . '/../helpers.php';
require_once __DIR__ . '/../auth/middleware.php';

handleCors();
requireMethod('POST');

$user = requirePermission('staff.create');
$input = getJsonInput();

// Validate required fields
$missing = [];
foreach (['email', 'password', 'role'] as $required) {
    if (!array_key_exists($required, $input) || $input[$required] === '') $missing[] = $required;
}
$fullNameInput = $input['fullName'] ?? $input['full_name'] ?? null;
if (!is_string($fullNameInput) || trim($fullNameInput) === '') $missing[] = 'fullName';
if ($missing) {
    errorResponse('Missing required fields', 400, ['missing_fields' => $missing]);
}

$email = sanitizeEmail($input['email']);
if (!$email) {
    errorResponse('Invalid email address', 400);
}

// Validate password strength
$passwordError = validatePasswordStrength($input['password']);
if ($passwordError) {
    errorResponse($passwordError, 400);
}

// Validate role
$allowedRoles = ['admin', 'consultant_doctor', 'medical_officer', 'intern_doctor',
                 'nurse', 'staff', 'reception', 'doctor',
                 'assistant_registrar', 'registrar',
                 'assistant_professor', 'associate_professor', 'professor'];
$role = $input['role'];
if ($role === 'admin') {
    errorResponse('Creating administrator accounts through staff management is prohibited.',403);
}
if (!in_array($role, $allowedRoles)) {
    errorResponse('Invalid role. Allowed: ' . implode(', ', $allowedRoles), 400);
}

$fullName = sanitizeString($fullNameInput);
$nameBn = isset($input['nameBn']) ? sanitizeString($input['nameBn']) : null;
$specialization = isset($input['specialization']) ? sanitizeString($input['specialization']) : null;
$phone = isset($input['phone']) ? sanitizePhone($input['phone']) : null;
$bmdcRegistration = isset($input['bmdcRegistration']) ? sanitizeString($input['bmdcRegistration']) : null;

try {
    $db = Database::getInstance();
    $db->beginTransaction();
    
    // Check for duplicate email
    $stmt = $db->prepare('SELECT id FROM users WHERE email = :email LIMIT 1');
    $stmt->execute([':email' => $email]);
    if ($stmt->fetch()) {
        errorResponse('A user with this email already exists', 409);
    }
    if ($phone) {
        $phoneCheck = $db->prepare('SELECT id FROM users WHERE phone=:phone LIMIT 1');
        $phoneCheck->execute([':phone' => $phone]);
        if ($phoneCheck->fetch()) errorResponse('A user with this phone number already exists', 409);
    }
    
    $passwordHash = password_hash($input['password'], PASSWORD_DEFAULT);
    
    ensureUsersSchema($db);
    $stmt = $db->prepare('
        INSERT INTO users (email, password_hash, full_name, name_bn, role, specialization, phone, bmdc_registration, is_active, registration_status)
        VALUES (:email, :password_hash, :full_name, :name_bn, :role, :specialization, :phone, :bmdc_registration, 0, "pending")
    ');
    
    $stmt->execute([
        ':email' => $email,
        ':password_hash' => $passwordHash,
        ':full_name' => $fullName,
        ':name_bn' => $nameBn,
        ':role' => $role,
        ':specialization' => $specialization,
        ':phone' => $phone,
        ':bmdc_registration' => $bmdcRegistration,
    ]);
    
    $staffId = (int)$db->lastInsertId();
    $profileTable = $db->query("
        SELECT COUNT(*) FROM information_schema.TABLES
        WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='staff_profiles'
    ")->fetchColumn();
    if ((int) $profileTable > 0) {
        $profile = $db->prepare("
            INSERT INTO staff_profiles
                (user_id, employee_number, department, designation, employment_type, joining_date,
                 employment_status, emergency_contact, address, created_by, updated_by)
            VALUES
                (:user_id, :employee_number, :department, :designation, :employment_type, :joining_date,
                 'active', :emergency_contact, :address, :actor, :actor)
        ");
        $profile->execute([
            ':user_id' => $staffId,
            ':employee_number' => trim((string) ($input['employeeNumber'] ?? $input['employee_number'] ?? '')) ?: null,
            ':department' => trim((string) ($input['department'] ?? '')) ?: null,
            ':designation' => trim((string) ($input['designation'] ?? $specialization ?? '')) ?: null,
            ':employment_type' => trim((string) ($input['employmentType'] ?? $input['employment_type'] ?? 'full_time')),
            ':joining_date' => trim((string) ($input['joiningDate'] ?? $input['joining_date'] ?? '')) ?: null,
            ':emergency_contact' => trim((string) ($input['emergencyContact'] ?? $input['emergency_contact'] ?? '')) ?: null,
            ':address' => trim((string) ($input['address'] ?? '')) ?: null,
            ':actor' => (int) $user['id'],
        ]);
    }
    
    // Fetch created staff
    $fetchStmt = $db->prepare('SELECT id, email, full_name, name_bn, role, specialization, phone, photo_url, signature_url, bmdc_registration, is_active, created_at FROM users WHERE id = :id');
    $fetchStmt->execute([':id' => $staffId]);
    $staff = $fetchStmt->fetch();
    
    logAudit($user['id'], null, 'create', 'user', $staffId, null, $staff);
    $db->commit();
    
    successResponse($staff, 'Staff member created successfully');
    
} catch (\InvalidArgumentException $e) {
    if (isset($db) && $db->inTransaction()) $db->rollBack();
    errorResponse($e->getMessage(), 422);
} catch (\Throwable $e) {
    error_log('Create staff error: ' . $e->getMessage());
    errorResponse('Failed to create staff member', 500);
}
