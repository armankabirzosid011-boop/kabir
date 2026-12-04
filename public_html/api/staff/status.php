<?php
require_once __DIR__ . '/../database.php';
require_once __DIR__ . '/../helpers.php';
require_once __DIR__ . '/../auth/middleware.php';

handleCors();
requireMethod('POST');
$admin=requirePermission('staff.suspend');
requireCsrfToken();
$input=getJsonInput();$id=(int)($input['id']??0);$action=trim((string)($input['action']??''));$reason=trim((string)($input['reason']??''));
if($id<1||!in_array($action,['suspend','reactivate','deactivate'],true))errorResponse('Invalid staff status action.',422);
try{
$db=Database::getInstance();ensureUsersSchema($db);$db->beginTransaction();
$find=$db->prepare('SELECT id,email,full_name,role,registration_status,is_active FROM users WHERE id=:id FOR UPDATE');$find->execute([':id'=>$id]);$old=$find->fetch(PDO::FETCH_ASSOC);if(!$old)errorResponse('Staff account not found.',404);
if($old['role']==='admin')errorResponse('Administrator lifecycle changes must use administrator management.',403);
$status=$action==='suspend'?'suspended':($action==='deactivate'?'deactivated':'approved');$active=$action==='reactivate'?1:0;
$update=$db->prepare("UPDATE users SET registration_status=:status,is_active=:active,suspended_by=CASE WHEN :action_s='suspend' THEN :admin_id ELSE suspended_by END,suspended_at=CASE WHEN :action_s2='suspend' THEN NOW() ELSE suspended_at END,deactivated_by=CASE WHEN :action_d='deactivate' THEN :admin_id_d ELSE deactivated_by END,deactivated_at=CASE WHEN :action_d2='deactivate' THEN NOW() ELSE deactivated_at END,updated_at=NOW() WHERE id=:id");
$update->execute([':status'=>$status,':active'=>$active,':action_s'=>'suspend',':admin_id'=>(int)$admin['id'],':action_s2'=>'suspend',':action_d'=>'deactivate',':admin_id_d'=>(int)$admin['id'],':action_d2'=>'deactivate',':id'=>$id]);
if(!$active)$db->prepare('DELETE FROM user_sessions WHERE user_id=:id')->execute([':id'=>$id]);
logAudit((int)$admin['id'],null,'staff_'.$action,'user',$id,$old,['registration_status'=>$status,'is_active'=>(bool)$active,'reason'=>$reason]);
$db->commit();successResponse(['id'=>$id,'status'=>$status,'is_active'=>(bool)$active],'Staff status updated');
}catch(Throwable$e){if(isset($db)&&$db->inTransaction())$db->rollBack();error_log('Staff status update failed: '.$e->getMessage());errorResponse('Could not update staff status.',500);}
