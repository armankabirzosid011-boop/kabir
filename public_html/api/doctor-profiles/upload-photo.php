<?php
require_once __DIR__ . '/common.php';
handleCors();
requireMethod('POST');
$admin = doctorProfileAdmin();
doctorProfileRequire($admin, 'edit_doctor_profiles');
requireCsrfToken();

if (empty($_FILES['photo']['tmp_name'])) errorResponse('A photograph file is required.', 422);
$file = $_FILES['photo'];
$allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
$mime = mime_content_type($file['tmp_name']);
if (!isset($allowed[$mime])) errorResponse('Only JPG, PNG and WebP photographs are allowed.', 422);
if ((int) $file['size'] > 5 * 1024 * 1024) errorResponse('Photograph is larger than 5 MB.', 422);

$uploadDir = dirname(__DIR__, 2) . '/uploads/doctors';
if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true) && !is_dir($uploadDir)) {
    errorResponse('Could not prepare photograph storage.', 500);
}
$filename = 'doctor-' . bin2hex(random_bytes(12)) . '.' . $allowed[$mime];
$destination = $uploadDir . '/' . $filename;
if (!move_uploaded_file($file['tmp_name'], $destination)) errorResponse('Could not upload photograph.', 500);
$url = '/uploads/doctors/' . $filename;
logAudit((int) $admin['id'], null, 'upload', 'doctor_photograph', null, null, ['url' => $url]);
successResponse(['url' => $url], 'Photograph uploaded');
