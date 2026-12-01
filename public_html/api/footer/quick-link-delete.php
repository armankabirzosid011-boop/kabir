<?php
require_once __DIR__ . '/common.php';
handleCors();
requireMethod('POST');
$user=footerAdmin();
requireCsrfToken();
$input=getJsonInput();
$stable=footerStableId($input['stable_id']??$input['id']??null);
if(!preg_match('/^[a-f0-9-]{36}$/i',$stable)) errorResponse('Invalid quick link ID.',422);
try{$db=Database::getInstance();$stmt=$db->prepare('DELETE FROM footer_quick_links WHERE stable_id=:stable');$stmt->execute([':stable'=>$stable]);logAudit(footerAdminUserId($user),null,'delete','footer_quick_link',null,['stable_id'=>$stable],null);successResponse(['stable_id'=>$stable],'Quick link deleted');}
catch(Throwable $e){error_log('Footer quick delete error: '.$e->getMessage());errorResponse('Could not delete quick link.',500);}
