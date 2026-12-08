<?php
require_once __DIR__ . '/common.php';
handleCors();
requireMethod('GET');
$admin = doctorProfileAdmin();
doctorProfileRequire($admin, 'view_doctor_profiles');
try {
    $db = Database::getInstance();
    $stmt = $db->query("SELECT * FROM doctor_profiles WHERE deleted_at IS NULL ORDER BY display_order ASC,name ASC");
    $doctors = array_map(
        'decorateDoctorProfileIdentity',
        $stmt->fetchAll(PDO::FETCH_ASSOC)
    );
    successResponse(['doctors' => $doctors], 'Doctor profiles retrieved');
} catch (Throwable $e) {
    error_log('Doctor profile admin list failed: ' . $e->getMessage());
    errorResponse('Could not load doctor profiles.', 500);
}
