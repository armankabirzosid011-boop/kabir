<?php
require_once __DIR__ . '/../database.php';
require_once __DIR__ . '/../helpers.php';
require_once __DIR__ . '/../auth/middleware.php';

handleCors();
requireMethod('POST');
$user = requireAuth();
requirePermission('create_referral');

$referralId = (int) getParam('referral_id', 0);
if (!$referralId) errorResponse('Referral ID is required.', 422);
if (!isset($_FILES['file'])) errorResponse('A document file is required.', 400);

try {
    $db = Database::getInstance();
    $stmt = $db->prepare('SELECT * FROM patient_referrals WHERE id=:id');
    $stmt->execute([':id' => $referralId]);
    $referral = $stmt->fetch();
    if (!$referral) errorResponse('Referral not found.', 404);
    requirePatientScope($user, (int) $referral['patient_id']);

    $file = $_FILES['file'];
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        errorResponse('The uploaded file could not be received.', 400);
    }
    if (!isset($file['tmp_name'], $file['name'], $file['size']) || !is_uploaded_file($file['tmp_name'])) {
        errorResponse('Invalid uploaded file.', 400);
    }
    if (!is_numeric($file['size']) || (int) $file['size'] < 1) {
        errorResponse('The uploaded file is empty.', 400);
    }
    if ((int) $file['size'] > MAX_UPLOAD_SIZE) errorResponse('File exceeds the maximum upload size.', 413);

    $allowedExtensions = ['jpg','jpeg','png','gif','webp','pdf','doc','docx'];
    $extension = strtolower(pathinfo((string) $file['name'], PATHINFO_EXTENSION));
    if (!in_array($extension, $allowedExtensions, true)) errorResponse('File type is not permitted.', 415);
    $allowedMimes = [
        'jpg' => ['image/jpeg'], 'jpeg' => ['image/jpeg'], 'png' => ['image/png'],
        'gif' => ['image/gif'], 'webp' => ['image/webp'], 'pdf' => ['application/pdf'],
        'doc' => ['application/msword'],
        'docx' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document'],
    ];
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);
    if (!is_string($mime) || !in_array($mime, $allowedMimes[$extension], true)) {
        errorResponse('Invalid document file type.', 415);
    }

    $hash = hash_file('sha256', $file['tmp_name']);
    if (!is_string($hash)) errorResponse('Unable to validate the document.', 500);
    $duplicate = $db->prepare('
        SELECT id FROM patient_referral_documents
        WHERE referral_id=:referral_id AND sha256=:sha256
        LIMIT 1
    ');
    $duplicate->execute([':referral_id' => $referralId, ':sha256' => $hash]);
    if ($existing = $duplicate->fetch()) {
        successResponse(['id' => (int) $existing['id'], 'duplicate_reused' => true], 'Document already attached');
    }

    $storageRoot = dirname(__DIR__, 3) . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'referral_documents';
    if (!is_dir($storageRoot) && !mkdir($storageRoot, 0700, true) && !is_dir($storageRoot)) {
        errorResponse('Unable to initialize protected document storage.', 500);
    }
    $storedFilename = bin2hex(random_bytes(16)) . '.' . $extension;
    $storedPath = $storageRoot . DIRECTORY_SEPARATOR . $storedFilename;
    if (!move_uploaded_file($file['tmp_name'], $storedPath)) {
        errorResponse('Unable to store the document.', 500);
    }
    @chmod($storedPath, 0600);

    $documentType = trim((string) getParam('document_type', 'supporting_document'));
    $visibility = filter_var(getParam('visibility', 'staff'), FILTER_VALIDATE_BOOLEAN) ? 'patient' : 'staff';
    if (!in_array($documentType, ['referral_letter','investigation_report','clinical_summary','discharge_summary','supporting_document','external_response'], true)) {
        $documentType = 'supporting_document';
    }

    $db->beginTransaction();
    $insert = $db->prepare("
        INSERT INTO patient_referral_documents
            (referral_id, patient_id, document_type, original_filename, stored_filename,
             stored_path, mime_type, file_size, sha256, visibility, uploaded_by)
        VALUES
            (:referral_id, :patient_id, :document_type, :original_filename, :stored_filename,
             :stored_path, :mime_type, :file_size, :sha256, :visibility, :uploaded_by)
    ");
    $insert->execute([
        ':referral_id' => $referralId,
        ':patient_id' => (int) $referral['patient_id'],
        ':document_type' => $documentType,
        ':original_filename' => basename((string) $file['name']),
        ':stored_filename' => $storedFilename,
        ':stored_path' => $storedPath,
        ':mime_type' => $mime,
        ':file_size' => (int) $file['size'],
        ':sha256' => $hash,
        ':visibility' => $visibility,
        ':uploaded_by' => (int) $user['id'],
    ]);
    $documentId = (int) $db->lastInsertId();
    $db->prepare("
        INSERT INTO patient_referral_events
            (referral_id, actor_user_id, action, previous_status, new_status, reason)
        VALUES (:referral_id, :actor, 'document_uploaded', :status, :status, :reason)
    ")->execute([
        ':referral_id' => $referralId,
        ':actor' => (int) $user['id'],
        ':status' => (string) $referral['status'],
        ':reason' => 'Document ID ' . $documentId,
    ]);
    $db->commit();
    logAudit((int) $user['id'], (int) $referral['patient_id'], 'referral_document_uploaded', 'referral_document', $documentId, null, [
        'referral_id' => $referralId,
        'document_type' => $documentType,
    ]);
    successResponse(['id' => $documentId], 'Referral document uploaded');
} catch (Throwable $e) {
    if (isset($db) && $db->inTransaction()) $db->rollBack();
    error_log('Referral document upload error: ' . $e->getMessage());
    errorResponse('Unable to upload referral document.', 500);
}
