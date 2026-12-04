<?php
require_once __DIR__ . '/../../auth/middleware.php';
handleCors();
requireMethod('GET');
$admin=requireAdmin();
$db=Database::getInstance();
$roles=$db->query("SELECT r.*,COUNT(ar.account_id) AS assigned_accounts FROM admin_roles r LEFT JOIN admin_account_roles ar ON ar.role_id=r.id GROUP BY r.id ORDER BY r.is_system DESC,r.name ASC")->fetchAll(PDO::FETCH_ASSOC);
$permissions=$db->query("SELECT id,key_name,module_name,description FROM admin_permissions WHERE is_active=1 ORDER BY module_name,key_name")->fetchAll(PDO::FETCH_ASSOC);
successResponse(['roles'=>$roles,'permissions'=>$permissions],'Admin roles retrieved');
