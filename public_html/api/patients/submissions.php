<?php
require_once __DIR__ . '/../database.php';
require_once __DIR__ . '/../helpers.php';
require_once __DIR__ . '/../auth/middleware.php';
handleCors();
$user = requireAuth();
$method = strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? 'GET'));

function submissionPatientId(array $user): int {
    if (($user['session_type'] ?? '') === 'patient') {
        return (int)($user['patient_id'] ?? 0);
    }
    return 0;
}

function tableExistsSubmission(PDO $db, string $table): bool {
    $stmt = $db->prepare("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=:table");
    $stmt->execute([':table'=>$table]);
    return (int)$stmt->fetchColumn() > 0;
}

try {
    $db = Database::getInstance();
    if ($method === 'GET') {
        $submissionId = (int)getParam('submission_id', getParam('id', 0));
        $patientId = submissionPatientId($user);
        if ($submissionId > 0) {
            $stmt = $db->prepare('SELECT * FROM patient_health_submissions WHERE id=:id');
            $stmt->execute([':id'=>$submissionId]);
            $submission = $stmt->fetch();
            if (!$submission) errorResponse('Submission not found.', 404);
            if (($user['session_type'] ?? '') === 'patient') {
                if ((int)$submission['patient_id'] !== $patientId) errorResponse('Access denied.', 403);
            } else {
                requirePatientReadScope($user, (int)$submission['patient_id'], 'manage_patient_records');
            }
            $submission['submission_data'] = json_decode((string)($submission['submission_data'] ?? '{}'), true) ?: [];
            successResponse($submission, 'Submission loaded');
        }

        if (($user['session_type'] ?? '') === 'patient') {
            if ($patientId < 1) errorResponse('Patient identity is required.', 403);
        } else {
            if (!hasPermission($user, 'manage_patient_records')) {
                errorResponse('Access denied. You cannot review patient submissions.', 403);
            }
            $queue = filter_var(getParam('queue', false), FILTER_VALIDATE_BOOLEAN);
            $requestedPatient = (int)getParam('patient_id', 0);
            if (!$queue && $requestedPatient < 1) errorResponse('Patient ID is required.', 422);
            if ($requestedPatient > 0) requirePatientReadScope($user, $requestedPatient, 'manage_patient_records');
        }

        $pagination = getPaginationParams();
        $where = [];
        $params = [];
        if (($user['session_type'] ?? '') === 'patient') {
            $where[] = 'patient_id=:patient_id';
            $params[':patient_id'] = $patientId;
        } elseif (isset($requestedPatient) && $requestedPatient > 0) {
            $where[] = 'patient_id=:patient_id';
            $params[':patient_id'] = $requestedPatient;
        }
        $status = trim((string)getParam('status', ''));
        if ($status !== '') {
            $where[] = 'status=:status';
            $params[':status'] = $status;
        }
        $type = trim((string)getParam('submission_type', getParam('type', '')));
        if ($type !== '') {
            $where[] = 'submission_type=:type';
            $params[':type'] = $type;
        }
        $whereClause = $where ? 'WHERE ' . implode(' AND ', $where) : '';
        $count = $db->prepare("SELECT COUNT(*) FROM patient_health_submissions $whereClause");
        $count->execute($params);
        $total = (int)$count->fetchColumn();
        $sql = "SELECT * FROM patient_health_submissions $whereClause ORDER BY created_at DESC LIMIT :limit OFFSET :offset";
        $stmt = $db->prepare($sql);
        foreach ($params as $key=>$value) $stmt->bindValue($key,$value);
        $stmt->bindValue(':limit',$pagination['limit'],PDO::PARAM_INT);
        $stmt->bindValue(':offset',$pagination['offset'],PDO::PARAM_INT);
        $stmt->execute();
        $items = $stmt->fetchAll();
        foreach ($items as &$item) {
            $item['submission_data'] = json_decode((string)($item['submission_data'] ?? '{}'), true) ?: [];
        }
        paginatedResponse($items,$total,$pagination['page'],$pagination['limit']);
    }

    requireMethod('POST');
    $input = getJsonInput();
    $action = strtolower(trim((string)($input['action'] ?? 'submit')));

    if ($action === 'submit') {
        $patientId = submissionPatientId($user);
        if (($user['session_type'] ?? '') !== 'patient') {
            requirePermission('manage_patient_records');
            $patientId = (int)($input['patient_id'] ?? 0);
        }
        if ($patientId < 1) throw new InvalidArgumentException('Patient identity is required.');
        requirePatientScope($user, $patientId);
        $type = trim((string)($input['submission_type'] ?? $input['type'] ?? 'health_update'));
        $allowedTypes = ['health_update','complaint','vitals','investigation','medical_history','document'];
        if (!in_array($type,$allowedTypes,true)) throw new InvalidArgumentException('Invalid submission type.');
        $data = $input['submission_data'] ?? $input['data'] ?? null;
        if (!is_array($data) || empty($data)) throw new InvalidArgumentException('Submission data is required.');
        $correctionOf = (int)($input['correction_of_id'] ?? 0) ?: null;
        if ($correctionOf) {
            $check = $db->prepare('SELECT patient_id FROM patient_health_submissions WHERE id=:id');
            $check->execute([':id'=>$correctionOf]);
            $originalPatient = $check->fetchColumn();
            if ((int)$originalPatient !== $patientId) throw new InvalidArgumentException('Correction must belong to the same patient.');
        }
        $db->beginTransaction();
        $stmt = $db->prepare("
            INSERT INTO patient_health_submissions
                (patient_id, submitted_by_user_id, submission_type, submission_data, status,
                 title, submitted_at, correction_of_id)
            VALUES (:patient_id,:submitted_by,:type,:data,'pending',:title,NOW(),:correction_of)
        ");
        $stmt->execute([
            ':patient_id'=>$patientId,
            ':submitted_by'=>(int)($user['id'] ?? 0) ?: null,
            ':type'=>$type,
            ':data'=>json_encode($data,JSON_UNESCAPED_UNICODE),
            ':title'=>trim((string)($input['title'] ?? '')) ?: null,
            ':correction_of'=>$correctionOf,
        ]);
        $id = (int)$db->lastInsertId();
        logAudit((int)($user['id'] ?? 0),$patientId,'patient_health_submission_created','patient_submission',$id);
        $db->commit();
        successResponse(['id'=>$id,'status'=>'pending'],'Submission submitted');
    }

    if ($action === 'update') {
        $id = (int)($input['submission_id'] ?? $input['id'] ?? 0);
        if (!$id) throw new InvalidArgumentException('Submission ID is required.');
        $db->beginTransaction();
        $get = $db->prepare('SELECT * FROM patient_health_submissions WHERE id=:id');
        $get->execute([':id'=>$id]);
        $submission = $get->fetch();
        if (!$submission) throw new InvalidArgumentException('Submission not found.');
        if (($user['session_type'] ?? '') === 'patient') {
            if ((int)$submission['patient_id'] !== submissionPatientId($user)) errorResponse('Access denied.',403);
        } else {
            requirePatientScope($user,(int)$submission['patient_id']);
        }
        if (!in_array((string)$submission['status'],['pending','under_review','clarification_required'],true)) {
            throw new InvalidArgumentException('This submission can no longer be edited.');
        }
        $data = $input['submission_data'] ?? $input['data'] ?? null;
        if (!is_array($data) || empty($data)) throw new InvalidArgumentException('Submission data is required.');
        $db->prepare("UPDATE patient_health_submissions SET submission_data=:data, title=:title, updated_at=NOW() WHERE id=:id")
            ->execute([':data'=>json_encode($data,JSON_UNESCAPED_UNICODE),':title'=>trim((string)($input['title'] ?? $submission['title'] ?? '')) ?: null,':id'=>$id]);
        logAudit((int)($user['id'] ?? 0),(int)$submission['patient_id'],'patient_health_submission_updated','patient_submission',$id);
        $db->commit();
        successResponse(['id'=>$id,'status'=>(string)$submission['status']],'Submission updated');
    }

    if ($action === 'withdraw') {
        $id = (int)($input['submission_id'] ?? $input['id'] ?? 0);
        if (!$id) throw new InvalidArgumentException('Submission ID is required.');
        $db->beginTransaction();
        $get = $db->prepare('SELECT * FROM patient_health_submissions WHERE id=:id');
        $get->execute([':id'=>$id]);
        $submission = $get->fetch();
        if (!$submission) throw new InvalidArgumentException('Submission not found.');
        if (($user['session_type'] ?? '') === 'patient') {
            if ((int)$submission['patient_id'] !== submissionPatientId($user)) errorResponse('Access denied.',403);
        } else {
            requirePermission('manage_patient_records');
            requirePatientScope($user,(int)$submission['patient_id']);
        }
        if (in_array((string)$submission['status'],['approved','recorded','rejected','withdrawn'],true)) {
            throw new InvalidArgumentException('This submission cannot be withdrawn.');
        }
        $db->prepare("UPDATE patient_health_submissions SET status='withdrawn', withdrawn_at=NOW(), updated_at=NOW() WHERE id=:id")
            ->execute([':id'=>$id]);
        logAudit((int)($user['id'] ?? 0),(int)$submission['patient_id'],'patient_health_submission_withdrawn','patient_submission',$id);
        $db->commit();
        successResponse(['id'=>$id,'status'=>'withdrawn'],'Submission withdrawn');
    }

    if (in_array($action,['review','approve','reject','under_review','clarification_required','request_correction'],true)) {
        requirePermission('manage_patient_records');
        $id = (int)($input['submission_id'] ?? $input['id'] ?? 0);
        if (!$id) throw new InvalidArgumentException('Submission ID is required.');
        $db->beginTransaction();
        $get = $db->prepare('SELECT * FROM patient_health_submissions WHERE id=:id');
        $get->execute([':id'=>$id]);
        $submission = $get->fetch();
        if (!$submission) throw new InvalidArgumentException('Submission not found.');
        requirePatientScope($user,(int)$submission['patient_id']);
        $status = $action === 'approve' ? 'approved'
            : ($action === 'reject' ? 'rejected'
            : ($action === 'under_review' ? 'under_review'
            : ($action === 'clarification_required' || $action === 'request_correction' ? 'clarification_required' : strtolower(trim((string)($input['status'] ?? ''))))));
        if (!in_array($status,['under_review','approved','rejected','clarification_required','recorded'],true)) {
            throw new InvalidArgumentException('Invalid review status.');
        }
        if ($status === 'rejected' || $status === 'clarification_required') {
            $note = trim((string)($input['reviewer_note'] ?? $input['note'] ?? $input['reason'] ?? ''));
            if ($note === '') throw new InvalidArgumentException('Reviewer note is required.');
        } else {
            $note = trim((string)($input['reviewer_note'] ?? $input['note'] ?? '')) ?: null;
        }
        if ($status === 'approved') {
            if ((string)$submission['status'] === 'approved' || (string)$submission['status'] === 'recorded') {
                $db->commit();
                successResponse(['id'=>$id,'status'=>(string)$submission['status'],'duplicate_reused'=>true],'Submission already approved');
            }
            $submissionData = json_decode((string)$submission['submission_data'],true) ?: [];
            $linkedType = null;
            $linkedId = null;
            if (($submission['submission_type'] ?? '') === 'vitals') {
                $columns = $db->query("SHOW COLUMNS FROM vital_signs")->fetchAll(PDO::FETCH_COLUMN);
                $idempotencyKey = 'submission-vital-'.$id;
                $duplicate = $db->prepare('SELECT id FROM vital_signs WHERE idempotency_key=:key LIMIT 1');
                $duplicate->execute([':key'=>$idempotencyKey]);
                if ($existingVital = $duplicate->fetch()) {
                    $linkedType = 'vital_sign';
                    $linkedId = (int)$existingVital['id'];
                } else {
                    $bpSys = is_numeric($submissionData['systolic'] ?? null) ? (float)$submissionData['systolic'] : null;
                    $bpDia = is_numeric($submissionData['diastolic'] ?? null) ? (float)$submissionData['diastolic'] : null;
                    $pulse = is_numeric($submissionData['pulse'] ?? null) ? (float)$submissionData['pulse'] : null;
                    $temperature = is_numeric($submissionData['temp'] ?? null) ? (float)$submissionData['temp'] : null;
                    $spo2 = is_numeric($submissionData['spo2'] ?? null) ? (float)$submissionData['spo2'] : null;
                    $weight = is_numeric($submissionData['weight'] ?? null) ? (float)$submissionData['weight'] : null;
                    $height = is_numeric($submissionData['height'] ?? null) ? (float)$submissionData['height'] : null;
                    $insert = $db->prepare("
                        INSERT INTO vital_signs
                            (patient_id, blood_pressure_systolic, blood_pressure_diastolic, pulse, temperature,
                             oxygen_saturation, weight, height, recorded_by, recorded_at, status, idempotency_key)
                        VALUES
                            (:patient_id,:sys,:dia,:pulse,:temperature,:spo2,:weight,:height,:recorded_by,NOW(),'valid',:idempotency_key)
                    ");
                    $insert->execute([
                        ':patient_id'=>(int)$submission['patient_id'], ':sys'=>$bpSys, ':dia'=>$bpDia,
                        ':pulse'=>$pulse, ':temperature'=>$temperature, ':spo2'=>$spo2,
                        ':weight'=>$weight, ':height'=>$height, ':recorded_by'=>(int)$user['id'],
                        ':idempotency_key'=>$idempotencyKey,
                    ]);
                    $linkedType = 'vital_sign';
                    $linkedId = (int)$db->lastInsertId();
                }
            } elseif (($submission['submission_type'] ?? '') === 'medical_history' && tableExistsSubmission($db,'patient_medical_history')) {
                $title = trim((string)($submissionData['title'] ?? $submission['title'] ?? 'Patient-reported history'));
                $sourceKey = 'submission-history-'.$id;
                $existing = $db->prepare('SELECT id FROM patient_medical_history WHERE source_key=:key');
                $existing->execute([':key'=>$sourceKey]);
                if ($row = $existing->fetch()) {
                    $linkedId = (int)$row['id'];
                } else {
                    $db->prepare("
                        INSERT INTO patient_medical_history
                            (patient_id, category, title, description, source, verification_status, status,
                             recorded_by_user_id, reviewed_by_user_id, reviewed_at, source_key)
                        VALUES (:patient_id,'other_history',:title,:description,'patient','reviewed','active',
                                :recorded_by,:reviewed_by,NOW(),:source_key)
                    ")->execute([
                        ':patient_id'=>(int)$submission['patient_id'], ':title'=>$title,
                        ':description'=>trim((string)($submissionData['description'] ?? '')) ?: null,
                        ':recorded_by'=>(int)($submission['submitted_by_user_id'] ?? 0) ?: null,
                        ':reviewed_by'=>(int)$user['id'], ':source_key'=>$sourceKey,
                    ]);
                    $linkedId = (int)$db->lastInsertId();
                }
                $linkedType = 'medical_history';
            } elseif (($submission['submission_type'] ?? '') === 'health_update') {
                $allowed = ['phone'=>'phone','email'=>'email','address'=>'address','bloodGroup'=>'blood_group','weight'=>'weight','height'=>'height'];
                $updates = [];
                $params = [':id'=>(int)$submission['patient_id']];
                foreach ($allowed as $inputKey=>$dbColumn) {
                    if (!array_key_exists($inputKey,$submissionData)) continue;
                    $value = $submissionData[$inputKey];
                    if (($inputKey === 'weight' || $inputKey === 'height') && $value !== null && $value !== '' && (!is_numeric($value) || (float)$value <= 0)) {
                        throw new InvalidArgumentException('Invalid weight or height value.');
                    }
                    $updates[] = "$dbColumn=:".$dbColumn;
                    $params[':'.$dbColumn] = ($inputKey === 'weight' || $inputKey === 'height') ? ($value === '' ? null : (float)$value)
                        : (($value === null || $value === '') ? null : sanitizeString((string)$value));
                }
                if ($updates) {
                    $updates[]='updated_at=NOW()';
                    $db->prepare("UPDATE patients SET ".implode(',',$updates)." WHERE id=:id")->execute($params);
                }
                $linkedType = 'patient';
                $linkedId = (int)$submission['patient_id'];
            }
            $status = 'recorded';
        }
        $db->prepare("
            UPDATE patient_health_submissions
            SET status=:status, reviewed_by_user_id=:reviewer, reviewed_at=NOW(),
                reviewer_note=:note, linked_record_type=:linked_type, linked_record_id=:linked_id,
                updated_at=NOW()
            WHERE id=:id
        ")->execute([
            ':status'=>$status, ':reviewer'=>(int)$user['id'], ':note'=>$note,
            ':linked_type'=>$linkedType, ':linked_id'=>$linkedId, ':id'=>$id,
        ]);
        logAudit((int)$user['id'],(int)$submission['patient_id'],'patient_health_submission_reviewed','patient_submission',$id,null,['status'=>$status,'linked_record_type'=>$linkedType,'linked_record_id'=>$linkedId]);
        $db->commit();
        successResponse(['id'=>$id,'status'=>$status,'linked_record_type'=>$linkedType,'linked_record_id'=>$linkedId],'Submission review saved');
    }
    throw new InvalidArgumentException('Invalid submission action.');
} catch (InvalidArgumentException $e) {
    if (isset($db) && $db->inTransaction()) $db->rollBack();
    errorResponse($e->getMessage(),422);
} catch (Throwable $e) {
    if (isset($db) && $db->inTransaction()) $db->rollBack();
    error_log('Patient submissions error: '.$e->getMessage());
    errorResponse('Unable to process patient submission.',500);
}
