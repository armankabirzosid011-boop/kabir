<?php
require_once __DIR__ . '/common.php';
handleCors();
requireMethod('GET');
doctorCvAdmin();
$doctorKey = doctorCvKey(getParam('doctor_id', getParam('doctor_key', '')));

try {
    $db = Database::getInstance();
    $stmt = $db->prepare('SELECT * FROM doctor_cvs WHERE doctor_key=:doctor_key');
    $stmt->execute([':doctor_key' => $doctorKey]);
    $cv = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$cv) {
        successResponse([
            'doctor_key' => $doctorKey,
            'doctor_name_en' => $doctorKey === 'arman' ? 'Dr. Arman Kabir' : ($doctorKey === 'samia' ? 'Dr. Samia Shikder' : ''),
            'pdf_path' => null,
            'is_published' => 1,
            'is_visible' => 1,
            'display_order' => 0,
            'qualifications' => [],
            'experience' => [],
            'publications' => [],
            'awards' => [],
            'memberships' => [],
        ], 'CV not created');
    }
    $result = $cv;
    $sections = [
        'qualifications' => 'doctor_cv_qualifications',
        'experience' => 'doctor_cv_experience',
        'publications' => 'doctor_cv_publications',
        'awards' => 'doctor_cv_awards',
        'memberships' => 'doctor_cv_memberships',
    ];
    foreach ($sections as $key => $table) {
        $sectionStmt = $db->prepare(
            'SELECT * FROM `' . $table . '` WHERE doctor_cv_id=:cv_id ORDER BY display_order ASC,id ASC'
        );
        $sectionStmt->execute([':cv_id' => $cv['id']]);
        $result[$key] = $sectionStmt->fetchAll(PDO::FETCH_ASSOC);
    }
    successResponse($result, 'Doctor CV retrieved');
} catch (Throwable $e) {
    error_log('Doctor CV admin get error: ' . $e->getMessage());
    errorResponse('Could not load doctor CV.', 500);
}
