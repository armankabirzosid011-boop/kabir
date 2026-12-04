<?php
require_once __DIR__ . '/common.php';
handleCors();
requireMethod('GET');
try {
    $db = Database::getInstance();
    $stmt = $db->prepare(
        "SELECT id,slug,doctor_key,name,name_bn,designation,designation_bn,specialty,specialty_bn,
                short_qualifications,short_qualifications_bn,short_bio,short_bio_bn,photograph_url,
                years_experience,workplace,workplace_bn,chamber_name,presentation_level,is_featured,display_order
         FROM doctor_profiles
         WHERE status='published' AND homepage_visible=1 AND deleted_at IS NULL AND archived_at IS NULL
         ORDER BY is_featured DESC, display_order ASC, name ASC"
    );
    $stmt->execute();
    successResponse(['doctors' => $stmt->fetchAll(PDO::FETCH_ASSOC)], 'Published doctors retrieved');
} catch (Throwable $e) {
    error_log('Doctor profile public list failed: ' . $e->getMessage());
    errorResponse('Could not load doctors.', 500);
}
