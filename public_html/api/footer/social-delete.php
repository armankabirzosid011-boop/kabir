<?php
require_once __DIR__ . '/common.php';
handleCors();
requireMethod('POST');
$user=footerAdmin();
requireCsrfToken();
$input=getJsonInput();
$stable=footerStableId($input['stable_id']??$input['id']??null);
if (!is_string($stable)||!preg_match('/^[a-f0-9-]{36}$/i',$stable)) errorResponse('Invalid social link ID.',422);
try {$db=Database::getInstance();$stmt=$db->prepare('DELETE FROM footer_social_links WHERE stable_id=:stable');$stmt->execute([':stable'=>$stable]);logAudit(footerAdminUserId($user),null,'delete','footer_social_link',null,['stable_id'=>$stable],null);successResponse(['stable_id'=>$stable],'Social link deleted');}
catch(Throwable $e){error_log('Footer social delete error: '.$e->getMessage());errorResponse('Could not delete social link.',500);}
