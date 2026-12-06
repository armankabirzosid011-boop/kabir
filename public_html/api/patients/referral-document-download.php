<?php
require_once __DIR__ . '/../database.php';
require_once __DIR__ . '/../helpers.php';
require_once __DIR__ . '/../auth/middleware.php';

handleCors();
requireMethod('GET');
$user = requireAuth();
$documentId = (int) getParam('id', 0);
if (!$documentId) errorResponse('Document ID is required.', 422);

try {
    $db = Database::getInstance();
    $stmt = $db->prepare('
        SELECT d.*, pr.patient_visible
        FROM patient_referral_documents d
        JOIN patient_referrals pr ON pr.id=d.referral_id
        WHERE d.id=:id
    ');
    $stmt->execute([':id' => $documentId]);
    $document = $stmt->fetch();
    if (!$document) errorResponse('Referral document not found.', 404);
    requirePatientReadScope($user, (int) $document['patient_id'], 'view_patients');
    if (($user['session_type'] ?? '') === 'patient'
        && ((string) $document['visibility'] !== 'patient'
            || (int) $document['patient_visible'] !== 1)) {
        errorResponse('This referral document is not released to the patient.', 403);
    }
    $path = (string) $document['stored_path'];
    $allowedRoot = realpath(dirname(__DIR__, 3) . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'referral_documents');
    $realPath = realpath($path);
    if ($allowedRoot === false || $realPath === false
        || !str_starts_with($realPath, rtrim($allowedRoot, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR)
        || !is_file($realPath)) {
        errorResponse('Referral document is unavailable.', 404);
    }
    logAudit((int) ($user['id'] ?? 0), (int) $document['patient_id'], 'referral_document_downloaded', 'referral_document', $documentId, null, [
        'referral_id' => (int) $document['referral_id'],
    ]);
    header('Content-Type: ' . (string) $document['mime_type']);
    header('Content-Disposition: inline; filename="' . str_replace(['"', "\r", "\n"], '', (string) $document['original_filename']) . '"');
    header('X-Content-Type-Options: nosniff');
    header('Cache-Control: private, no-store');
    readfile($realPath);
    exit;
} catch (Throwable $e) {
    error_log('Referral document download error: ' . $e->getMessage());
    errorResponse('Unable to access referral document.', 500);
}
