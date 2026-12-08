<?php
require_once __DIR__ . '/common.php';
require_once __DIR__ . '/../doctor_identity.php';
handleCors();
requireMethod('POST');
$user=doctorCvAdmin();
requireCsrfToken();
$doctorKey=doctorCvKey($_POST['doctor_key']??getParam('doctor_key'));
$rawProfileId=$_POST['doctor_profile_id']??$_POST['doctor_id']??getParam('doctor_profile_id',getParam('doctor_id',''));
$doctorProfileId=$rawProfileId===''||$rawProfileId===null?null:(int)$rawProfileId;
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
try{
    $db=Database::getInstance();
    $doctorProfileIdColumn=doctorIdentityTableColumnExists($db,'doctor_cvs','doctor_profile_id');
    $resolvedDoctorProfileId=null;
    if($doctorProfileId!==null){
        $profile=$db->prepare('SELECT id,doctor_key FROM doctor_profiles WHERE id=:id AND deleted_at IS NULL LIMIT 1');
        $profile->execute([':id'=>$doctorProfileId]);
        $profileRow=$profile->fetch(PDO::FETCH_ASSOC);
        if(!$profileRow)errorResponse('Doctor profile not found.',404);
        if(!empty($profileRow['doctor_key'])&&$profileRow['doctor_key']!==$doctorKey)errorResponse('Doctor profile ID and doctor key do not match.',409);
        $resolvedDoctorProfileId=(int)$profileRow['id'];
    }
    $db->beginTransaction();
    $cvSelect=$doctorProfileIdColumn
        ? 'SELECT id,pdf_path,doctor_profile_id FROM doctor_cvs WHERE doctor_key=:doctor_key'
        : 'SELECT id,pdf_path FROM doctor_cvs WHERE doctor_key=:doctor_key';
    $stmt=$db->prepare($cvSelect);
    $stmt->execute([':doctor_key'=>$doctorKey]);
    $cv=$stmt->fetch(PDO::FETCH_ASSOC);
    if(!$cv){
        $name=$doctorKey==='arman'?'Dr. Arman Kabir':($doctorKey==='samia'?'Dr. Samia Shikder':'');
        if($doctorProfileIdColumn){
            $insert=$db->prepare('INSERT INTO doctor_cvs(doctor_key,doctor_profile_id,doctor_name_en,pdf_path,is_published,is_visible,display_order,created_by,updated_by) VALUES(:doctor_key,:doctor_profile_id,:name,:pdf_path,1,1,0,:user_id,:user_id)');
            $insert->execute([':doctor_key'=>$doctorKey,':doctor_profile_id'=>$resolvedDoctorProfileId,':name'=>$name,':pdf_path'=>$path,':user_id'=>(int)$user['id']]);
        }else{
            $insert=$db->prepare('INSERT INTO doctor_cvs(doctor_key,doctor_name_en,pdf_path,is_published,is_visible,display_order,created_by,updated_by) VALUES(:doctor_key,:name,:pdf_path,1,1,0,:user_id,:user_id)');
            $insert->execute([':doctor_key'=>$doctorKey,':name'=>$name,':pdf_path'=>$path,':user_id'=>(int)$user['id']]);
        }
        $cvId=(int)$db->lastInsertId();
    }else{
        $cvId=(int)$cv['id'];
        if($doctorProfileIdColumn){
            $existingProfileId=isset($cv['doctor_profile_id'])&&(int)$cv['doctor_profile_id']>0?(int)$cv['doctor_profile_id']:null;
            $updateProfileId=$resolvedDoctorProfileId!==null?$resolvedDoctorProfileId:$existingProfileId;
            $update=$db->prepare('UPDATE doctor_cvs SET doctor_profile_id=:doctor_profile_id,pdf_path=:pdf_path,updated_by=:user_id WHERE id=:id');
            $update->execute([':doctor_profile_id'=>$updateProfileId,':pdf_path'=>$path,':user_id'=>(int)$user['id'],':id'=>$cvId]);
        }else{
            $update=$db->prepare('UPDATE doctor_cvs SET pdf_path=:pdf_path,updated_by=:user_id WHERE id=:id');
            $update->execute([':pdf_path'=>$path,':user_id'=>(int)$user['id'],':id'=>$cvId]);
        }
    }
    logAudit((int)$user['id'],null,'upload','doctor_cv_pdf',$cvId,null,['pdf_path'=>$path,'doctor_profile_id'=>$resolvedDoctorProfileId]);
    $db->commit();
    if(!empty($cv['pdf_path'])){$old=realpath(__DIR__.'/../../'.ltrim((string)$cv['pdf_path'],'/'));$root=realpath($directory);if($old&&$root&&str_starts_with($old,rtrim($root,'/').'/'))@unlink($old);}
    successResponse(['doctor_id'=>$resolvedDoctorProfileId,'doctor_profile_id'=>$resolvedDoctorProfileId,'pdf_path'=>$path],'CV PDF uploaded');
}catch(Throwable$e){if(isset($db)&&$db->inTransaction())$db->rollBack();@unlink($destination);error_log('Doctor CV PDF upload error: '.$e->getMessage());errorResponse("Could not save CV PDF.",500);}
