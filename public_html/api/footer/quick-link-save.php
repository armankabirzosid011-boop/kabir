<?php
require_once __DIR__ . '/common.php';
handleCors();
requireMethod('POST');
$user=footerAdmin();
requireCsrfToken();
$input=getJsonInput();
$labelEn=footerSafeText($input['label_en']??null,255);
$labelBn=footerSafeText($input['label_bn']??null,255);
$url=footerSafeUrl($input['url']??null,true);
$target=(string)($input['target']??'_self');
$order=filter_var($input['display_order']??0,FILTER_VALIDATE_INT);
$enabled=filter_var($input['is_enabled']??true,FILTER_VALIDATE_BOOLEAN,FILTER_NULL_ON_FAILURE);
if($labelEn===null||$url===null||!in_array($target,['_self','_blank'],true)||$order===false||$order<0||$enabled===null) errorResponse('Invalid quick link data.',422);
$stable=footerStableId($input['stable_id']??$input['id']??null);
try{$db=Database::getInstance();$stmt=$db->prepare('INSERT INTO footer_quick_links (stable_id,label_en,label_bn,url,target,display_order,is_enabled) VALUES (:stable,:label_en,:label_bn,:url,:target,:order,:enabled) ON DUPLICATE KEY UPDATE label_en=:label_en,label_bn=:label_bn,url=:url,target=:target,display_order=:order,is_enabled=:enabled');$stmt->execute([':stable'=>$stable,':label_en'=>$labelEn,':label_bn'=>$labelBn,':url'=>$url,':target'=>$target,':order'=>$order,':enabled'=>$enabled?1:0]);logAudit(footerAdminUserId($user),null,'save','footer_quick_link',null,null,['stable_id'=>$stable,'label_en'=>$labelEn]);successResponse(['stable_id'=>$stable],'Quick link saved');}
catch(Throwable $e){error_log('Footer quick save error: '.$e->getMessage());errorResponse('Could not save quick link.',500);}
