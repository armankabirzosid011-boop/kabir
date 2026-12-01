<?php
require_once __DIR__ . '/common.php';
handleCors();
requireMethod('POST');
$user=doctorCvAdmin();
requireCsrfToken();
$doctorKey=doctorCvKey($_POST['doctor_key']??getParam('doctor_key'));
if(!isset($_FILES['pdf']))errorResponse('No PDF uploaded.',400);
$file=$_FILES['pdf'];
if($file['error']!==UPLOAD_ERR_OK)errorResponse('PDF upload failed.',400);
if($file['size']<1||$file['size']>10*1024*1024)errorResponse('PDF must be between 1 byte and 10 MB.',422);
$finfo=new finfo(FILEINFO_MIME_TYPE);$mime=$finfo->file($file['tmp_name']);
if($mime!== 'application/pdf')errorResponse('Only PDF files are allowed.',422);
$header=fopen($file['tmp_name'],'rb');$signature=fread($header,5);fclose($header);
if($signature!=='%PDF-')errorResponse('The uploaded file is not a valid PDF.',422);
$directory=__DIR__.'/../../assets/uploads/cv';
if(!is_dir($directory)&&!mkdir($directory,0755,true)&&!is_dir($directory))errorResponse('Could not create CV upload directory.',500);
$accessFile=$directory.'/.htaccess';
if(!is_file($accessFile)&&file_put_contents($accessFile,"Options -Indexes\n<FilesMatch \"(?i)\\.(php[0-9]?|phtml|phar|cgi|pl|py|sh)$\">\nRequire all denied\n</FilesMatch>\n",LOCK_EX)===false)errorResponse('Could not secure the CV upload directory.',500);
$filename=$doctorKey.'-'.bin2hex(random_bytes(16)).'.pdf';
$destination=$directory.'/'.$filename;
if(!move_uploaded_file($file['tmp_name'],$destination))errorResponse('Could not store PDF.',500);
$path='/assets/uploads/cv/'.$filename;
try{$db=Database::getInstance();$db->beginTransaction();$stmt=$db->prepare('SELECT id,pdf_path FROM doctor_cvs WHERE doctor_key=:doctor_key');$stmt->execute([':doctor_key'=>$doctorKey]);$cv=$stmt->fetch(PDO::FETCH_ASSOC);if(!$cv){$name=$doctorKey==='arman'?'Dr. Arman Kabir':($doctorKey==='samia'?'Dr. Samia Shikder':'');$insert=$db->prepare('INSERT INTO doctor_cvs(doctor_key,doctor_name_en,pdf_path,is_published,is_visible,display_order,created_by,updated_by) VALUES(:doctor_key,:name,:pdf_path,1,1,0,:user_id,:user_id)');$insert->execute([':doctor_key'=>$doctorKey,':name'=>$name,':pdf_path'=>$path,':user_id'=>(int)$user['id']]);$cvId=(int)$db->lastInsertId();}else{$cvId=(int)$cv['id'];$update=$db->prepare('UPDATE doctor_cvs SET pdf_path=:pdf_path,updated_by=:user_id WHERE id=:id');$update->execute([':pdf_path'=>$path,':user_id'=>(int)$user['id'],':id'=>$cvId]);}logAudit((int)$user['id'],null,'upload','doctor_cv_pdf',$cvId,null,['pdf_path'=>$path]);$db->commit();if(!empty($cv['pdf_path'])){$old=realpath(__DIR__.'/../../'.ltrim((string)$cv['pdf_path'],'/'));$root=realpath($directory);if($old&&$root&&str_starts_with($old,rtrim($root,'/').'/'))@unlink($old);}successResponse(['pdf_path'=>$path],'CV PDF uploaded');}catch(Throwable$e){if(isset($db)&&$db->inTransaction())$db->rollBack();@unlink($destination);error_log('Doctor CV PDF upload error: '.$e->getMessage());errorResponse('Could not save CV PDF.',500);}
