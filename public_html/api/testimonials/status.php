<?php
require_once __DIR__ . '/common.php';
handleCors();
requireMethod('POST');
$admin = testimonialAdmin();
requireCsrfToken();
$input = getJsonInput();
$id = (int) ($input['id'] ?? 0);
$action = (string) ($input['action'] ?? '');
if ($id < 1) errorResponse('A valid testimonial ID is required.', 422);
$permissionMap = [
    'submit_review' => 'edit_testimonials',
    'approve' => 'review_testimonials',
    'publish' => 'publish_testimonials',
    'reject' => 'review_testimonials',
    'unpublish' => 'publish_testimonials',
    'withdraw_consent' => 'edit_testimonials',
    'archive' => 'archive_testimonials',
    'trash' => 'delete_testimonials',
];
if (!isset($permissionMap[$action])) errorResponse('Invalid testimonial action.', 422);
testimonialRequirePermission($admin, $permissionMap[$action]);

try {
    $db = Database::getInstance();
    $db->beginTransaction();
    $find = $db->prepare('SELECT * FROM testimonials WHERE id=:id FOR UPDATE');
    $find->execute([':id' => $id]);
    $old = $find->fetch(PDO::FETCH_ASSOC);
    if (!$old || $old['deleted_at'] !== null) errorResponse('Testimonial not found.', 404);
    $status = $old['status'];
    $isPublished = (int) $old['is_published'];
    $archivedAt = $old['archived_at'];
    $rejectionReason = $old['rejection_reason'];
    $publishedAt = $old['published_at'];
    $publishedBy = $old['published_by'];
    $approvedBy = $old['approved_by'] ?? null;
    $approvedAt = $old['approved_at'] ?? null;

    if ($action === 'submit_review') $status = 'pending';
    if ($action === 'approve') {
        $status = 'pending';
        if ($old['consent_status'] !== 'granted') errorResponse('Consent must be granted before approval.', 409);
        $approvedBy = (int) $admin['id'];
        $approvedAt = date('Y-m-d H:i:s');
    }
    if ($action === 'publish') {
        if ($old['consent_status'] !== 'granted') errorResponse('Consent must be granted before publication.', 409);
        $status = 'published';
        $isPublished = 1;
        $publishedAt = date('Y-m-d H:i:s');
        $publishedBy = (int) $admin['id'];
    }
    if ($action === 'reject') {
        $status = 'rejected';
        $isPublished = 0;
        $rejectionReason = testimonialText((string) ($input['reason'] ?? ''), 2000);
        if ($rejectionReason === '') errorResponse('A rejection reason is required.', 422);
    }
    if ($action === 'unpublish') {
        $status = 'draft';
        $isPublished = 0;
        $publishedAt = null;
    }
    if ($action === 'archive') {
        $status = 'archived';
        $isPublished = 0;
        $archivedAt = date('Y-m-d H:i:s');
    }
    if ($action === 'trash') {
        $status = 'trashed';
        $isPublished = 0;
        $stmt = $db->prepare('UPDATE testimonials SET status=:status,is_published=0,deleted_at=NOW(),updated_by=:user_id WHERE id=:id');
        $stmt->execute([':status' => $status, ':user_id' => (int) $admin['id'], ':id' => $id]);
    } elseif ($action === 'withdraw_consent') {
        $stmt = $db->prepare(
            'UPDATE testimonials SET consent_status=\'withdrawn\', is_published=0, status=CASE WHEN status=\'published\' THEN \'draft\' ELSE status END, updated_by=:user_id WHERE id=:id'
        );
        $stmt->execute([':user_id' => (int) $admin['id'], ':id' => $id]);
        $status = $old['status'] === 'published' ? 'draft' : $old['status'];
    } else {
        $stmt = $db->prepare(
            'UPDATE testimonials SET status=:status,is_published=:is_published,archived_at=:archived_at,
             published_at=:published_at,published_by=:published_by,rejection_reason=:rejection_reason,updated_by=:user_id
             ,approved_by=:approved_by,approved_at=:approved_at
             WHERE id=:id'
        );
        $stmt->execute([
            ':status' => $status, ':is_published' => $isPublished,
            ':archived_at' => $archivedAt, ':published_at' => $publishedAt,
            ':published_by' => $publishedBy, ':rejection_reason' => $rejectionReason,
            ':approved_by' => $approvedBy, ':approved_at' => $approvedAt,
            ':user_id' => (int) $admin['id'], ':id' => $id,
        ]);
    }
    $db->prepare(
        "INSERT INTO testimonial_status_history (testimonial_id, old_status, new_status, reason, changed_by)
         VALUES (:id,:old_status,:new_status,:reason,:user_id)"
    )->execute([
        ':id' => $id, ':old_status' => $old['status'], ':new_status' => $status,
        ':reason' => trim((string) ($input['reason'] ?? '')), ':user_id' => (int) $admin['id'],
    ]);
    testimonialAudit($db, $id, $admin, 'testimonial_' . $action, ['status' => $old['status']], ['status' => $status]);
    $db->commit();
    successResponse(['id' => $id, 'status' => $status], 'Testimonial status updated');
} catch (Throwable $e) {
    if (isset($db) && $db->inTransaction()) $db->rollBack();
    error_log('Testimonial status update failed: ' . $e->getMessage());
    errorResponse($e instanceof RuntimeException ? $e->getMessage() : 'Could not update testimonial status.', 500);
}
