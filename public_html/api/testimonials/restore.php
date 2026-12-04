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
$stmt = $db->prepare("UPDATE testimonials SET status='draft',is_published=0,deleted_at=NULL,archived_at=NULL,updated_by=:user_id WHERE id=:id");
$stmt->execute([':user_id' => (int) $admin['id'], ':id' => $id]);
testimonialAudit($db, $id, $admin, 'testimonial_restore', ['status' => 'trashed'], ['status' => 'draft']);
successResponse(['id' => $id, 'status' => 'draft'], 'Testimonial restored');
