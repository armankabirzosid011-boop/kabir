<?php
require_once __DIR__ . '/../../../auth/middleware.php';
handleCors();
requireMethod('POST');
$admin=requireAdmin();
requireCsrfToken();
$input=getJsonInput();$accountId=(int)($input['account_id']??0);$roleSlug=trim((string)($input['role_slug']??''));
if($accountId<1||$roleSlug==='')errorResponse('Administrator and role are required.',422);
if(!hasPermission($admin,'manage_roles'))errorResponse('You do not have permission to assign roles.',403);
if($roleSlug==='super_admin')errorResponse('Super Admin assignment requires a separate privileged bootstrap process.',403);
try{$db=Database::getInstance();$db->beginTransaction();
$role=$db->prepare('SELECT id FROM admin_roles WHERE slug=:slug');$role->execute([':slug'=>$roleSlug]);$roleId=(int)$role->fetchColumn();if(!$roleId)errorResponse('Role not found.',404);
$db->prepare('DELETE FROM admin_account_roles WHERE account_type=\'admin_account\' AND account_id=:account')->execute([':account'=>$accountId]);
$db->prepare('INSERT IGNORE INTO admin_account_roles(account_type,account_id,role_id,created_by) VALUES(\'admin_account\',:account,:role,:created_by)')
->execute([':account'=>$accountId,':role'=>$roleId,':created_by'=>(int)$admin['id']]);
logAudit((int)$admin['id'],null,'assign_admin_role','admin',$accountId,null,['role_slug'=>$roleSlug]);
$db->commit();successResponse(['account_id'=>$accountId,'role_slug'=>$roleSlug],'Administrator role assigned');
}catch(Throwable$e){if(isset($db)&&$db->inTransaction())$db->rollBack();error_log('Admin role assignment failed: '.$e->getMessage());errorResponse('Could not assign administrator role.',500);}
