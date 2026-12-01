<?php
require_once __DIR__ . '/common.php';
require_once __DIR__ . '/../frontpage/storage.php';

handleCors();
requireMethod('POST');
$user = doctorCvAdmin();
requireCsrfToken();

$input = getJsonInput();
$defaults = $input['defaults'] ?? [];
if (!is_array($defaults)) errorResponse('Invalid CV migration defaults.', 422);

try {
    $db = Database::getInstance();
    $content = loadFrontPageContent($db);
    $overrides = $content['doctorContentOverrides'] ?? [];
    if (!is_array($overrides)) $overrides = [];

    $doctors = [
        'arman' => 'Dr. Arman Kabir',
        'samia' => 'Dr. Samia Shikder',
    ];
    $sections = [
        'qualifications' => [
            'table' => 'doctor_cv_qualifications',
            'fields' => ['degree', 'institution', 'year'],
            'key' => 'degree',
        ],
        'experience' => [
            'table' => 'doctor_cv_experience',
            'fields' => ['title', 'institution', 'period'],
            'key' => 'title',
        ],
        'publications' => ['table' => 'doctor_cv_publications', 'fields' => ['text'], 'key' => 'text'],
        'awards' => ['table' => 'doctor_cv_awards', 'fields' => ['text'], 'key' => 'text'],
        'memberships' => ['table' => 'doctor_cv_memberships', 'fields' => ['text'], 'key' => 'text'],
    ];
    $migrated = [];
    $db->beginTransaction();

    foreach ($doctors as $doctorKey => $defaultName) {
        $legacy = is_array($overrides[$doctorKey] ?? null) ? $overrides[$doctorKey] : [];
        $legacyCv = is_array($legacy['cv'] ?? null) ? $legacy['cv'] : [];
        $bundled = is_array($defaults[$doctorKey] ?? null) ? $defaults[$doctorKey] : [];
        $bundledCv = is_array($bundled['cv'] ?? null) ? $bundled['cv'] : [];

        $name = trim((string) ($legacy['name'] ?? ''));
        if ($name === '') $name = trim((string) ($bundled['name'] ?? ''));
        if ($name === '') $name = $defaultName;

        $pdf = $legacy['cvPdfUrl'] ?? null;
        if (!is_string($pdf) || trim($pdf) === '') $pdf = $bundled['cvPdfUrl'] ?? null;
        if (is_string($pdf)) {
            $pdf = trim($pdf);
            $isLocalPdf = preg_match('#^/assets/uploads/(?:[A-Za-z0-9._-]+/)*[A-Za-z0-9._-]+\.pdf$#i', $pdf)
                && !str_contains($pdf, '..');
            $isRemotePdf = filter_var($pdf, FILTER_VALIDATE_URL) && str_starts_with(strtolower($pdf), 'https://');
            if (!$isLocalPdf && !$isRemotePdf) $pdf = null;
        } else {
            $pdf = null;
        }

        $find = $db->prepare('SELECT id,doctor_name_en,pdf_path FROM doctor_cvs WHERE doctor_key=:doctor_key');
        $find->execute([':doctor_key' => $doctorKey]);
        $existing = $find->fetch(PDO::FETCH_ASSOC);
        if ($existing) {
            $cvId = (int) $existing['id'];
            $update = $db->prepare(
                'UPDATE doctor_cvs SET '
                . 'doctor_name_en=CASE WHEN doctor_name_en IS NULL OR doctor_name_en=\'\' THEN :name ELSE doctor_name_en END,'
                . 'pdf_path=CASE WHEN pdf_path IS NULL OR pdf_path=\'\' THEN :pdf ELSE pdf_path END '
                . 'WHERE id=:id'
            );
            $update->execute([':name' => $name, ':pdf' => $pdf, ':id' => $cvId]);
        } else {
            $insert = $db->prepare(
                'INSERT INTO doctor_cvs '
                . '(doctor_key,doctor_name_en,pdf_path,is_published,is_visible,display_order,created_by,updated_by) '
                . 'VALUES(:doctor_key,:name,:pdf,1,1,:display_order,:user_id,:user_id)'
            );
            $insert->execute([
                ':doctor_key' => $doctorKey,
                ':name' => $name,
                ':pdf' => $pdf,
                ':display_order' => $doctorKey === 'arman' ? 0 : 1,
                ':user_id' => (int) $user['id'],
            ]);
            $cvId = (int) $db->lastInsertId();
        }

        foreach ($sections as $section => $spec) {
            $count = $db->prepare('SELECT COUNT(*) FROM `' . $spec['table'] . '` WHERE doctor_cv_id=:cv_id');
            $count->execute([':cv_id' => $cvId]);
            if ((int) $count->fetchColumn() > 0) continue;

            $entries = $legacyCv[$section] ?? null;
            if (!is_array($entries) || count($entries) === 0) $entries = $bundledCv[$section] ?? [];
            if (!is_array($entries)) continue;

            foreach (array_values($entries) as $index => $entry) {
                if (is_string($entry)) $entry = ['text' => $entry];
                if (!is_array($entry)) continue;

                $values = [];
                foreach ($spec['fields'] as $field) {
                    $value = $entry[$field] ?? null;
                    $maxLength = $field === 'text' ? 1000 : ($field === 'year' ? 30 : 255);
                    $values[$field] = is_string($value) ? doctorCvSafeText($value, $maxLength) : null;
                }
                $keyField = $spec['key'];
                if ($values[$keyField] === null) continue;

                if ($section === 'qualifications') {
                    $insert = $db->prepare(
                        'INSERT INTO doctor_cv_qualifications '
                        . '(doctor_cv_id,degree,institution,year,display_order,is_visible) '
                        . 'VALUES(:cv_id,:degree,:institution,:year,:display_order,1)'
                    );
                    $insert->execute([
                        ':cv_id' => $cvId,
                        ':degree' => $values['degree'],
                        ':institution' => $values['institution'],
                        ':year' => $values['year'],
                        ':display_order' => $index,
                    ]);
                } elseif ($section === 'experience') {
                    $insert = $db->prepare(
                        'INSERT INTO doctor_cv_experience '
                        . '(doctor_cv_id,title,institution,period,display_order,is_visible) '
                        . 'VALUES(:cv_id,:title,:institution,:period,:display_order,1)'
                    );
                    $insert->execute([
                        ':cv_id' => $cvId,
                        ':title' => $values['title'],
                        ':institution' => $values['institution'],
                        ':period' => $values['period'],
                        ':display_order' => $index,
                    ]);
                } else {
                    $insert = $db->prepare(
                        'INSERT INTO `' . $spec['table'] . '` '
                        . '(doctor_cv_id,text,display_order,is_visible) VALUES(:cv_id,:text,:display_order,1)'
                    );
                    $insert->execute([
                        ':cv_id' => $cvId,
                        ':text' => $values['text'],
                        ':display_order' => $index,
                    ]);
                }
            }
        }
        $migrated[$doctorKey] = $cvId;
    }

    logAudit((int) $user['id'], null, 'migrate', 'doctor_cv', null, null, ['doctor_cvs' => $migrated]);
    $db->commit();
    successResponse(['migrated' => $migrated], 'Doctor CV migration completed');
} catch (Throwable $e) {
    if (isset($db) && $db->inTransaction()) $db->rollBack();
    error_log('Doctor CV migration error: ' . $e->getMessage());
    errorResponse('Could not migrate doctor CV data.', 500);
}
