<?php
require_once __DIR__ . '/common.php';
handleCors();
requireMethod('POST');
$user=doctorCvAdmin();
requireCsrfToken();
$input=getJsonInput();
$doctorKey=doctorCvKey($input['doctor_key']??null);
try{$db=Database::getInstance();$db->beginTransaction();$stmt=$db->prepare('SELECT id,pdf_path FROM doctor_cvs WHERE doctor_key=:doctor_key');$stmt->execute([':doctor_key'=>$doctorKey]);$cv=$stmt->fetch(PDO::FETCH_ASSOC);if(!$cv)errorResponse('Doctor CV not found.',404);$delete=$db->prepare('DELETE FROM doctor_cvs WHERE id=:id');$delete->execute([':id'=>$cv['id']]);logAudit((int)$user['id'],null,'delete','doctor_cv',(int)$cv['id'],$cv,null);$db->commit();if(!empty($cv['pdf_path'])){$file=realpath(__DIR__.'/../../'.ltrim((string)$cv['pdf_path'],'/'));$root=realpath(__DIR__.'/../../assets/uploads/cv');if($file&&$root&&str_starts_with($file,rtrim($root,'/').'/'))@unlink($file);}successResponse(['doctor_key'=>$doctorKey],'Doctor CV deleted');}catch(Throwable$e){if(isset($db)&&$db->inTransaction())$db->rollBack();error_log('Doctor CV delete error: '.$e->getMessage());errorResponse('Could not delete doctor CV.',500);}
