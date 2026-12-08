<?php
require_once __DIR__ . '/common.php';
handleCors();
requireMethod('POST');
$admin = doctorProfileAdmin();
doctorProfileRequire($admin, 'publish_doctor_profiles');
requireCsrfToken();
$input = getJsonInput();
$id = (int) ($input['id'] ?? 0);
$action = trim((string) ($input['action'] ?? ''));
if ($id < 1 || !in_array($action, ['publish','unpublish','suspend','unsuspend','archive','restore','trash'], true)) errorResponse('Invalid doctor profile action.', 422);
try {
    $db = Database::getInstance();
    $db->beginTransaction();
    $find = $db->prepare('SELECT * FROM doctor_profiles WHERE id=:id FOR UPDATE');
    $find->execute([':id' => $id]);
    $old = $find->fetch(PDO::FETCH_ASSOC);
    if (!$old) errorResponse('Doctor profile not found.', 404);
    $status = $old['status'];
    $archivedAt = $old['archived_at'];
    $publishedAt = $old['published_at'];
    $deletedAt = $old['deleted_at'];
    $suspendedAt = $old['suspended_at'] ?? null;
    $suspendedBy = $old['suspended_by'] ?? null;
    if ($action === 'publish') { $status = 'published'; $publishedAt = date('Y-m-d H:i:s'); $archivedAt = null; $deletedAt = null; }
    if ($action === 'unpublish') { $status = 'unpublished'; }
    if ($action === 'suspend') { $status = 'unpublished'; $suspendedAt = date('Y-m-d H:i:s'); $suspendedBy = (int) $admin['id']; }
    if ($action === 'unsuspend') { $status = 'unpublished'; $suspendedAt = null; $suspendedBy = null; }
    if ($action === 'archive') { $status = 'archived'; $archivedAt = date('Y-m-d H:i:s'); }
    if ($action === 'restore') { $status = 'unpublished'; $archivedAt = null; $deletedAt = null; }
    if ($action === 'trash') { $status = 'trashed'; $deletedAt = date('Y-m-d H:i:s'); }
    $update = $db->prepare('UPDATE doctor_profiles SET status=:status,archived_at=:archived_at,published_at=:published_at,deleted_at=:deleted_at,suspended_at=:suspended_at,suspended_by=:suspended_by,updated_by=:user_id WHERE id=:id');
    $update->execute([':status'=>$status,':archived_at'=>$archivedAt,':published_at'=>$publishedAt,':deleted_at'=>$deletedAt,':suspended_at'=>$suspendedAt,':suspended_by'=>$suspendedBy,':user_id'=>(int)$admin['id'],':id'=>$id]);
    logAudit((int)$admin['id'], null, 'doctor_profile_status', 'doctor_profile', $id, $old, ['status'=>$status]);
    $db->commit();
    successResponse(['id'=>$id,'status'=>$status], 'Doctor profile status updated');
} catch (Throwable $e) {
    if (isset($db) && $db->inTransaction()) $db->rollBack();
    error_log('Doctor profile status failed: ' . $e->getMessage());
    errorResponse('Could not update doctor profile.', 500);
}
