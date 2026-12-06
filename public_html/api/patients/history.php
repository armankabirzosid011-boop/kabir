<?php
require_once __DIR__ . '/../database.php';
require_once __DIR__ . '/../helpers.php';
require_once __DIR__ . '/../auth/middleware.php';
handleCors();
$user = requireAuth();
$method = strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? 'GET'));

$categories = ['medical_history','chronic_condition','allergy','surgical_history','family_history','medication_history','social_history','obstetric_history','other_history'];
$verificationStatuses = ['unknown','not_assessed','patient_reported','pending_review','reviewed','verified','inactive'];
$activeStatuses = ['active','inactive','resolved','unknown','historical'];

try {
    $db = Database::getInstance();
    if ($method === 'GET') {
        $patientId = (int)getParam('patient_id', 0);
        if (!$patientId) errorResponse('Patient ID is required.', 422);
        requirePatientReadScope($user, $patientId, 'view_patients');
        $category = trim((string)getParam('category', ''));
        $where = 'patient_id=:patient_id';
        $params = [':patient_id' => $patientId];
        if ($category !== '') {
            if (!in_array($category, $categories, true)) errorResponse('Invalid history category.', 422);
            $where .= ' AND category=:category';
            $params[':category'] = $category;
        }
        $stmt = $db->prepare("SELECT h.*, u.full_name AS recorded_by_name, r.full_name AS reviewed_by_name
            FROM patient_medical_history h
            LEFT JOIN users u ON u.id=h.recorded_by_user_id
            LEFT JOIN users r ON r.id=h.reviewed_by_user_id
            WHERE $where ORDER BY h.recorded_date DESC, h.updated_at DESC");
        $stmt->execute($params);
        $items = $stmt->fetchAll();
        if ($category === '' || in_array($category, ['allergy','chronic_condition','surgical_history','other_history'], true)) {
            $patientStmt = $db->prepare('SELECT allergies, chronic_conditions, past_surgical_history FROM patients WHERE id=:id');
            $patientStmt->execute([':id'=>$patientId]);
            $patient = $patientStmt->fetch();
            if ($patient) {
                $allergies = json_decode((string)($patient['allergies'] ?? '[]'), true);
                if (!is_array($allergies)) $allergies = [];
                $conditions = json_decode((string)($patient['chronic_conditions'] ?? '[]'), true);
                if (!is_array($conditions)) $conditions = [];
                $existingKeys = [];
                foreach ($items as $item) {
                    if (!empty($item['source_key'])) $existingKeys[$item['source_key']] = true;
                }
                if ($category === '' || $category === 'allergy') {
                    foreach ($allergies as $allergy) {
                        $title = trim((string)$allergy);
                        if ($title === '') continue;
                        $sourceKey = 'profile:allergy:' . sha1(strtolower($title));
                        if (isset($existingKeys[$sourceKey])) continue;
                        $items[] = [
                            'id'=>0,'patient_id'=>$patientId,'category'=>'allergy','title'=>$title,
                            'description'=>null,'source'=>'patient','verification_status'=>'pending_review',
                            'status'=>'active','source_key'=>$sourceKey,'recorded_date'=>null,
                        ];
                    }
                }
                if ($category === '' || $category === 'chronic_condition') {
                    foreach ($conditions as $condition) {
                        $title = trim((string)$condition);
                        if ($title === '') continue;
                        $sourceKey = 'profile:condition:' . sha1(strtolower($title));
                        if (isset($existingKeys[$sourceKey])) continue;
                        $items[] = [
                            'id'=>0,'patient_id'=>$patientId,'category'=>'chronic_condition','title'=>$title,
                            'description'=>null,'source'=>'patient','verification_status'=>'pending_review',
                            'status'=>'active','source_key'=>$sourceKey,'recorded_date'=>null,
                        ];
                    }
                }
                $surgery = trim((string)($patient['past_surgical_history'] ?? ''));
                if ($surgery !== '' && ($category === '' || $category === 'surgical_history')) {
                    $sourceKey = 'profile:surgical-history';
                    if (!isset($existingKeys[$sourceKey])) {
                        $items[] = [
                            'id'=>0,'patient_id'=>$patientId,'category'=>'surgical_history','title'=>'Past surgical history',
                            'description'=>$surgery,'source'=>'patient','verification_status'=>'pending_review',
                            'status'=>'historical','source_key'=>$sourceKey,'recorded_date'=>null,
                        ];
                    }
                }
            }
        }
        foreach ($items as &$item) {
            $item['id'] = (int)$item['id'];
            $item['patient_id'] = (int)$item['patient_id'];
        }
        successResponse(['items' => $items], 'Medical history loaded');
    }

    requireMethod('POST');
    $input = getJsonInput();
    $action = strtolower(trim((string)($input['action'] ?? 'create')));

    if ($action === 'create' || $action === 'submit') {
        $category = trim((string)($input['category'] ?? ''));
        $title = trim((string)($input['title'] ?? ''));
        if (!in_array($category, $categories, true)) throw new InvalidArgumentException('Invalid history category.');
        if ($title === '') throw new InvalidArgumentException('History title is required.');
        $isPatient = ($user['session_type'] ?? '') === 'patient';
        if ($isPatient) {
            $patientId = (int)($user['patient_id'] ?? 0);
            $source = 'patient';
            $verification = 'patient_reported';
            $recordedBy = null;
        } else {
            requirePermission('manage_patient_records');
            $patientId = (int)($input['patient_id'] ?? 0);
            $source = trim((string)($input['source'] ?? 'clinician'));
            if (!in_array($source, ['clinician','caregiver','patient','imported'], true)) throw new InvalidArgumentException('Invalid history source.');
            $verification = trim((string)($input['verification_status'] ?? 'reviewed'));
            if (!in_array($verification, $verificationStatuses, true)) throw new InvalidArgumentException('Invalid verification status.');
            $recordedBy = (int)$user['id'];
        }
        if (!$patientId) throw new InvalidArgumentException('Patient identity is required.');
        requirePatientScope($user, $patientId);
        $description = trim((string)($input['description'] ?? '')) ?: null;
        $severity = trim((string)($input['severity'] ?? '')) ?: null;
        $reaction = trim((string)($input['reaction'] ?? '')) ?: null;
        $relationship = trim((string)($input['relationship'] ?? '')) ?: null;
        $status = trim((string)($input['status'] ?? 'active'));
        if (!in_array($status, $activeStatuses, true)) throw new InvalidArgumentException('Invalid history status.');
        $recordedDate = trim((string)($input['recorded_date'] ?? date('Y-m-d H:i:s')));
        $onsetDate = trim((string)($input['onset_date'] ?? '')) ?: null;
        $encounterId = (int)($input['encounter_id'] ?? 0) ?: null;
        $sourceKey = trim((string)($input['source_key'] ?? '')) ?: null;
        $db->beginTransaction();
        $stmt = $db->prepare("INSERT INTO patient_medical_history
            (patient_id, category, title, description, source, verification_status, status, severity, reaction,
             onset_date, recorded_date, encounter_id, relationship, recorded_by_user_id, source_key)
            VALUES (:patient_id,:category,:title,:description,:source,:verification,:status,:severity,:reaction,
             :onset_date,:recorded_date,:encounter_id,:relationship,:recorded_by,:source_key)");
        $stmt->execute([
            ':patient_id'=>$patientId, ':category'=>$category, ':title'=>sanitizeString($title),
            ':description'=>$description ? sanitizeString($description) : null, ':source'=>$source,
            ':verification'=>$verification, ':status'=>$status, ':severity'=>$severity ? sanitizeString($severity) : null,
            ':reaction'=>$reaction ? sanitizeString($reaction) : null, ':onset_date'=>$onsetDate,
            ':recorded_date'=>$recordedDate, ':encounter_id'=>$encounterId,
            ':relationship'=>$relationship ? sanitizeString($relationship) : null,
            ':recorded_by'=>$recordedBy, ':source_key'=>$sourceKey,
        ]);
        $id = (int)$db->lastInsertId();
        if ($category === 'allergy' || $category === 'chronic_condition' || $category === 'surgical_history') {
            $patientStmt = $db->prepare('SELECT allergies, chronic_conditions, past_surgical_history FROM patients WHERE id=:id');
            $patientStmt->execute([':id'=>$patientId]);
            $patient = $patientStmt->fetch();
            if ($category === 'allergy') {
                $values = json_decode((string)($patient['allergies'] ?? '[]'), true);
                if (!is_array($values)) $values = [];
                if (!in_array($title, $values, true)) $values[] = $title;
                $db->prepare("UPDATE patients SET allergies=:values, updated_at=NOW() WHERE id=:id")
                    ->execute([':values'=>json_encode(array_values($values), JSON_UNESCAPED_UNICODE), ':id'=>$patientId]);
            } elseif ($category === 'chronic_condition') {
                $values = json_decode((string)($patient['chronic_conditions'] ?? '[]'), true);
                if (!is_array($values)) $values = [];
                if (!in_array($title, $values, true)) $values[] = $title;
                $db->prepare("UPDATE patients SET chronic_conditions=:values, updated_at=NOW() WHERE id=:id")
                    ->execute([':values'=>json_encode(array_values($values), JSON_UNESCAPED_UNICODE), ':id'=>$patientId]);
            } else {
                $existing = trim((string)($patient['past_surgical_history'] ?? ''));
                $combined = $existing === '' ? $title : ($existing . "\n" . $title);
                $db->prepare("UPDATE patients SET past_surgical_history=:value, updated_at=NOW() WHERE id=:id")
                    ->execute([':value'=>$combined, ':id'=>$patientId]);
            }
        }
        logAudit((int)($user['id'] ?? 0), $patientId, 'medical_history_created', 'medical_history', $id);
        $db->commit();
        successResponse(['id'=>$id, 'verification_status'=>$verification], 'Medical history saved');
    }

    if (in_array($action, ['review','verify','inactive','update','delete'], true)) {
        requirePermission('manage_patient_records');
        $id = (int)($input['id'] ?? 0);
        if (!$id) throw new InvalidArgumentException('History ID is required.');
        $db->beginTransaction();
        $get = $db->prepare('SELECT * FROM patient_medical_history WHERE id=:id');
        $get->execute([':id'=>$id]);
        $existing = $get->fetch();
        if (!$existing) throw new InvalidArgumentException('History record not found.');
        requirePatientScope($user, (int)$existing['patient_id']);
        if ($action === 'delete' || $action === 'inactive') {
            $db->prepare("UPDATE patient_medical_history SET status='inactive', updated_at=NOW() WHERE id=:id")
                ->execute([':id'=>$id]);
            $actionName = 'medical_history_marked_inactive';
        } elseif ($action === 'verify' || $action === 'review') {
            $verification = $action === 'verify' ? 'verified' : 'reviewed';
            $db->prepare("UPDATE patient_medical_history SET verification_status=:verification, reviewed_by_user_id=:reviewer, reviewed_at=NOW(), updated_at=NOW() WHERE id=:id")
                ->execute([':verification'=>$verification, ':reviewer'=>(int)$user['id'], ':id'=>$id]);
            $actionName = 'medical_history_reviewed';
        } else {
            $updates = [];
            $params = [':id'=>$id];
            foreach (['title','description','severity','reaction','relationship','status','verification_status','onset_date','recorded_date'] as $key) {
                if (array_key_exists($key, $input)) {
                    $allowedStatus = $key === 'status' ? in_array((string)$input[$key], $activeStatuses, true) : true;
                    $allowedVerification = $key === 'verification_status' ? in_array((string)$input[$key], $verificationStatuses, true) : true;
                    if (!$allowedStatus || !$allowedVerification) throw new InvalidArgumentException('Invalid history value.');
                    $column = $key;
                    $updates[] = "$column = :$column";
                    $params[":$column"] = $input[$key] === '' ? null : sanitizeString((string)$input[$key]);
                }
            }
            if (!$updates) throw new InvalidArgumentException('No history fields supplied.');
            $updates[] = 'updated_at=NOW()';
            $db->prepare("UPDATE patient_medical_history SET " . implode(', ', $updates) . " WHERE id=:id")->execute($params);
            $actionName = 'medical_history_updated';
        }
        logAudit((int)$user['id'], (int)$existing['patient_id'], $actionName, 'medical_history', $id, $existing);
        $db->commit();
        successResponse(['id'=>$id], 'Medical history updated');
    }
    throw new InvalidArgumentException('Invalid history action.');
} catch (InvalidArgumentException $e) {
    if (isset($db) && $db->inTransaction()) $db->rollBack();
    errorResponse($e->getMessage(), 422);
} catch (Throwable $e) {
    if (isset($db) && $db->inTransaction()) $db->rollBack();
    error_log('Patient history error: '.$e->getMessage());
    errorResponse('Unable to process medical history.', 500);
}
