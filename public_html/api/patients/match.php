<?php

require_once __DIR__ . '/../database.php';
require_once __DIR__ . '/../helpers.php';
require_once __DIR__ . '/../auth/middleware.php';

handleCors();
requireMethod('POST');

$user = requireAuth();
if (!hasPermission($user, 'register_patient')
    && !hasPermission($user, 'view_assigned_patients')
    && !hasPermission($user, 'view_all_patients')
    && !hasPermission($user, 'view_patients')) {
    errorResponse('Access denied. You cannot search patient identities.', 403);
}

$input = getJsonInput();
$phone = sanitizePhone((string) ($input['phone'] ?? ''));
$email = isset($input['email']) ? sanitizeEmail((string) $input['email']) : null;
$registerNumber = trim((string) ($input['registerNumber'] ?? $input['register_number'] ?? ''));

if ($phone === '' && $email === '' && $registerNumber === '') {
    errorResponse('Provide phone, email or registration number.', 422);
}

try {
    $db = Database::getInstance();
    $matches = [];
    $params = [];
    $clauses = [];

    if ($phone !== '') {
        $normalized = preg_replace('/\D+/', '', $phone) ?: '';
        $national = strlen($normalized) === 11 && str_starts_with($normalized, '0')
            ? substr($normalized, 1)
            : $normalized;
        $clauses[] = '(phone = :phone_exact OR phone = :phone_national)';
        $params[':phone_exact'] = $normalized;
        $params[':phone_national'] = $national;
    }
    if ($email) {
        $clauses[] = 'LOWER(email) = :email';
        $params[':email'] = strtolower($email);
    }
    if ($registerNumber !== '') {
        $clauses[] = 'register_number = :register_number';
        $params[':register_number'] = $registerNumber;
    }

    $scopeParams = [];
    $scope = null;
    if (!hasPermission($user, 'view_all_patients') && !hasPermission($user, 'view_patients')) {
        $scope = patientScopeFilter($user, $scopeParams, 'p.id');
    }

    $sql = 'SELECT p.id, p.register_number, p.full_name, p.name_bn, p.date_of_birth,
                   p.gender, p.phone, p.email, p.status, p.registration_complete
            FROM patients p';
    $where = [];
    if ($clauses) {
        $where[] = '(' . implode(' OR ', $clauses) . ')';
    }
    if ($scope !== null) {
        $where[] = $scope;
    }
    if ($where) {
        $sql .= ' WHERE ' . implode(' AND ', $where);
    }
    $sql .= ' ORDER BY p.updated_at DESC, p.id DESC LIMIT 20';

    $stmt = $db->prepare($sql);
    foreach (array_merge($params, $scopeParams) as $key => $value) {
        $stmt->bindValue($key, $value);
    }
    $stmt->execute();
    foreach ($stmt->fetchAll() as $row) {
        $matchFields = [];
        if ($phone !== '' && preg_replace('/\D+/', '', (string) $row['phone']) === preg_replace('/\D+/', '', $phone)) {
            $matchFields[] = 'phone';
        }
        if ($email && strtolower((string) $row['email']) === strtolower($email)) {
            $matchFields[] = 'email';
        }
        if ($registerNumber !== '' && (string) $row['register_number'] === $registerNumber) {
            $matchFields[] = 'register_number';
        }
        $row['match_fields'] = $matchFields;
        $matches[] = $row;
    }

    successResponse([
        'matches' => $matches,
        'requires_confirmation' => !empty($matches),
    ], 'Patient identity matches loaded');
} catch (Throwable $e) {
    error_log('patients/match.php: ' . $e->getMessage());
    errorResponse('Unable to search patient identities.', 500);
}
