<?php
require_once __DIR__ . '/../../../auth/middleware.php';
handleCors();
requireMethod('POST');
$admin=requireAdmin();
requireCsrfToken();
$accountId=(int)(getJsonInput()['id']??0);
if($accountId<1)errorResponse('Administrator ID is required.',422);
if(!hasPermission($admin,'manage_sessions'))errorResponse('You do not have permission to revoke sessions.',403);
try{$db=Database::getInstance();$stmt=$db->prepare('DELETE FROM admin_sessions WHERE admin_id=:id');$stmt->execute([':id'=>$accountId]);logAudit((int)$admin['id'],null,'revoke_admin_sessions','admin',$accountId,null,['revoked_sessions'=>$stmt->rowCount()]);successResponse(['revoked'=>$stmt->rowCount()],'Administrator sessions revoked');
}catch(Throwable$e){error_log('Admin session revoke failed: '.$e->getMessage());errorResponse('Could not revoke administrator sessions.',500);}
