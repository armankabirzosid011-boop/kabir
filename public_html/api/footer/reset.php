<?php
require_once __DIR__ . '/common.php';
handleCors();
requireMethod('POST');
$user=footerAdmin();
requireCsrfToken();
$defaults=[
'clinic_name_en'=>'Dr. Arman Kabir Care','clinic_name_bn'=>'ডা. আরমান কবির কেয়ার',
'description_en'=>'Consultation and patient care','description_bn'=>'চিকিৎসা পরামর্শ ও রোগীসেবা',
'logo_icon'=>'stethoscope','address_en'=>'Dhaka, Bangladesh','address_bn'=>'ঢাকা, বাংলাদেশ',
'phone'=>'+880-1751-959262','email'=>'dr.armankabir011@gmail.com',
'opening_hours_en'=>'Sat–Thu: 9 AM – 8 PM','opening_hours_bn'=>'শনি–বৃহস্পতিবার: সকাল ৯টা–রাত ৮টা',
'copyright_text_en'=>"Dr. Arman Kabir's Care. All rights reserved.",'copyright_text_bn'=>'ডা. আরমান কবির কেয়ার। সর্বস্বত্ব সংরক্ষিত।',
'copyright_year_mode'=>'automatic','privacy_title_en'=>'Privacy Policy','privacy_title_bn'=>'গোপনীয়তা নীতি',
'theme'=>'slate','is_published'=>0
];
try{$db=Database::getInstance();$db->beginTransaction();$row=$db->query('SELECT id FROM footer_config ORDER BY id DESC LIMIT 1')->fetch(PDO::FETCH_ASSOC);if(!$row){$stmt=$db->prepare('INSERT INTO footer_config () VALUES ()');$stmt->execute();$id=(int)$db->lastInsertId();}else{$id=(int)$row['id'];}$updates=[];$params=[':id'=>$id];foreach($defaults as$key=>$value){if($key==='is_published')continue;$updates[]=$key.'=:'.$key;$params[':'.$key]=$value;} $stmt=$db->prepare('UPDATE footer_config SET '.implode(',',$updates).',is_published=0,updated_by=:uid WHERE id=:id');$params[':uid']=footerAdminUserId($user);$stmt->execute($params);logAudit(footerAdminUserId($user),null,'reset','footer_config',$id,null,null);$db->commit();successResponse(['id'=>$id],'Footer reset to defaults');}
catch(Throwable $e){if(isset($db)&&$db->inTransaction())$db->rollBack();error_log('Footer reset error: '.$e->getMessage());errorResponse('Could not reset footer.',500);}
