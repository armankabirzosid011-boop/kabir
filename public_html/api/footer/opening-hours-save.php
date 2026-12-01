<?php
require_once __DIR__ . '/common.php';
handleCors();
requireMethod('POST');
$user=footerAdmin();
requireCsrfToken();
$input=getJsonInput();
$days=$input['days']??null;
if(!is_array($days)||count($days)!==7) errorResponse('Exactly seven opening-hour records are required.',422);
$allowed=['Sunday','Monday','Tuesday','Wednesday','Thursday','Friday','Saturday'];
$byName=[];
foreach($days as $day){if(!is_array($day)) errorResponse('Invalid opening-hours record.',422);$name=(string)($day['day_name']??'');$closed=filter_var($day['is_closed']??false,FILTER_VALIDATE_BOOLEAN,FILTER_NULL_ON_FAILURE);if(!in_array($name,$allowed,true)||$closed===null)errorResponse('Invalid opening-hours record.',422);$opens=$closed?null:footerSafeText($day['opens_at']??null,10);$closes=$closed?null:footerSafeText($day['closes_at']??null,10);if(!$closed&&((!$opens||!preg_match('/^\d{2}:\d{2}$/',$opens))||(!$closes||!preg_match('/^\d{2}:\d{2}$/',$closes))))errorResponse('Open and close times must use HH:MM format.',422);$byName[$name]=[$closed?(1):(0),$opens,$closes];}
try{$db=Database::getInstance();$db->beginTransaction();$order=0;$stmt=$db->prepare('INSERT INTO footer_opening_hours(day_name,opens_at,closes_at,is_closed,display_order) VALUES (:name,:opens,:closes,:closed,:order) ON DUPLICATE KEY UPDATE opens_at=:opens,closes_at=:closes,is_closed=:closed,display_order=:order');foreach($allowed as $name){$data=$byName[$name];$stmt->execute([':name'=>$name,':opens'=>$data[1],':closes'=>$data[2],':closed'=>$data[0],':order'=>$order++]);}logAudit(footerAdminUserId($user),null,'update','footer_opening_hours',null,null,['days'=>count($byName)]);$db->commit();successResponse(['days'=>count($byName)],'Opening hours saved');}
catch(Throwable $e){if(isset($db)&&$db->inTransaction())$db->rollBack();error_log('Footer opening hours error: '.$e->getMessage());errorResponse('Could not save opening hours.',500);}
