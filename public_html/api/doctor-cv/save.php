<?php
require_once __DIR__ . '/common.php';
require_once __DIR__ . '/../doctor_identity.php';

handleCors();
requireMethod('POST');
$user = doctorCvAdmin();
requireCsrfToken();
$input = getJsonInput();
$doctorKey = doctorCvKey($input['doctor_key'] ?? null);
$doctorProfileId = filter_var(
    $input['doctor_profile_id'] ?? $input['doctor_id'] ?? null,
    FILTER_VALIDATE_INT,
    ['options' => ['min_range' => 1]]
);
if (($input['doctor_profile_id'] ?? $input['doctor_id'] ?? null) !== null
    && $doctorProfileId === false) {
    errorResponse('Invalid doctor profile ID.', 422);
}
$doctorName = doctorCvSafeText($input['doctor_name_en'] ?? null, 255);
$doctorNameBn = doctorCvSafeText($input['doctor_name_bn'] ?? null, 255);
if ($doctorName === null) errorResponse('Doctor name is required.', 422);
$published = filter_var($input['is_published'] ?? true, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
$visible = filter_var($input['is_visible'] ?? true, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
$order = filter_var($input['display_order'] ?? 0, FILTER_VALIDATE_INT);
if ($published === null || $visible === null || $order === false || $order < 0) errorResponse('Invalid CV status.', 422);

$sectionRules = [
    'qualifications' => ['degree','institution','year'],
    'experience' => ['title','institution','period'],
    'publications' => ['text'],
    'awards' => ['text'],
    'memberships' => ['text'],
];
$normalized = [];
foreach ($sectionRules as $section => $fields) {
    if (!isset($input[$section]) || !is_array($input[$section])) errorResponse("{$section} must be an array.", 422);
    $normalized[$section] = [];
    foreach ($input[$section] as $index => $entry) {
        if (!is_array($entry)) errorResponse("Invalid {$section} entry.", 422);
        $row = [];
        foreach ($fields as $field) {
            $row[$field] = doctorCvSafeText($entry[$field] ?? null, $field === 'text' ? 1000 : 255);
        }
        if ($section === 'qualifications' && $row['degree'] === null) continue;
        if ($section === 'experience' && $row['title'] === null) continue;
        if (in_array($section, ['publications','awards','memberships'], true) && $row['text'] === null) continue;
        $row['display_order'] = $index;
        $row['is_visible'] = filter_var($entry['is_visible'] ?? true, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
        if ($row['is_visible'] === null) errorResponse('Invalid entry visibility.', 422);
        $normalized[$section][] = $row;
    }
}

try {
    $db = Database::getInstance();
    $resolvedDoctorProfileId = null;
    $doctorProfileIdColumn = doctorIdentityTableColumnExists($db, 'doctor_cvs', 'doctor_profile_id');
    if ($doctorProfileId !== null && $doctorProfileId !== false) {
        $profileStmt = $db->prepare(
            'SELECT id,doctor_key FROM doctor_profiles '
            . 'WHERE id=:id AND deleted_at IS NULL LIMIT 1'
        );
        $profileStmt->execute([':id' => (int) $doctorProfileId]);
        $profile = $profileStmt->fetch(PDO::FETCH_ASSOC);
        if (!$profile) errorResponse('Doctor profile not found.', 404);
        if (!empty($profile['doctor_key']) && $profile['doctor_key'] !== $doctorKey) {
            errorResponse('Doctor profile ID and doctor key do not match.', 409);
        }
        $resolvedDoctorProfileId = (int) $profile['id'];
    }
    $db->beginTransaction();
    $cvStmt = $db->prepare('SELECT id,pdf_path FROM doctor_cvs WHERE doctor_key=:doctor_key');
    $cvStmt->execute([':doctor_key' => $doctorKey]);
    $existing = $cvStmt->fetch(PDO::FETCH_ASSOC);
    if ($existing) {
        $cvId = (int) $existing['id'];
        $pdfPath = $existing['pdf_path'];
        $updateSql = $doctorProfileIdColumn
            ? 'UPDATE doctor_cvs SET doctor_profile_id=:doctor_profile_id,doctor_name_en=:name,doctor_name_bn=:name_bn,is_published=:published,is_visible=:visible,display_order=:display_order,updated_by=:user_id WHERE id=:id'
            : 'UPDATE doctor_cvs SET doctor_name_en=:name,doctor_name_bn=:name_bn,is_published=:published,is_visible=:visible,display_order=:display_order,updated_by=:user_id WHERE id=:id';
        $stmt = $db->prepare($updateSql);
        $params = [
            ':name'=>$doctorName, ':name_bn'=>$doctorNameBn, ':published'=>$published?1:0,
            ':visible'=>$visible?1:0, ':display_order'=>$order,
            ':user_id'=>(int)$user['id'], ':id'=>$cvId,
        ];
        if ($doctorProfileIdColumn) {
            $params[':doctor_profile_id'] = $resolvedDoctorProfileId;
        }
        $stmt->execute($params);
    } else {
        $pdfPath = is_string($input['pdf_path'] ?? null) ? trim((string)$input['pdf_path']) : null;
        if ($pdfPath !== null && !preg_match('#^/assets/uploads/cv/[A-Za-z0-9._-]+\.pdf$#i', $pdfPath)) {
            errorResponse('Invalid CV PDF path.', 422);
        }
        $insertSql = $doctorProfileIdColumn
            ? 'INSERT INTO doctor_cvs (doctor_key,doctor_profile_id,doctor_name_en,doctor_name_bn,pdf_path,is_published,is_visible,display_order,created_by,updated_by) VALUES (:doctor_key,:doctor_profile_id,:name,:name_bn,:pdf_path,:published,:visible,:display_order,:user_id,:user_id)'
            : 'INSERT INTO doctor_cvs (doctor_key,doctor_name_en,doctor_name_bn,pdf_path,is_published,is_visible,display_order,created_by,updated_by) VALUES (:doctor_key,:name,:name_bn,:pdf_path,:published,:visible,:display_order,:user_id,:user_id)';
        $stmt = $db->prepare($insertSql);
        $params = [
            ':doctor_key'=>$doctorKey, ':name'=>$doctorName, ':name_bn'=>$doctorNameBn,
            ':pdf_path'=>$pdfPath, ':published'=>$published?1:0, ':visible'=>$visible?1:0,
            ':display_order'=>$order, ':user_id'=>(int)$user['id'],
        ];
        if ($doctorProfileIdColumn) {
            $params[':doctor_profile_id'] = $resolvedDoctorProfileId;
        }
        $stmt->execute($params);
        $cvId=(int)$db->lastInsertId();
    }

    $tableMap = [
        'qualifications'=>'doctor_cv_qualifications',
        'experience'=>'doctor_cv_experience',
        'publications'=>'doctor_cv_publications',
        'awards'=>'doctor_cv_awards',
        'memberships'=>'doctor_cv_memberships',
    ];
    foreach ($tableMap as $section => $table) {
        $delete=$db->prepare('DELETE FROM `'.$table.'` WHERE doctor_cv_id=:cv_id');
        $delete->execute([':cv_id'=>$cvId]);
    }

    foreach ($normalized['qualifications'] as $row) {
        $stmt=$db->prepare('INSERT INTO doctor_cv_qualifications(doctor_cv_id,degree,institution,year,display_order,is_visible) VALUES(:cv_id,:degree,:institution,:year,:display_order,:is_visible)');
        $stmt->execute([':cv_id'=>$cvId,':degree'=>$row['degree'],':institution'=>$row['institution'],':year'=>$row['year'],':display_order'=>$row['display_order'],':is_visible'=>$row['is_visible']?1:0]);
    }
    foreach ($normalized['experience'] as $row) {
        $stmt=$db->prepare('INSERT INTO doctor_cv_experience(doctor_cv_id,title,institution,period,display_order,is_visible) VALUES(:cv_id,:title,:institution,:period,:display_order,:is_visible)');
        $stmt->execute([':cv_id'=>$cvId,':title'=>$row['title'],':institution'=>$row['institution'],':period'=>$row['period'],':display_order'=>$row['display_order'],':is_visible'=>$row['is_visible']?1:0]);
    }
    foreach (['publications','awards','memberships'] as $section) {
        $table=$tableMap[$section];
        foreach ($normalized[$section] as $row) {
            $stmt=$db->prepare('INSERT INTO `'.$table.'`(doctor_cv_id,text,display_order,is_visible) VALUES(:cv_id,:text,:display_order,:is_visible)');
            $stmt->execute([':cv_id'=>$cvId,':text'=>$row['text'],':display_order'=>$row['display_order'],':is_visible'=>$row['is_visible']?1:0]);
        }
    }
    logAudit((int)$user['id'],null,'save','doctor_cv',$cvId,null,['doctor_key'=>$doctorKey]);
    $db->commit();
    successResponse(['id'=>$cvId,'doctor_key'=>$doctorKey],'Doctor CV saved');
} catch (Throwable $e) {
    if (isset($db) && $db->inTransaction()) $db->rollBack();
    error_log('Doctor CV save error: ' . $e->getMessage());
    errorResponse('Could not save doctor CV.', 500);
}
