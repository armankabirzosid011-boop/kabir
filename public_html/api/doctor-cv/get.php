<?php
require_once __DIR__ . '/common.php';
require_once __DIR__ . '/../doctor_identity.php';

handleCors();
requireMethod('GET');
$doctorProfileId = (int) getParam('doctor_profile_id', 0);
$doctorIdParam = getParam('doctor_id', '');
$doctorKeyParam = getParam('doctor_key', '');
$doctorKey = null;

if ($doctorProfileId < 1 && ctype_digit((string) $doctorIdParam)) {
    $doctorProfileId = (int) $doctorIdParam;
}

try {
    $db = Database::getInstance();
    $doctorProfileIdColumn = doctorIdentityTableColumnExists($db, 'doctor_cvs', 'doctor_profile_id');
    if ($doctorProfileId > 0) {
        $profileStmt = $db->prepare(
            'SELECT id, doctor_key FROM doctor_profiles '
            . 'WHERE id=:doctor_profile_id AND deleted_at IS NULL LIMIT 1'
        );
        $profileStmt->execute([':doctor_profile_id' => $doctorProfileId]);
        $profile = $profileStmt->fetch(PDO::FETCH_ASSOC);
        if (!$profile) errorResponse('Doctor profile not found.', 404);
        $doctorKey = doctorCvKey((string) ($profile['doctor_key'] ?? ''));
    } elseif (is_string($doctorIdParam) && $doctorIdParam !== '' && !ctype_digit($doctorIdParam)) {
        $doctorKey = doctorCvKey($doctorIdParam);
    } elseif ($doctorKeyParam !== '') {
        $doctorKey = doctorCvKey($doctorKeyParam);
    }
    if ($doctorKey === null) errorResponse('A doctor identity is required.', 422);

    if ($doctorProfileIdColumn) {
        $stmt = $db->prepare(
            'SELECT * FROM doctor_cvs '
            . 'WHERE (doctor_profile_id=:doctor_profile_id '
            . ' OR (doctor_profile_id IS NULL AND doctor_key=:doctor_key)) '
            . 'AND is_published=1 AND is_visible=1 '
            . 'ORDER BY CASE WHEN doctor_profile_id=:doctor_profile_id_order THEN 0 ELSE 1 END, id ASC '
            . 'LIMIT 1'
        );
        $stmt->execute([
            ':doctor_profile_id' => $doctorProfileId > 0 ? $doctorProfileId : 0,
            ':doctor_profile_id_order' => $doctorProfileId > 0 ? $doctorProfileId : 0,
            ':doctor_key' => $doctorKey,
        ]);
    } else {
        $stmt = $db->prepare(
            'SELECT * FROM doctor_cvs '
            . 'WHERE doctor_key=:doctor_key AND is_published=1 AND is_visible=1 LIMIT 1'
        );
        $stmt->execute([':doctor_key' => $doctorKey]);
    }
    $cv = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$cv) successResponse([
        'doctor_id' => $doctorProfileId > 0 ? $doctorProfileId : null,
        'doctor_profile_id' => $doctorProfileId > 0 ? $doctorProfileId : null,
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
        'doctor_id' => $doctorProfileId > 0 ? $doctorProfileId : null,
        'doctor_profile_id' => $doctorProfileId > 0 ? $doctorProfileId : null,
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
