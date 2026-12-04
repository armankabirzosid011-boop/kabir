<?php
require_once __DIR__ . '/../../auth/middleware.php';
handleCors();
requireMethod('GET');
$admin=requireAdmin();
if(!hasPermission($admin,'view_audit_logs'))errorResponse('You do not have permission to view audit logs.',403);
$db=Database::getInstance();
$page=max(1,(int)getParam('page',1));$limit=min(100,max(1,(int)getParam('limit',24)));$offset=($page-1)*$limit;
$count=$db->query("SELECT COUNT(*) FROM audit_logs")->fetchColumn();
$stmt=$db->prepare("SELECT * FROM audit_logs ORDER BY created_at DESC LIMIT :limit OFFSET :offset");$stmt->bindValue(':limit',$limit,PDO::PARAM_INT);$stmt->bindValue(':offset',$offset,PDO::PARAM_INT);$stmt->execute();
paginatedResponse($stmt->fetchAll(PDO::FETCH_ASSOC),(int)$count,$page,$limit);
