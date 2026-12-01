<?php
require_once __DIR__ . '/common.php';

handleCors();
requireMethod('GET');
$doctorKey = doctorCvKey(getParam('doctor_id', getParam('doctor_key', '')));
if ($doctorKey === null) errorResponse('A doctor ID is required.', 422);

try {
    $db = Database::getInstance();
    $stmt = $db->prepare(
        'SELECT * FROM doctor_cvs WHERE doctor_key=:doctor_key '
        . 'AND is_published=1 AND is_visible=1'
    );
    $stmt->execute([':doctor_key' => $doctorKey]);
    $cv = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$cv) successResponse([
        'doctor_key' => $doctorKey,
        'doctor_name_en' => '',
        'pdf_path' => null,
        'qualifications' => [],
        'experience' => [],
        'publications' => [],
        'awards' => [],
        'memberships' => [],
    ], 'CV not found');

    $result = [
        'id' => (int) $cv['id'],
        'doctor_key' => $cv['doctor_key'],
        'doctor_name_en' => $cv['doctor_name_en'],
        'doctor_name_bn' => $cv['doctor_name_bn'],
        'pdf_path' => $cv['pdf_path'],
        'is_published' => (int) $cv['is_published'],
        'is_visible' => (int) $cv['is_visible'],
        'display_order' => (int) $cv['display_order'],
    ];
    $sections = [
        'qualifications' => 'doctor_cv_qualifications',
        'experience' => 'doctor_cv_experience',
        'publications' => 'doctor_cv_publications',
        'awards' => 'doctor_cv_awards',
        'memberships' => 'doctor_cv_memberships',
    ];
    foreach ($sections as $key => $table) {
        $sectionStmt = $db->prepare(
            'SELECT * FROM `' . $table . '` '
            . 'WHERE doctor_cv_id=:cv_id AND is_visible=1 '
            . 'ORDER BY display_order ASC,id ASC'
        );
        $sectionStmt->execute([':cv_id' => $cv['id']]);
        $result[$key] = $sectionStmt->fetchAll(PDO::FETCH_ASSOC);
    }
    successResponse($result, 'Doctor CV retrieved');
} catch (Throwable $e) {
    error_log('Doctor CV get error: ' . $e->getMessage());
    errorResponse('Could not load doctor CV.', 500);
}
