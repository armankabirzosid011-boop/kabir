<?php
/**
 * Shared appointment creation service.
 *
 * All appointment entry points should call createCentralAppointment().
 * Legacy appointment rows remain compatible through doctor_id.
 */

require_once __DIR__ . '/doctor_identity.php';

function appointmentTableColumnExists(PDO $db, string $column): bool
{
    return doctorIdentityTableColumnExists($db, 'appointments', $column);
}

function resolveActiveBookingDoctor(PDO $db, mixed $doctorProfileId): array
{
    $id = filter_var($doctorProfileId, FILTER_VALIDATE_INT, [
        'options' => ['min_range' => 1],
    ]);
    if ($id === false) {
        errorResponse('A valid doctor profile ID is required.', 422);
    }
    $profile = resolveDoctorProfile($db, (int) $id);
    if (!$profile) {
        errorResponse('The selected doctor is unavailable or unpublished.', 422);
    }
    if ((int) ($profile['suspended_at'] ? 1 : 0) === 1
        || in_array((string) ($profile['status'] ?? ''), ['draft', 'pending', 'unpublished', 'suspended', 'archived', 'trashed'], true)) {
        errorResponse('The selected doctor is unavailable for booking.', 422);
    }
    return $profile;
}

function resolveVerifiedPublicPatient(PDO $db, string $name, string $phone): ?int
{
    $normalized = preg_replace('/\D+/', '', $phone) ?: '';
    $national = strlen($normalized) === 11 && str_starts_with($normalized, '0')
        ? substr($normalized, 1)
        : $normalized;

    $stmt = $db->prepare(
        'SELECT id, full_name FROM patients '
        . 'WHERE phone=:exact OR phone=:national LIMIT 3'
    );
    $stmt->execute([
        ':exact' => $normalized,
        ':national' => $national,
    ]);
    $matches = $stmt->fetchAll(PDO::FETCH_ASSOC);
    if (count($matches) !== 1) return null;

    $storedName = mb_strtolower(trim((string) ($matches[0]['full_name'] ?? '')));
    $submittedName = mb_strtolower(trim($name));
    if ($storedName !== '' && $submittedName !== '' && $storedName !== $submittedName) {
        return null;
    }
    return (int) $matches[0]['id'];
}

function createCentralAppointment(PDO $db, array $actor, array $input): array
{
    $bookingType = trim((string) ($input['booking_type'] ?? $input['bookingType'] ?? 'chamber'));
    if (!in_array($bookingType, ['chamber', 'regular'], true)) {
        errorResponse('Invalid appointment booking type.', 422);
    }

    $doctorProfileId = filter_var(
        $input['doctor_profile_id'] ?? $input['doctorProfileId'] ?? null,
        FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 1]]
    );
    if ($doctorProfileId === false || $doctorProfileId === null) {
        errorResponse('A canonical doctor_profile_id is required.', 422);
    }
    $doctorProfile = resolveActiveBookingDoctor($db, $doctorProfileId);

    $patientId = (int) (
        $input['patient_id'] ?? $input['patientId'] ?? 0
    );
    $publicName = trim((string) ($input['patient_name'] ?? $input['patientName'] ?? ''));
    $publicPhone = trim((string) ($input['patient_phone'] ?? $input['patientPhone'] ?? ''));

    if ($patientId < 1 && $publicName !== '' && $publicPhone !== '') {
        $patientId = resolveVerifiedPublicPatient($db, $publicName, $publicPhone) ?? 0;
    }
    if ($patientId > 0) {
        $patientStmt = $db->prepare('SELECT id FROM patients WHERE id=:id LIMIT 1');
        $patientStmt->execute([':id' => $patientId]);
        if (!$patientStmt->fetchColumn()) {
            errorResponse('The selected patient identity is invalid.', 422);
        }
    } elseif ($publicName === '' || $publicPhone === '') {
        errorResponse('A verified patient identity or public patient name and phone are required.', 422);
    }

    $appointmentDate = trim((string) (
        $input['appointment_date'] ?? $input['appointmentDate'] ?? ''
    ));
    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $appointmentDate);
    $dateErrors = DateTimeImmutable::getLastErrors();
    if (!$date
        || $date->format('Y-m-d') !== $appointmentDate
        || ($dateErrors !== false && ($dateErrors['warning_count'] || $dateErrors['error_count']))
        || $appointmentDate < date('Y-m-d')) {
        errorResponse('Choose a valid future appointment date.', 422);
    }

    $appointmentTime = trim((string) (
        $input['appointment_time'] ?? $input['appointmentTime'] ?? ''
    ));
    if ($appointmentTime !== '' && !preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $appointmentTime)) {
        errorResponse('Enter a valid appointment time.', 422);
    }

    $bookingSource = trim((string) (
        $input['booking_source'] ?? $input['bookingSource'] ?? 'homepage'
    ));
    $allowedSources = ['homepage', 'doctor_portal', 'reception_portal', 'patient_portal', 'staff'];
    if (!in_array($bookingSource, $allowedSources, true)) {
        errorResponse('Invalid booking source.', 422);
    }

    $status = strtolower(trim((string) (
        $input['status'] ?? 'scheduled'
    )));
    $allowedStatuses = ['requested', 'scheduled', 'pending_confirmation', 'confirmed'];
    if (!in_array($status, $allowedStatuses, true)) {
        errorResponse('Invalid initial appointment status.', 422);
    }

    $db->beginTransaction();

    $legacyDoctorId = resolveLegacyUserIdForDoctorProfile($db, (int) $doctorProfile['id']);

    if ($appointmentTime !== '' && $legacyDoctorId !== null) {
        $conflict = $db->prepare(
            'SELECT id FROM appointments
             WHERE appointment_date=:date
               AND (doctor_id=:doctor_id OR doctor_profile_id=:doctor_profile_id)
               AND appointment_time=:time
               AND status NOT IN (\'cancelled\', \'no_show\', \'completed\')
             LIMIT 1'
        );
        $conflictParams = [
            ':date' => $appointmentDate,
            ':doctor_id' => $legacyDoctorId,
            ':doctor_profile_id' => (int) $doctorProfile['id'],
            ':time' => $appointmentTime,
        ];
        $conflict->execute($conflictParams);
    } elseif ($appointmentTime !== '') {
        $conflict = $db->prepare(
            'SELECT id FROM appointments
             WHERE appointment_date=:date
               AND doctor_profile_id=:doctor_profile_id
               AND appointment_time=:time
               AND status NOT IN (\'cancelled\', \'no_show\', \'completed\')
             LIMIT 1'
        );
        $conflict->execute([
            ':date' => $appointmentDate,
            ':doctor_profile_id' => (int) $doctorProfile['id'],
            ':time' => $appointmentTime,
        ]);
    } else {
        $conflict = null;
    }
    if (isset($conflict) && $conflict && $conflict->fetchColumn()) {
        $db->rollBack();
        errorResponse('This doctor already has an appointment at the selected time.', 409);
    }

    $idempotencyKey = trim((string) (
        $input['idempotency_key'] ?? $input['idempotencyKey'] ?? ''
    ));
    if ($idempotencyKey !== '' && appointmentTableColumnExists($db, 'idempotency_key')) {
        $existing = $db->prepare(
            'SELECT id, request_number, serial_number, patient_id '
            . 'FROM appointments WHERE idempotency_key=:key LIMIT 1'
        );
        $existing->execute([':key' => $idempotencyKey]);
        $duplicate = $existing->fetch(PDO::FETCH_ASSOC);
        if ($duplicate) {
            $db->commit();
            return [
                'appointment_id' => (int) $duplicate['id'],
                'id' => (int) $duplicate['id'],
                'request_number' => $duplicate['request_number'],
                'serial_number' => (int) $duplicate['serial_number'],
                'patient_id' => $duplicate['patient_id'] !== null ? (int) $duplicate['patient_id'] : null,
                'doctor_profile_id' => (int) $doctorProfile['id'],
                'duplicate' => true,
            ];
        }
    }

    $month = date('Ym');
    $sequence = $db->prepare(
        'INSERT INTO appointment_number_sequences (sequence_month, last_number) '
        . 'VALUES (:month, 1) ON DUPLICATE KEY UPDATE last_number=last_number+1'
    );
    $sequence->execute([':month' => $month]);
    $sequenceRead = $db->prepare(
        'SELECT last_number FROM appointment_number_sequences WHERE sequence_month=:month'
    );
    $sequenceRead->execute([':month' => $month]);
    $requestNumber = sprintf('APT-%s-%06d', $month, (int) $sequenceRead->fetchColumn());

    $serialStmt = $db->prepare(
        'SELECT COALESCE(MAX(serial_number), 0)+1 AS next_serial '
        . 'FROM appointments '
        . 'WHERE appointment_date=:date AND doctor_profile_id=:doctor_profile_id '
        . 'FOR UPDATE'
    );
    if (!appointmentTableColumnExists($db, 'doctor_profile_id')) {
        $serialStmt = $db->prepare(
            'SELECT COALESCE(MAX(serial_number), 0)+1 AS next_serial '
            . 'FROM appointments '
            . 'WHERE appointment_date=:date AND doctor_id=:doctor_id '
            . 'FOR UPDATE'
        );
        $serialStmt->execute([
            ':date' => $appointmentDate,
            ':doctor_id' => $legacyDoctorId,
        ]);
    } else {
        $serialStmt->execute([
            ':date' => $appointmentDate,
            ':doctor_profile_id' => (int) $doctorProfile['id'],
        ]);
    }
    $serialNumber = (int) $serialStmt->fetchColumn();

    $reason = trim((string) (
        $input['reason'] ?? $input['chief_complaint'] ?? ''
    ));
    $chamber = trim((string) (
        $input['chamber'] ?? $input['chamber_name'] ?? ''
    ));

    $details = [
        'doctor_profile_id' => (int) $doctorProfile['id'],
        'chamber' => $chamber,
        'reason' => $reason,
    ];

    $insertSql = 'INSERT INTO appointments (
        patient_id, patient_name, patient_phone, doctor_id, appointment_date,
        appointment_time, serial_number, request_number, booking_source,
        `type`, `status`, chief_complaint, notes, is_public_request, created_by';
    $valuesSql = ') VALUES (
        :patient_id, :patient_name, :patient_phone, :doctor_id, :appointment_date,
        :appointment_time, :serial_number, :request_number, :booking_source,
        :type, :status, :chief_complaint, :notes, :is_public_request, :created_by';
    $params = [
        ':patient_id' => $patientId > 0 ? $patientId : null,
        ':patient_name' => $publicName !== '' ? $publicName : null,
        ':patient_phone' => $publicPhone !== '' ? $publicPhone : null,
        ':doctor_id' => $legacyDoctorId,
        ':appointment_date' => $appointmentDate,
        ':appointment_time' => $appointmentTime !== '' ? $appointmentTime : null,
        ':serial_number' => $serialNumber,
        ':request_number' => $requestNumber,
        ':booking_source' => $bookingSource,
        ':type' => 'regular',
        ':status' => $status,
        ':chief_complaint' => $reason !== '' ? $reason : null,
        ':notes' => json_encode($details, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        ':is_public_request' => $bookingSource === 'homepage' ? 1 : 0,
        ':created_by' => isset($actor['id']) ? (int) $actor['id'] : null,
    ];

    if (appointmentTableColumnExists($db, 'doctor_profile_id')) {
        $insertSql .= ', doctor_profile_id';
        $valuesSql .= ', :doctor_profile_id';
        $params[':doctor_profile_id'] = (int) $doctorProfile['id'];
    }
    if ($idempotencyKey !== '' && appointmentTableColumnExists($db, 'idempotency_key')) {
        $insertSql .= ', idempotency_key';
        $valuesSql .= ', :idempotency_key';
        $params[':idempotency_key'] = $idempotencyKey;
    }
    $stmt = $db->prepare($insertSql . $valuesSql . ')');
    $stmt->execute($params);

    $appointmentId = (int) $db->lastInsertId();
    $history = $db->prepare(
        'INSERT INTO appointment_status_history '
        . '(appointment_id, old_status, new_status, changed_by, change_reason) '
        . 'VALUES (:appointment_id, NULL, :status, :changed_by, :reason)'
    );
    $history->execute([
        ':appointment_id' => $appointmentId,
        ':status' => $status,
        ':changed_by' => isset($actor['id']) ? (int) $actor['id'] : null,
        ':reason' => 'Central appointment created',
    ]);

    $db->commit();
    logAudit(
        isset($actor['id']) ? (int) $actor['id'] : null,
        $patientId > 0 ? $patientId : null,
        'create',
        'appointment',
        $appointmentId,
        null,
        [
            'doctor_profile_id' => (int) $doctorProfile['id'],
            'booking_source' => $bookingSource,
        ]
    );

    return [
        'appointment_id' => $appointmentId,
        'id' => $appointmentId,
        'patient_id' => $patientId > 0 ? $patientId : null,
        'doctor_profile_id' => (int) $doctorProfile['id'],
        'doctor_id' => $legacyDoctorId,
        'appointment_date' => $appointmentDate,
        'appointment_time' => $appointmentTime !== '' ? $appointmentTime : null,
        'status' => $status,
        'booking_source' => $bookingSource,
        'request_number' => $requestNumber,
        'serial_number' => $serialNumber,
        'duplicate' => false,
    ];
}
