<?php

require_once __DIR__ . '/../database.php';
require_once __DIR__ . '/../helpers.php';
require_once __DIR__ . '/../auth/middleware.php';

handleCors();
requireMethod('GET');

$user = requireAuth();

try {
    $db = Database::getInstance();
    $tasks = [];

    $patientScopeAllowed = hasPermission($user, 'view_all_patients')
        || hasPermission($user, 'view_patients')
        || hasPermission($user, 'view_assigned_patients');

    if ($patientScopeAllowed && hasPermission($user, 'view_prescriptions')) {
        $check = $db->query(
            "SELECT COUNT(*) FROM information_schema.TABLES
             WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='prescriptions'"
        );
        if ((int) $check->fetchColumn() > 0) {
            $params = [];
            $scope = patientScopeFilter($user, $params, 'p.patient_id');
            $where = "p.status IN ('draft','draft_awaiting_approval','pending_approval')";
            if ($scope !== null) {
                $where .= ' AND ' . $scope;
            }
            $stmt = $db->prepare(
                'SELECT p.id, p.patient_id, p.status, p.created_at,
                        pt.full_name AS patient_name
                 FROM prescriptions p
                 LEFT JOIN patients pt ON pt.id=p.patient_id
                 WHERE ' . $where . ' ORDER BY p.created_at DESC LIMIT 20'
            );
            $stmt->execute($params);
            foreach ($stmt->fetchAll() as $row) {
                $tasks[] = [
                    'key' => 'prescription-' . $row['id'],
                    'type' => 'prescription',
                    'label' => 'Review prescription for ' . ($row['patient_name'] ?: 'patient'),
                    'route' => '/EmergencyPrescription',
                    'patient_id' => (int) $row['patient_id'],
                    'status' => (string) $row['status'],
                    'created_at' => $row['created_at'],
                ];
            }
        }
    }

    if ($patientScopeAllowed && hasPermission($user, 'view_appointments')) {
        $check = $db->query(
            "SELECT COUNT(*) FROM information_schema.TABLES
             WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='appointments'"
        );
        if ((int) $check->fetchColumn() > 0) {
            $params = [];
            $scope = patientScopeFilter($user, $params, 'a.patient_id');
            $where = "a.appointment_date=CURRENT_DATE() AND a.status IN ('pending','confirmed')";
            if ($scope !== null) {
                $where .= ' AND ' . $scope;
            }
            $stmt = $db->prepare(
                'SELECT a.id, a.patient_id, a.status, a.appointment_time,
                        COALESCE(p.full_name, a.patient_name) AS patient_name
                 FROM appointments a
                 LEFT JOIN patients p ON p.id=a.patient_id
                 WHERE ' . $where . ' ORDER BY a.appointment_time ASC LIMIT 20'
            );
            $stmt->execute($params);
            foreach ($stmt->fetchAll() as $row) {
                $tasks[] = [
                    'key' => 'appointment-' . $row['id'],
                    'type' => 'appointment',
                    'label' => 'Process appointment for ' . ($row['patient_name'] ?: 'patient'),
                    'route' => '/Appointments',
                    'patient_id' => (int) $row['patient_id'],
                    'status' => (string) $row['status'],
                    'created_at' => $row['appointment_time'],
                ];
            }
        }
    }

    successResponse(['tasks' => $tasks], 'Dashboard tasks loaded');
} catch (Throwable $e) {
    error_log('dashboard/tasks.php: ' . $e->getMessage());
    errorResponse('Unable to load dashboard tasks.', 500);
}
