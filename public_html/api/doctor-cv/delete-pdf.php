<?php
require_once __DIR__ . '/common.php';
handleCors();
requireMethod('POST');
$user=doctorCvAdmin();
requireCsrfToken();
$input=getJsonInput();
$doctorKey=doctorCvKey($input['doctor_key']??null);
try{$db=Database::getInstance();$db->beginTransaction();$stmt=$db->prepare('SELECT id,pdf_path FROM doctor_cvs WHERE doctor_key=:doctor_key');$stmt->execute([':doctor_key'=>$doctorKey]);$cv=$stmt->fetch(PDO::FETCH_ASSOC);if(!$cv)errorResponse('Doctor CV not found.',404);$old=$cv['pdf_path'];$update=$db->prepare('UPDATE doctor_cvs SET pdf_path=NULL,updated_by=:user_id WHERE id=:id');$update->execute([':user_id'=>(int)$user['id'],':id'=>$cv['id']]);logAudit((int)$user['id'],null,'delete','doctor_cv_pdf',(int)$cv['id'],$old,null);$db->commit();if(!empty($old)){ $file=realpath(__DIR__.'/../../'.ltrim((string)$old,'/'));$root=realpath(__DIR__.'/../../assets/uploads/cv');if($file&&$root&&str_starts_with($file,rtrim($root,'/').'/'))@unlink($file);}successResponse(['doctor_key'=>$doctorKey],'CV PDF deleted');}catch(Throwable$e){if(isset($db)&&$db->inTransaction())$db->rollBack();error_log('Doctor CV PDF delete error: '.$e->getMessage());errorResponse('Could not delete CV PDF.',500);}
