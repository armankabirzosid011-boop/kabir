<?php
require_once __DIR__ . '/../../../auth/middleware.php';
handleCors();
requireMethod('POST');
$admin=requireAdmin();
requireCsrfToken();
$input=getJsonInput();$roleId=(int)($input['role_id']??0);$permissionIds=$input['permission_ids']??[];
if($roleId<1||!is_array($permissionIds))errorResponse('Role and permission IDs are required.',422);
if(!hasPermission($admin,'manage_permissions'))errorResponse('You do not have permission to manage permissions.',403);
try{$db=Database::getInstance();$db->beginTransaction();
$role=$db->prepare('SELECT is_system,slug FROM admin_roles WHERE id=:id');$role->execute([':id'=>$roleId]);$roleRow=$role->fetch(PDO::FETCH_ASSOC);if(!$roleRow)errorResponse('Role not found.',404);
if(($roleRow['slug']??'')==='super_admin')errorResponse('The Super Admin role is protected.',409);
$db->prepare('DELETE FROM admin_role_permissions WHERE role_id=:role')->execute([':role'=>$roleId]);
$insert=$db->prepare('INSERT IGNORE INTO admin_role_permissions(role_id,permission_id) VALUES(:role,:permission)');
foreach(array_unique(array_map('intval',$permissionIds)) as$permissionId){if($permissionId<1)continue;$insert->execute([':role'=>$roleId,':permission'=>$permissionId]);}
logAudit((int)$admin['id'],null,'assign_role_permissions','admin_role',$roleId,null,['permission_ids'=>array_values(array_unique(array_map('intval',$permissionIds)))]);
$db->commit();successResponse(['role_id'=>$roleId],'Role permissions updated');
}catch(Throwable$e){if(isset($db)&&$db->inTransaction())$db->rollBack();error_log('Role permission assignment failed: '.$e->getMessage());errorResponse('Could not update role permissions.',500);}
