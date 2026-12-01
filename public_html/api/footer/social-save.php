<?php
require_once __DIR__ . '/common.php';
handleCors();
requireMethod('POST');
$user=footerAdmin();
requireCsrfToken();
$input=getJsonInput();
$platforms=['facebook','youtube','instagram','linkedin','x','tiktok','whatsapp','custom'];
$platform=(string)($input['platform']??'custom');
$label=footerSafeText($input['label']??null,255);
$url=footerSafeUrl($input['url']??null,false);
$order=filter_var($input['display_order']??0,FILTER_VALIDATE_INT);
$enabled=filter_var($input['is_enabled']??true,FILTER_VALIDATE_BOOLEAN,FILTER_NULL_ON_FAILURE);
if (!in_array($platform,$platforms,true)||$label===null||$url===null||$order===false||$order<0||$enabled===null) errorResponse('Invalid social link data.',422);
$stable=footerStableId($input['stable_id']??$input['id']??null);
try {
 $db=Database::getInstance();
 $stmt=$db->prepare('INSERT INTO footer_social_links (stable_id,platform,label,url,display_order,is_enabled) VALUES (:stable,:platform,:label,:url,:order,:enabled) ON DUPLICATE KEY UPDATE platform=:platform,label=:label,url=:url,display_order=:order,is_enabled=:enabled');
 $stmt->execute([':stable'=>$stable,':platform'=>$platform,':label'=>$label,':url'=>$url,':order'=>$order,':enabled'=>$enabled?1:0]);
 logAudit(footerAdminUserId($user),null,'save','footer_social_link',null,null,['stable_id'=>$stable,'platform'=>$platform,'label'=>$label]);
 successResponse(['stable_id'=>$stable],'Social link saved');
} catch(Throwable $e){error_log('Footer social save error: '.$e->getMessage());errorResponse('Could not save social link.',500);}
