<?php

require_once __DIR__ . '/../database.php';
require_once __DIR__ . '/../helpers.php';
require_once __DIR__ . '/../auth/middleware.php';

handleCors();
requireMethod('GET');

$user = requireAuth();
$patientId = (int) getParam('id', 0);
if ($patientId < 1) {
    errorResponse('Patient ID is required.', 400);
}
requirePatientScope($user, $patientId);

try {
    $db = Database::getInstance();
    $tableExists = static function (PDO $db, string $table): bool {
        $stmt = $db->prepare(
            'SELECT COUNT(*) FROM information_schema.TABLES
             WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=:table_name'
        );
        $stmt->execute([':table_name' => $table]);
        return (int) $stmt->fetchColumn() > 0;
    };
    $summary = [
        'patient_id' => $patientId,
        'appointments' => [],
        'admissions' => [],
        'prescriptions' => [],
        'investigations' => [],
        'vitals' => [],
        'payments' => [],
    ];

    $fetchList = static function (PDO $db, string $sql, array $params) {
        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    };

    if ($tableExists($db, 'appointments')) {
        $summary['appointments'] = $fetchList($db,
            'SELECT * FROM appointments WHERE patient_id=:patient_id
             ORDER BY appointment_date DESC, appointment_time DESC LIMIT 50',
            [':patient_id' => $patientId]);
    }

    if ($tableExists($db, 'admissions')) {
        $summary['admissions'] = $fetchList($db,
            'SELECT * FROM admissions WHERE patient_id=:patient_id
             ORDER BY created_at DESC LIMIT 50',
            [':patient_id' => $patientId]);
    }

    if ($tableExists($db, 'prescriptions') && hasPermission($user, 'view_prescriptions')) {
        $summary['prescriptions'] = $fetchList($db,
            'SELECT * FROM prescriptions WHERE patient_id=:patient_id
             ORDER BY created_at DESC LIMIT 50',
            [':patient_id' => $patientId]);
    }

    if ($tableExists($db, 'investigations') && hasPermission($user, 'view_results')) {
        $summary['investigations'] = $fetchList($db,
            'SELECT * FROM investigations WHERE patient_id=:patient_id
             ORDER BY ordered_at DESC LIMIT 50',
            [':patient_id' => $patientId]);
    }

    if ($tableExists($db, 'vital_signs') && hasPermission($user, 'view_vitals')) {
        $summary['vitals'] = $fetchList($db,
            'SELECT * FROM vital_signs WHERE patient_id=:patient_id
             ORDER BY id DESC LIMIT 50',
            [':patient_id' => $patientId]);
    }

    if ($tableExists($db, 'payments') && (hasPermission($user, 'view_finances') || hasPermission($user, 'view_all_finances'))) {
        $summary['payments'] = $fetchList($db,
            'SELECT * FROM payments WHERE patient_id=:patient_id
             ORDER BY created_at DESC LIMIT 50',
            [':patient_id' => $patientId]);
    }

    successResponse($summary, 'Patient relationship summary loaded');
} catch (Throwable $e) {
    error_log('patients/summary.php: ' . $e->getMessage());
    errorResponse('Unable to load patient relationship summary.', 500);
}
