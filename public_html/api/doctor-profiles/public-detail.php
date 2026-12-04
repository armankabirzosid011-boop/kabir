<?php
require_once __DIR__ . '/common.php';
handleCors();
requireMethod('GET');
$slug = trim((string) getParam('slug', ''));
if (!preg_match('/^[a-z0-9-]{1,191}$/', $slug)) errorResponse('Invalid doctor slug.', 422);
try {
    $db = Database::getInstance();
    $stmt = $db->prepare(
        "SELECT * FROM doctor_profiles
         WHERE slug=:slug AND status='published' AND deleted_at IS NULL AND archived_at IS NULL LIMIT 1"
    );
    $stmt->execute([':slug' => $slug]);
    $doctor = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$doctor) errorResponse('Doctor profile not found or unpublished.', 404);
    foreach (['created_by','updated_by','deleted_at','archived_at','status','homepage_visible','is_featured','display_order','presentation_level'] as $key) {
        unset($doctor[$key]);
    }
    if (!empty($doctor['doctor_key'])) {
        $cv = $db->prepare("SELECT id,pdf_path,is_published,is_visible FROM doctor_cvs WHERE doctor_key=:key");
        $cv->execute([':key' => $doctor['doctor_key']]);
        $cvRow = $cv->fetch(PDO::FETCH_ASSOC);
        $doctor['cv'] = ($cvRow && (int) $cvRow['is_published'] === 1 && (int) $cvRow['is_visible'] === 1)
            ? ['id' => (int) $cvRow['id'], 'pdf_path' => (string) $cvRow['pdf_path']]
            : null;
    } else {
        $doctor['cv'] = null;
    }
    successResponse(['doctor' => $doctor], 'Doctor profile retrieved');
} catch (Throwable $e) {
    error_log('Doctor profile public detail failed: ' . $e->getMessage());
    errorResponse('Could not load doctor profile.', 500);
}
