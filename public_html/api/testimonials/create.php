<?php
require_once __DIR__ . '/common.php';
handleCors();
requireMethod('POST');
$admin = testimonialAdmin();
testimonialRequirePermission($admin, 'create_testimonials');
requireCsrfToken();
$input = getJsonInput();

$text = testimonialText((string) ($input['testimonial_text'] ?? $input['quote'] ?? ''), 10000, true);
$rating = (int) ($input['rating'] ?? 5);
if ($rating < 1 || $rating > 5) errorResponse('Rating must be between 1 and 5.', 422);
$consentStatus = (string) ($input['consent_status'] ?? 'not_requested');
if (!in_array($consentStatus, ['not_requested','pending','granted','withdrawn'], true)) errorResponse('Invalid consent status.', 422);
$status = (string) ($input['status'] ?? 'draft');
if (!in_array($status, ['draft','pending'], true)) errorResponse('New testimonials must be saved as draft or pending.', 422);
$isAnonymous = filter_var($input['is_anonymous'] ?? false, FILTER_VALIDATE_BOOLEAN);
$displayName = testimonialText((string) ($input['display_name'] ?? $input['patientName'] ?? ''), 255);

try {
    $db = Database::getInstance();
    $db->beginTransaction();
    $stmt = $db->prepare(
        "INSERT INTO testimonials
            (patient_name, patient_name_bn, display_name, display_name_bn, is_anonymous,
             testimonial_text, testimonial_text_bn, rating, testimonial_date, status,
             consent_status, consent_at, consent_method, internal_notes, is_published, created_by, updated_by)
         VALUES
            (:patient_name, :patient_name_bn, :display_name, :display_name_bn, :is_anonymous,
             :text, :text_bn, :rating, :date, :status,
             :consent_status, :consent_at, :consent_method, :notes, 0, :user_id, :user_id)"
    );
    $consentAt = preg_match('/^\d{4}-\d{2}-\d{2}([ T]\d{2}:\d{2}:\d{2})?$/', (string) ($input['consent_at'] ?? ''))
        ? str_replace('T', ' ', (string) $input['consent_at'])
        : null;
    $date = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) ($input['testimonial_date'] ?? $input['date'] ?? ''))
        ? (string) ($input['testimonial_date'] ?? $input['date'])
        : null;
    $stmt->execute([
        ':patient_name' => testimonialText((string) ($input['patient_name'] ?? $input['patientName'] ?? ''), 255),
        ':patient_name_bn' => testimonialText((string) ($input['patient_name_bn'] ?? $input['patientNameBn'] ?? ''), 255),
        ':display_name' => $displayName,
        ':display_name_bn' => testimonialText((string) ($input['display_name_bn'] ?? ''), 255),
        ':is_anonymous' => $isAnonymous ? 1 : 0,
        ':text' => $text,
        ':text_bn' => testimonialText((string) ($input['testimonial_text_bn'] ?? $input['quoteBn'] ?? ''), 10000),
        ':rating' => $rating,
        ':date' => $date,
        ':status' => $status,
        ':consent_status' => $consentStatus,
        ':consent_at' => $consentAt,
        ':consent_method' => testimonialText((string) ($input['consent_method'] ?? ''), 100),
        ':notes' => testimonialText((string) ($input['internal_notes'] ?? ''), 5000),
        ':user_id' => (int) $admin['id'],
    ]);
    $id = (int) $db->lastInsertId();
    $db->prepare(
        "INSERT INTO testimonial_status_history (testimonial_id, old_status, new_status, changed_by)
         VALUES (:id, NULL, :status, :user_id)"
    )->execute([':id' => $id, ':status' => $status, ':user_id' => (int) $admin['id']]);
    testimonialAudit($db, $id, $admin, 'testimonial_create', null, ['status' => $status]);
    $db->commit();
    successResponse(['id' => $id], 'Testimonial created');
} catch (Throwable $e) {
    if (isset($db) && $db->inTransaction()) $db->rollBack();
    error_log('Testimonial create failed: ' . $e->getMessage());
    errorResponse('Could not create testimonial.', 500);
}
