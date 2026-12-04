<?php
require_once __DIR__ . '/common.php';
handleCors();
requireMethod('POST');
$admin = testimonialAdmin();
testimonialRequirePermission($admin, 'delete_testimonials');
requireCsrfToken();
$id = (int) (getJsonInput()['id'] ?? 0);
if ($id < 1) errorResponse('A valid testimonial ID is required.', 422);
$db = Database::getInstance();
$db->prepare("UPDATE testimonials SET status='trashed',is_published=0,deleted_at=NOW(),updated_by=:user_id WHERE id=:id AND deleted_at IS NULL")
    ->execute([':user_id' => (int) $admin['id'], ':id' => $id]);
testimonialAudit($db, $id, $admin, 'testimonial_trash', null, ['status' => 'trashed']);
successResponse(['id' => $id], 'Testimonial moved to trash');
