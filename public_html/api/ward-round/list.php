<?php

require_once __DIR__ . '/bootstrap.php';

handleCors();
requireMethod('GET');

$user = requireAuth();
wardRoundRequireView($user);

$patientId = (int) getParam('patient_id', 0);
$admissionId = (int) getParam('admission_id', 0);
if ($patientId < 1) {
    errorResponse('Patient ID is required.', 400);
}
requirePatientScope($user, $patientId);

try {
    $db = Database::getInstance();
    $where = 'wr.patient_id=:patient_id';
    $params = [':patient_id' => $patientId];
    if ($admissionId > 0) {
        $admission = $db->prepare('SELECT patient_id FROM admissions WHERE id=:id');
        $admission->execute([':id' => $admissionId]);
        $admissionPatientId = (int) $admission->fetchColumn();
        if ($admissionPatientId !== $patientId) {
            errorResponse('The admission does not belong to this patient.', 422);
        }
        $where .= ' AND wr.admission_id=:admission_id';
        $params[':admission_id'] = $admissionId;
    }
    $stmt = $db->prepare(
        'SELECT wr.*, u.full_name AS doctor_name
         FROM ward_rounds wr
         LEFT JOIN users u ON u.id=wr.doctor_id
         WHERE ' . $where . '
         ORDER BY wr.round_at DESC, wr.id DESC'
    );
    $stmt->execute($params);
    successResponse(['rounds' => $stmt->fetchAll()], 'Ward Round history loaded');
} catch (Throwable $e) {
    error_log('ward-round/list.php: ' . $e->getMessage());
    errorResponse('Unable to load Ward Round history.', 500);
}
