<?php
require_once __DIR__ . '/common.php';
handleCors();
requireMethod('GET');
$admin = testimonialAdmin();
testimonialRequirePermission($admin, 'view_testimonials');
$id = (int) getParam('id', 0);
if ($id < 1) errorResponse('A valid testimonial ID is required.', 422);
$db = Database::getInstance();
$stmt = $db->prepare('SELECT * FROM testimonials WHERE id=:id');
$stmt->execute([':id' => $id]);
$testimonial = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$testimonial) errorResponse('Testimonial not found.', 404);
successResponse(['testimonial' => $testimonial], 'Testimonial retrieved');
