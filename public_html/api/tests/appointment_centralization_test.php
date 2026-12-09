<?php
function checkCentralInvariant(bool $condition, string $message): void
{
    if (!$condition) {
        fwrite(STDERR, "FAIL: {$message}\n");
        exit(1);
    }
}

$apiRoot = dirname(__DIR__);
$central = file_get_contents($apiRoot . '/appointment_central_service.php');
$publicCreate = file_get_contents($apiRoot . '/appointments/public_create.php');
$authenticatedCreate = file_get_contents($apiRoot . '/appointments/create.php');
$referrals = file_get_contents($apiRoot . '/patients/referrals.php');
$htaccess = file_get_contents(dirname($apiRoot) . '/.htaccess');
$delete = file_get_contents($apiRoot . '/appointments/delete.php');
$update = file_get_contents($apiRoot . '/appointments/update.php');
$appointmentList = file_get_contents($apiRoot . '/appointments/list.php');
$appointmentGet = file_get_contents($apiRoot . '/appointments/get.php');
$admissionList = file_get_contents($apiRoot . '/admissions/list.php');

checkCentralInvariant(str_contains($central, 'createCentralAppointment'), 'Central appointment service is present.');
checkCentralInvariant(str_contains($central, 'doctor_profile_id'), 'Central service uses canonical doctor profile identity.');
checkCentralInvariant(str_contains($central, 'idempotency_key'), 'Central service supports duplicate-submission protection.');
checkCentralInvariant(str_contains($publicCreate, 'Hospital admission requests must use'), 'Public API rejects admission requests.');
checkCentralInvariant(!str_contains($authenticatedCreate, 'INSERT INTO appointments'), 'Authenticated create endpoint has no direct appointment insert.');
checkCentralInvariant(str_contains($referrals, 'createCentralAppointment'), 'Referral workflow uses the central appointment service.');
checkCentralInvariant(str_contains($central, 'GET_LOCK'), 'Central service uses a transaction slot lock.');
checkCentralInvariant(str_contains($central, 'AND patient_id=:patient_id'), 'Idempotency lookup is scoped to patient identity.');
checkCentralInvariant(str_contains($htaccess, 'Block the nested legacy site copy'), 'Nested stale web-root copy is blocked by web-server rewrite rules.');
checkCentralInvariant(str_contains($delete, 'transitionCentralAppointmentStatus'), 'Cancellation uses central status lifecycle logic.');
checkCentralInvariant(str_contains($update, 'transitionCentralAppointmentStatus'), 'Status updates use central lifecycle logic.');
checkCentralInvariant(str_contains($authenticatedCreate, 'centralAppointmentInitialStatuses()'), 'Create endpoint validates against the central initial-status contract.');
checkCentralInvariant(str_contains($central, "'checked_in'"), 'Central creation supports checked-in serials.');
$idempotencyPosition = strpos($central, '$idempotencyKey = trim');
$conflictPosition = strpos($central, "if (\$appointmentTime !== '' && \$legacyDoctorId !== null)");
checkCentralInvariant($idempotencyPosition !== false && $conflictPosition !== false && $idempotencyPosition < $conflictPosition, 'Idempotent retries are resolved before slot-conflict rejection.');
checkCentralInvariant(str_contains($appointmentList, 'doctorRoles()'), 'Appointment list scopes every doctor role.');
checkCentralInvariant(str_contains($appointmentGet, 'doctorRoles()'), 'Appointment detail scopes every doctor role.');
checkCentralInvariant(str_contains($admissionList, 'responsible_doctor_profile_id'), 'Admission list scopes doctors by responsible profile.');

echo "Appointment centralization source checks passed.\n";
