<?php

require_once __DIR__ . '/bootstrap.php';

handleCors();
requireMethod('GET');

$user = requireAuth();
wardRoundRequireView($user);

try {
    $db = Database::getInstance();
    $params = [];
    $scope = patientScopeFilter($user, $params, 'a.patient_id');
    $where = "a.status='admitted'";
    if ($scope !== null) {
        $where .= ' AND ' . $scope;
    }
    $sql = 'SELECT a.id AS admission_id, a.patient_id, a.admission_date, a.ward, a.bed_number,
                   a.department, a.admitting_doctor, u.full_name AS admitting_doctor_name,
                   p.full_name, p.name_bn, p.date_of_birth, p.gender, p.register_number,
                   p.blood_group, p.allergies, p.chronic_conditions,
                   (SELECT MAX(wr.round_at) FROM ward_rounds wr
                    WHERE wr.patient_id=a.patient_id AND wr.admission_id=a.id) AS latest_round_at
            FROM admissions a
            JOIN patients p ON p.id=a.patient_id
            LEFT JOIN users u ON u.id=a.admitting_doctor
            WHERE ' . $where . '
            ORDER BY a.admission_date ASC';
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    $patients = $stmt->fetchAll();
    foreach ($patients as &$patient) {
        $patient['allergies'] = json_decode($patient['allergies'] ?? '[]', true) ?: [];
        $patient['chronic_conditions'] = json_decode($patient['chronic_conditions'] ?? '[]', true) ?: [];
    }
    successResponse(['patients' => $patients], 'Ward Round patients loaded');
} catch (Throwable $e) {
    error_log('ward-round/patients.php: ' . $e->getMessage());
    errorResponse('Unable to load admitted Ward Round patients.', 500);
}
