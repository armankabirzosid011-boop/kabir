<?php
/**
 * File Upload API
 * 
 * POST /api/upload/index.php
 * Body: multipart/form-data with file field
 */

require_once __DIR__ . '/../database.php';
require_once __DIR__ . '/../helpers.php';
require_once __DIR__ . '/../auth/middleware.php';

handleCors();
requireMethod('POST');

$user = requireAuth();

if (!isset($_FILES['file'])) {
    errorResponse('No file uploaded', 400);
}

$subDir = getParam('sub_dir', 'general');
$publicDestinations = ['frontpage', 'website', 'videos'];
$patientDestinations = ['patients', 'clinical', 'reports', 'investigations'];
$staffDestinations = ['staff', 'signatures'];
$systemDestinations = ['documents', 'classroom'];

if (in_array($subDir, $publicDestinations, true)) {
    if (!hasPermission($user, 'manage_homepage_content')) {
        errorResponse('Access denied. You cannot upload public website content.', 403);
    }
} elseif (in_array($subDir, $patientDestinations, true)) {
    if (!hasAnyPermission($user, ['manage_patient_records', 'record_vitals', 'order_investigations', 'view_assigned_patients', 'view_all_patients'])) {
        errorResponse('Access denied. You cannot upload clinical files.', 403);
    }
} elseif (in_array($subDir, $staffDestinations, true)) {
    if (!hasPermission($user, 'manage_users')) {
        errorResponse('Access denied. You cannot upload staff files.', 403);
    }
} elseif (in_array($subDir, $systemDestinations, true)) {
    if (($user['role'] ?? '') !== 'admin' || ($user['session_type'] ?? '') !== 'user') {
        errorResponse('Access denied. Full System Admin access is required for this destination.', 403);
    }
} elseif ($subDir === 'general') {
    if (($user['role'] ?? '') !== 'admin' && !hasAnyPermission($user, ['manage_patient_records', 'view_assigned_patients', 'view_all_patients'])) {
        errorResponse('Access denied. This upload destination is not available to your role.', 403);
    }
} else {
    errorResponse('Invalid upload destination.', 422);
}

try {
    $url = handleFileUpload('file', $subDir);
    
    if (!$url) {
        errorResponse('File upload failed', 500);
    }
    
    logAudit($user['id'], null, 'create', 'upload', null, null, ['url' => $url, 'sub_dir' => $subDir]);
    
    successResponse(['url' => $url, 'filename' => basename($url)], 'File uploaded successfully');
} catch (\Exception $e) {
    error_log('Upload error: ' . $e->getMessage());
    errorResponse('Failed to upload file', 500);
}
