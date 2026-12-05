<?php

require_once __DIR__ . '/../database.php';
require_once __DIR__ . '/../helpers.php';
require_once __DIR__ . '/../auth/middleware.php';

handleCors();
requireMethod('GET');

$user = requireAuth();

try {
    $db = Database::getInstance();
    $alerts = [];
    $canViewResults = hasPermission($user, 'view_results');
    $canViewAssigned = hasPermission($user, 'view_all_patients')
        || hasPermission($user, 'view_patients')
        || hasPermission($user, 'view_assigned_patients');

    if ($canViewResults && $canViewAssigned) {
        $params = [];
        $scope = patientScopeFilter($user, $params, 'i.patient_id');
        $where = 'ir.is_abnormal=1';
        if ($scope !== null) {
            $where .= ' AND ' . $scope;
        }
        $stmt = $db->prepare(
            'SELECT ir.id, ir.investigation_id, ir.parameter_name, ir.result_value,
                    ir.unit, ir.recorded_at, i.patient_id, pt.full_name AS patient_name
             FROM investigation_results ir
             JOIN investigations i ON i.id=ir.investigation_id
             LEFT JOIN patients pt ON pt.id=i.patient_id
             WHERE ' . $where . '
             ORDER BY ir.recorded_at DESC LIMIT 20'
        );
        $stmt->execute($params);
        foreach ($stmt->fetchAll() as $row) {
            $alerts[] = [
                'key' => 'investigation-' . $row['id'],
                'type' => 'abnormal_investigation',
                'severity' => 'warning',
                'label' => ($row['patient_name'] ?: 'Patient') . ': ' . $row['parameter_name'] . ' = ' . $row['result_value'],
                'route' => '/PatientProfile',
                'patient_id' => (int) $row['patient_id'],
                'created_at' => $row['recorded_at'],
            ];
        }
    }

    successResponse(['alerts' => $alerts], 'Dashboard alerts loaded');
} catch (Throwable $e) {
    error_log('dashboard/alerts.php: ' . $e->getMessage());
    errorResponse('Unable to load dashboard alerts.', 500);
}
