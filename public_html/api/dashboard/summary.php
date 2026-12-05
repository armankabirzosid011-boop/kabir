<?php

require_once __DIR__ . '/../database.php';
require_once __DIR__ . '/../helpers.php';
require_once __DIR__ . '/../auth/middleware.php';

handleCors();
requireMethod('GET');

$user = requireAuth();

try {
    $db = Database::getInstance();
    $tableExists = static function (PDO $db, string $table): bool {
        $stmt = $db->prepare(
            'SELECT COUNT(*) FROM information_schema.TABLES
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :table_name'
        );
        $stmt->execute([':table_name' => $table]);
        return (int) $stmt->fetchColumn() > 0;
    };

    $countTable = static function (PDO $db, string $table, string $where = '1=1', array $params = []): int {
        $stmt = $db->prepare("SELECT COUNT(*) FROM $table WHERE $where");
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    };

    $role = (string) ($user['role'] ?? 'staff');
    $roleLabels = [
        'doctor' => 'Doctor',
        'consultant_doctor' => 'Consultant Doctor',
        'intern_doctor' => 'Intern Doctor',
        'medical_officer' => 'Medical Officer',
        'assistant_professor' => 'Assistant Professor',
        'associate_professor' => 'Associate Professor',
        'professor' => 'Professor',
        'assistant_registrar' => 'Assistant Registrar',
        'registrar' => 'Registrar',
        'nurse' => 'Nurse',
        'reception' => 'Reception',
        'staff' => 'Staff',
        'admin' => 'Administrator',
    ];

    $counts = [
        'authorized_patients' => 0,
        'appointments_today' => 0,
        'admissions_active' => 0,
        'beds_available' => 0,
        'beds_occupied' => 0,
        'pending_prescriptions' => 0,
        'new_investigation_results' => 0,
        'unpaid_payments' => 0,
    ];

    if ($tableExists($db, 'patients')
        && (hasPermission($user, 'view_all_patients') || hasPermission($user, 'view_patients') || hasPermission($user, 'view_assigned_patients'))) {
        $params = [];
        $where = '1=1';
        $scope = patientScopeFilter($user, $params, 'p.id');
        if ($scope !== null) {
            $where = $scope;
        }
        $counts['authorized_patients'] = $countTable($db, 'patients p', $where, $params);
    }

    if ($tableExists($db, 'appointments') && hasPermission($user, 'view_appointments')) {
        $params = [];
        $where = 'appointment_date = (CURRENT_DATE())';
        if (hasPermission($user, 'view_all_patients') || hasPermission($user, 'view_patients') || hasPermission($user, 'view_assigned_patients')) {
            $scope = patientScopeFilter($user, $params, 'a.patient_id');
            if ($scope !== null) {
                $where .= ' AND ' . $scope;
            }
        } else {
            $where .= ' AND 1=0';
        }
        $stmt = $db->prepare('SELECT COUNT(*) FROM appointments a WHERE ' . $where);
        $stmt->execute($params);
        $counts['appointments_today'] = (int) $stmt->fetchColumn();
    }

    if ($tableExists($db, 'admissions')) {
        $params = [];
        $where = 'status = \'admitted\'';
        if (hasPermission($user, 'view_all_patients') || hasPermission($user, 'view_patients') || hasPermission($user, 'view_assigned_patients')) {
            $scope = patientScopeFilter($user, $params, 'a.patient_id');
            if ($scope !== null) {
                $where .= ' AND ' . $scope;
            }
        } else {
            $where .= ' AND 1=0';
        }
        $stmt = $db->prepare('SELECT COUNT(*) FROM admissions a WHERE ' . $where);
        $stmt->execute($params);
        $counts['admissions_active'] = (int) $stmt->fetchColumn();
    }

    if ($tableExists($db, 'beds') && (hasPermission($user, 'view_beds') || hasPermission($user, 'manage_beds'))) {
        $counts['beds_available'] = $countTable($db, 'beds', "status='available'");
        $counts['beds_occupied'] = $countTable($db, 'beds', "status='occupied'");
    }

    if ($tableExists($db, 'prescriptions') && hasPermission($user, 'view_prescriptions')) {
        $params = [];
        $where = "status IN ('draft','draft_awaiting_approval','pending_approval')";
        if (hasPermission($user, 'view_all_patients') || hasPermission($user, 'view_patients') || hasPermission($user, 'view_assigned_patients')) {
            $scope = patientScopeFilter($user, $params, 'prescriptions.patient_id');
            if ($scope !== null) {
                $where .= ' AND ' . $scope;
            }
        } else {
            $where .= ' AND 1=0';
        }
        $counts['pending_prescriptions'] = $countTable($db, 'prescriptions', $where, $params);
    }

    if ($tableExists($db, 'investigation_results') && hasPermission($user, 'view_results')) {
        if ($tableExists($db, 'investigations')
            && (hasPermission($user, 'view_all_patients') || hasPermission($user, 'view_patients') || hasPermission($user, 'view_assigned_patients'))) {
            $params = [];
            $scope = patientScopeFilter($user, $params, 'i.patient_id');
            $where = 'ir.recorded_at >= (NOW() - INTERVAL 24 HOUR)';
            if ($scope !== null) {
                $where .= ' AND ' . $scope;
            }
            $stmt = $db->prepare(
                'SELECT COUNT(*) FROM investigation_results ir
                 JOIN investigations i ON i.id = ir.investigation_id
                 WHERE ' . $where
            );
            $stmt->execute($params);
            $counts['new_investigation_results'] = (int) $stmt->fetchColumn();
        }
    }

    if ($tableExists($db, 'payments') && (hasPermission($user, 'view_finances') || hasPermission($user, 'view_all_finances'))) {
        $params = [];
        $where = "status IN ('pending','unpaid','overdue')";
        if (hasPermission($user, 'view_all_patients') || hasPermission($user, 'view_patients') || hasPermission($user, 'view_assigned_patients')) {
            $scope = patientScopeFilter($user, $params, 'payments.patient_id');
            if ($scope !== null) {
                $where .= ' AND ' . $scope;
            }
        } else {
            $where .= ' AND 1=0';
        }
        $counts['unpaid_payments'] = $countTable($db, 'payments', $where, $params);
    }

    successResponse([
        'role' => $role,
        'role_title' => $roleLabels[$role] ?? 'Staff',
        'counts' => $counts,
        'timezone' => 'Asia/Dhaka',
        'generated_at' => gmdate('c'),
    ], 'Dashboard summary loaded');
} catch (Throwable $e) {
    error_log('dashboard/summary.php: ' . $e->getMessage());
    errorResponse('Unable to load dashboard summary.', 500);
}
