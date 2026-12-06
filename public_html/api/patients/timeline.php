<?php
require_once __DIR__ . '/../database.php';
require_once __DIR__ . '/../helpers.php';
require_once __DIR__ . '/../auth/middleware.php';
handleCors();
requireMethod('GET');

$user = requireAuth();
$patientId = (int)getParam('patient_id', getParam('patientId', 0));
if ($patientId < 1) errorResponse('Patient ID is required.', 422);
requirePatientScope($user, $patientId);

$dateFrom = trim((string)getParam('date_from', getParam('from', '')));
$dateTo = trim((string)getParam('date_to', getParam('to', '')));
$typeFilter = trim((string)getParam('types', getParam('type', '')));
$selectedTypes = $typeFilter === '' ? [] : array_values(array_filter(array_map('trim', explode(',', $typeFilter))));
$allowedTypes = ['registration','appointment','visit','clinical_note','vitals','investigation','prescription','admission','ward_round','procedure','referral','submission','payment'];
$pagination = getPaginationParams();

function tableExistsForTimeline(PDO $db, string $table): bool {
    $stmt = $db->prepare("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=:table");
    $stmt->execute([':table'=>$table]);
    return (int)$stmt->fetchColumn() > 0;
}
function timelineDate(string $value): ?string {
    $value = trim($value);
    if ($value === '') return null;
    $timestamp = strtotime($value);
    return $timestamp ? date('Y-m-d H:i:s', $timestamp) : null;
}

try {
    $db = Database::getInstance();
    $events = [];
    $add = function(string $type, string $id, ?string $date, string $title, string $description, string $status, string $route, array $metadata = []) use (&$events) {
        $normalizedDate = timelineDate((string)$date);
        if ($normalizedDate === null) return;
        $events[] = [
            'id'=>$type.'-'.$id,
            'type'=>$type,
            'title'=>$title,
            'description'=>$description,
            'date'=>$normalizedDate,
            'status'=>$status,
            'route'=>$route,
            'metadata'=>$metadata,
        ];
    };

    $patientStmt = $db->prepare('SELECT id, full_name, register_number, created_at FROM patients WHERE id=:id');
    $patientStmt->execute([':id'=>$patientId]);
    $patient = $patientStmt->fetch();
    if (!$patient) errorResponse('Patient not found.', 404);
    $add('registration','patient-'.$patientId,$patient['created_at'] ? (string)$patient['created_at'] : null,'Patient registered',
        'Central patient registration for ' . (string)$patient['full_name'],'registered','/PatientProfile?id='.$patientId);

    if (tableExistsForTimeline($db,'appointments') && hasPermission($user,'view_appointments')) {
        $stmt = $db->prepare('SELECT * FROM appointments WHERE patient_id=:patient_id ORDER BY appointment_date DESC');
        $stmt->execute([':patient_id'=>$patientId]);
        foreach ($stmt->fetchAll() as $row) {
            $date = trim((string)($row['appointment_date'] ?? '') . ' ' . (string)($row['appointment_time'] ?? ''));
            $add('appointment',(string)$row['id'],$date ?: ($row['created_at'] ?? null),
                'Appointment '.$date, 'Appointment with '.($row['doctor_name'] ?? 'clinical staff'),
                (string)($row['status'] ?? 'scheduled'),'/Appointments');
        }
    }

    if (tableExistsForTimeline($db,'visits')) {
        $canViewVisits = hasPermission($user,'view_assigned_patients') || hasPermission($user,'view_all_patients') || hasPermission($user,'view_patients');
        if ($canViewVisits) {
            $stmt = $db->prepare('SELECT v.*, u.full_name AS doctor_name FROM visits v LEFT JOIN users u ON u.id=v.created_by WHERE v.patient_id=:patient_id ORDER BY v.visit_date DESC');
            $stmt->execute([':patient_id'=>$patientId]);
            foreach ($stmt->fetchAll() as $row) {
                $title = 'Visit';
                $description = trim((string)($row['chief_complaint'] ?? $row['diagnosis'] ?? 'Clinical visit'));
                $add('visit',(string)$row['id'],$row['visit_date'] ?? $row['created_at'], $title,$description,
                    (string)($row['status'] ?? 'recorded'),'/Visit?id='.$patientId);
            }
        }
    }

    if (tableExistsForTimeline($db,'clinical_notes') && (hasPermission($user,'view_assigned_patients') || hasPermission($user,'view_all_patients') || hasPermission($user,'view_patients'))) {
        $stmt = $db->prepare('SELECT * FROM clinical_notes WHERE patient_id=:patient_id ORDER BY created_at DESC');
        $stmt->execute([':patient_id'=>$patientId]);
        foreach ($stmt->fetchAll() as $row) {
            $isDraft = strtolower((string)($row['status'] ?? '')) === 'draft';
            if (($user['session_type'] ?? '') === 'patient' && $isDraft) continue;
            $add('clinical_note',(string)$row['id'],$row['created_at'],'Clinical note',
                trim((string)($row['title'] ?? $row['note_type'] ?? 'Clinical note')),
                (string)($row['status'] ?? 'recorded'),'/Visit?id='.$patientId);
        }
    }

    if (tableExistsForTimeline($db,'vital_signs') && hasPermission($user,'view_vitals')) {
        $stmt = $db->prepare('SELECT * FROM vital_signs WHERE patient_id=:patient_id ORDER BY recorded_at DESC');
        $stmt->execute([':patient_id'=>$patientId]);
        foreach ($stmt->fetchAll() as $row) {
            $parts = [];
            if (isset($row['blood_pressure']) && $row['blood_pressure'] !== '') $parts[]='BP '.$row['blood_pressure'].' mmHg';
            if (isset($row['pulse']) && $row['pulse'] !== '') $parts[]='Pulse '.$row['pulse'].' bpm';
            if (isset($row['temperature']) && $row['temperature'] !== '') $parts[]='Temperature '.$row['temperature'];
            if (isset($row['oxygen_saturation']) && $row['oxygen_saturation'] !== '') $parts[]='SpO2 '.$row['oxygen_saturation'].'%';
            $add('vitals',(string)$row['id'],$row['recorded_at'],'Vitals recorded',$parts ? implode(' • ', $parts) : 'Vitals recorded',
                (string)($row['status'] ?? 'recorded'),'/PatientProfile?id='.$patientId);
        }
    }

    if (tableExistsForTimeline($db,'investigations')) {
        $canViewResults = hasPermission($user,'view_results') || hasPermission($user,'view_investigation_results');
        if ($canViewResults) {
            $stmt = $db->prepare('SELECT i.*, ir.id AS result_id, ir.result_value, ir.unit, ir.verification_status, ir.released_at, ir.recorded_at
                FROM investigations i LEFT JOIN investigation_results ir ON ir.investigation_id=i.id
                WHERE i.patient_id=:patient_id ORDER BY i.ordered_at DESC');
            $stmt->execute([':patient_id'=>$patientId]);
            foreach ($stmt->fetchAll() as $row) {
                $isPatient = ($user['session_type'] ?? '') === 'patient';
                if ($isPatient && empty($row['released_at'])) continue;
                $date = $row['released_at'] ?? $row['recorded_at'] ?? $row['ordered_at'] ?? $row['created_at'];
                $status = $row['released_at'] ? 'released' : ($row['verification_status'] ?? 'ordered');
                $add('investigation',(string)($row['result_id'] ?? $row['id']),$date,'Investigation: '.(string)($row['test_name'] ?? 'Investigation'),
                    $row['result_value'] !== null ? (string)$row['result_value'].' '.(string)($row['unit'] ?? '') : 'Investigation event',
                    (string)$status,'/PatientProfile?id='.$patientId);
            }
        }
    }

    if (tableExistsForTimeline($db,'procedure_orders')) {
        $canViewProcedures = hasPermission($user,'view_procedure_orders')
            || hasPermission($user,'view_assigned_patients')
            || hasPermission($user,'view_all_patients');
        if ($canViewProcedures) {
            $stmt = $db->prepare('
                SELECT po.*
                FROM procedure_orders po
                WHERE po.patient_id=:patient_id
                ORDER BY COALESCE(po.performed_at, po.planned_at, po.created_at) DESC
            ');
            $stmt->execute([':patient_id'=>$patientId]);
            foreach ($stmt->fetchAll() as $row) {
                $isPatient = ($user['session_type'] ?? '') === 'patient';
                if ($isPatient && strtolower((string) ($row['clinical_status'] ?? '')) !== 'completed') continue;
                $date = $row['performed_at'] ?? $row['planned_at'] ?? $row['created_at'];
                $add('procedure',(string)$row['id'],$date,'Procedure: '.(string)$row['procedure_name_snapshot'],
                    $isPatient
                        ? (trim((string) ($row['follow_up_instructions'] ?? '')) ?: 'Procedure scheduled/recorded')
                        : 'Procedure order '.(string)$row['procedure_name_snapshot'],
                    (string)($row['clinical_status'] ?? 'requested'),'/PatientProfile?id='.$patientId);
            }
        }
    }

    if (tableExistsForTimeline($db,'prescriptions') && hasPermission($user,'view_prescriptions')) {
        $stmt = $db->prepare('SELECT * FROM prescriptions WHERE patient_id=:patient_id ORDER BY prescription_date DESC');
        $stmt->execute([':patient_id'=>$patientId]);
        foreach ($stmt->fetchAll() as $row) {
            $status = strtolower((string)($row['status'] ?? 'issued'));
            if (($user['session_type'] ?? '') === 'patient'
                && !in_array($status,['issued','cancelled','superseded'],true)) continue;
            $add('prescription',(string)$row['id'],$row['prescription_date'] ?? $row['created_at'],'Prescription',
                trim((string)($row['diagnosis'] ?? 'Prescription recorded')),$status,'/PatientProfile?id='.$patientId);
        }
    }

    if (tableExistsForTimeline($db,'admissions') && hasPermission($user,'view_admissions')) {
        $stmt = $db->prepare('SELECT * FROM admissions WHERE patient_id=:patient_id ORDER BY admission_date DESC');
        $stmt->execute([':patient_id'=>$patientId]);
        foreach ($stmt->fetchAll() as $row) {
            $add('admission',(string)$row['id'],$row['admission_date'],'Admission',
                trim((string)($row['department'] ?? $row['ward'] ?? 'Admission recorded')),(string)($row['status'] ?? 'admitted'),'/RegistrarDashboard');
            if (!empty($row['discharge_date'])) {
                $add('admission','discharge-'.$row['id'],$row['discharge_date'],'Discharge',
                    'Discharged from admission '.(string)$row['id'],'discharged','/RegistrarDashboard');
            }
        }
    }

    if (tableExistsForTimeline($db,'ward_rounds') && hasPermission($user,'view_assigned_patients')) {
        $stmt = $db->prepare('SELECT * FROM ward_rounds WHERE patient_id=:patient_id ORDER BY round_at DESC');
        $stmt->execute([':patient_id'=>$patientId]);
        foreach ($stmt->fetchAll() as $row) {
            $add('ward_round',(string)$row['id'],$row['round_at'],'Ward round',
                trim((string)($row['summary'] ?? 'Ward round recorded')),(string)($row['status'] ?? 'recorded'),'/WardRound');
        }
    }

    if (tableExistsForTimeline($db,'patient_referrals') && hasPermission($user,'view_patients')) {
        $stmt = $db->prepare('SELECT * FROM patient_referrals WHERE patient_id=:patient_id ORDER BY referral_date DESC');
        $stmt->execute([':patient_id'=>$patientId]);
        foreach ($stmt->fetchAll() as $row) {
            $isPatient = ($user['session_type'] ?? '') === 'patient';
            if ($isPatient && ((int) ($row['patient_visible'] ?? 0) !== 1 || (string) $row['status'] === 'draft')) continue;
            $add('referral',(string)$row['id'],$row['referral_date'],'Referral',
                $isPatient ? 'Referral released for patient review' : trim((string)$row['referral_reason']),
                (string)$row['status'],'/PatientProfile?id='.$patientId);
        }
    }

    if (tableExistsForTimeline($db,'patient_health_submissions')) {
        $canView = ($user['session_type'] ?? '') === 'patient' || hasPermission($user,'manage_patient_records');
        if ($canView) {
            $stmt = $db->prepare('SELECT * FROM patient_health_submissions WHERE patient_id=:patient_id ORDER BY created_at DESC');
            $stmt->execute([':patient_id'=>$patientId]);
            foreach ($stmt->fetchAll() as $row) {
                $add('submission',(string)$row['id'],$row['created_at'],'Patient-submitted health update',
                    'Submission type: '.(string)$row['submission_type'],(string)$row['status'],'/PatientProfile?id='.$patientId);
            }
        }
    }

    if ($selectedTypes) {
        $events = array_values(array_filter($events, fn($event) => in_array($event['type'],$selectedTypes,true)));
    }
    if ($dateFrom !== '') {
        $events = array_values(array_filter($events, fn($event) => strtotime($event['date']) >= strtotime(strlen($dateFrom) === 10 ? $dateFrom.' 00:00:00' : str_replace('T',' ', $dateFrom))));
    }
    if ($dateTo !== '') {
        $events = array_values(array_filter($events, fn($event) => strtotime($event['date']) < strtotime(strlen($dateTo) === 10 ? date('Y-m-d 00:00:00', strtotime($dateTo.' +1 day')) : str_replace('T',' ', $dateTo))));
    }

    usort($events, function($a,$b) {
        $dateCompare = strcmp($b['date'],$a['date']);
        return $dateCompare !== 0 ? $dateCompare : strcmp($b['id'],$a['id']);
    });
    $total = count($events);
    $offset = ($pagination['page'] - 1) * $pagination['limit'];
    $pageEvents = array_slice($events,$offset,$pagination['limit']);
    paginatedResponse($pageEvents,$total,$pagination['page'],$pagination['limit']);
} catch (Throwable $e) {
    error_log('Patient timeline error: '.$e->getMessage());
    errorResponse('Unable to load patient timeline.',500);
}
