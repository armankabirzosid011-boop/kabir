<?php
/**
 * POST /api/appointments/public_create.php
 * Creates a public appointment or admission request for staff review.
 */

require_once __DIR__ . '/../database.php';
require_once __DIR__ . '/../helpers.php';
require_once __DIR__ . '/../auth/middleware.php';

handleCors();
requireMethod('POST');
checkRateLimit('public_appointment_' . ($_SERVER['REMOTE_ADDR'] ?? 'unknown'), 5, 900);
requireCsrfToken();

$input = getJsonInput();
$missing = validateRequired($input, [
    'booking_type', 'patient_name', 'patient_phone', 'appointment_date',
]);
if ($missing) {
    errorResponse('Missing required booking fields.', 400, ['missing_fields' => $missing]);
}

$bookingType = $input['booking_type'];
if (!in_array($bookingType, ['chamber', 'admitted'], true)) {
    errorResponse('Invalid booking type.', 422);
}

$readText = static function (string $key, int $maxLength, bool $required = false) use ($input): string {
    $value = $input[$key] ?? '';
    if (!is_string($value) && !is_numeric($value)) {
        errorResponse('Invalid field: ' . $key, 422);
    }
    $value = trim((string) $value);
    $length = function_exists('mb_strlen') ? mb_strlen($value) : strlen($value);
    if ($length > $maxLength || ($required && $value === '')) {
        errorResponse('Invalid field: ' . $key, 422);
    }
    return $value;
};

$patientName = $readText('patient_name', 255, true);
$patientPhone = $readText('patient_phone', 50, true);
$doctor = $readText('doctor', 255);
if ($bookingType === 'chamber' && $doctor === '') {
    errorResponse('Choose a doctor for chamber appointments.', 422);
}
$appointmentDate = $readText('appointment_date', 10, true);
$date = DateTimeImmutable::createFromFormat('!Y-m-d', $appointmentDate);
$dateErrors = DateTimeImmutable::getLastErrors();
if (!$date || $date->format('Y-m-d') !== $appointmentDate
    || ($dateErrors !== false && ($dateErrors['warning_count'] || $dateErrors['error_count']))
    || $appointmentDate < date('Y-m-d')) {
    errorResponse('Choose a valid date that is not in the past.', 422);
}

if (!preg_match('/^\+?[0-9(). -]{7,24}$/', $patientPhone)) {
    errorResponse('Enter a valid phone number.', 422);
}

$appointmentTime = $readText('appointment_time', 5);
if ($appointmentTime !== '' && !preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $appointmentTime)) {
    errorResponse('Enter a valid appointment time.', 422);
}

$details = [
    'booking_type' => $bookingType,
    'doctor' => $doctor,
    'chamber' => $readText('chamber', 255),
    'reason' => $readText('reason', 2000),
    'hospital_name' => $readText('hospital_name', 255),
    'bed_ward_number' => $readText('bed_ward_number', 100),
    'admission_reason' => $readText('admission_reason', 2000),
    'referring_doctor' => $readText('referring_doctor', 255),
];

try {
    $db = Database::getInstance();
    $db->beginTransaction();

    $normalizedPhone = preg_replace('/\D+/', '', $patientPhone) ?: '';
    $patientId = null;
    $patientStmt = $db->prepare(
        'SELECT id FROM patients WHERE phone = :phone OR phone = :national LIMIT 1'
    );
    $nationalPhone = strlen($normalizedPhone) === 11 && str_starts_with($normalizedPhone, '0')
        ? substr($normalizedPhone, 1)
        : $normalizedPhone;
    $patientStmt->execute([':phone' => $normalizedPhone, ':national' => $nationalPhone]);
    $foundPatient = $patientStmt->fetch();
    if ($foundPatient) {
        $patientId = (int) $foundPatient['id'];
    }

    $month = date('Ym');
    $sequence = $db->prepare(
        'INSERT INTO appointment_number_sequences (sequence_month, last_number) '
        . 'VALUES (:month, 1) ON DUPLICATE KEY UPDATE last_number = last_number + 1'
    );
    $sequence->execute([':month' => $month]);
    $sequenceRead = $db->prepare('SELECT last_number FROM appointment_number_sequences WHERE sequence_month = :month');
    $sequenceRead->execute([':month' => $month]);
    $sequenceNumber = (int) $sequenceRead->fetchColumn();
    $requestNumber = sprintf('APT-%s-%06d', $month, $sequenceNumber);

    $serialStmt = $db->prepare(
        'SELECT COALESCE(MAX(serial_number), 0) + 1 AS next_serial
         FROM appointments
         WHERE appointment_date=:date AND doctor_id IS NULL
         FOR UPDATE'
    );
    $serialStmt->execute([':date' => $appointmentDate]);
    $serialNumber = (int) $serialStmt->fetchColumn();

    $stmt = $db->prepare(
        'INSERT INTO appointments
            (patient_id, patient_name, patient_phone, appointment_date, appointment_time, serial_number, request_number, booking_source,
             `type`, `status`, chief_complaint, notes, is_public_request, created_by)
         VALUES
            (:patient_id, :patient_name, :patient_phone, :appointment_date, :appointment_time, :serial_number, :request_number, :booking_source,
             :type, :status, :chief_complaint, :notes, 1, NULL)'
    );
    $stmt->execute([
        ':patient_id' => $patientId,
        ':patient_name' => $patientName,
        ':patient_phone' => $patientPhone,
        ':appointment_date' => $appointmentDate,
        ':appointment_time' => $appointmentTime !== '' ? $appointmentTime : null,
        ':serial_number' => $serialNumber,
        ':request_number' => $requestNumber,
        ':booking_source' => 'homepage',
        ':type' => $bookingType === 'admitted' ? 'consultation' : 'regular',
        ':status' => 'scheduled',
        ':chief_complaint' => $details['reason'] ?: $details['admission_reason'],
        ':notes' => json_encode($details, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR),
    ]);

    $appointmentId = (int) $db->lastInsertId();
    $history = $db->prepare(
        'INSERT INTO appointment_status_history (appointment_id, old_status, new_status, changed_by, change_reason) '
        . 'VALUES (:appointment_id, NULL, \'scheduled\', NULL, \'Public booking request received\')'
    );
    $history->execute([':appointment_id' => $appointmentId]);
    $db->commit();

    http_response_code(201);
    successResponse([
        'id' => $appointmentId,
        'request_number' => $requestNumber,
        'serial_number' => $serialNumber,
        'patient_id' => $patientId,
    ], 'Booking request received. Staff will contact you to confirm.');
} catch (Throwable $e) {
    if (isset($db) && $db->inTransaction()) $db->rollBack();
    error_log('Public appointment request failed: ' . $e->getMessage());
    errorResponse('Could not submit your request. Please try again.', 500);
}