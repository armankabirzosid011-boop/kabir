<?php
require_once __DIR__ . '/common.php';
handleCors();
requireMethod('POST');
$user=footerAdmin();
requireCsrfToken();
try{
$db=Database::getInstance();
$db->beginTransaction();
$sql=file_get_contents(__DIR__.'/schema.sql');
if(!is_string($sql)||trim($sql)==='') errorResponse('Footer migration SQL could not be loaded.',500);
$db->exec($sql);
$legacy=null;
$stmt=$db->prepare("SELECT setting_value FROM site_settings WHERE setting_key='footerSection' LIMIT 1");
$stmt->execute();
$value=$stmt->fetchColumn();
if(is_string($value)&&$value!==''){$decoded=json_decode($value,true);if(is_array($decoded))$legacy=$decoded;}
$row=$db->query('SELECT id FROM footer_config ORDER BY id DESC LIMIT 1')->fetch(PDO::FETCH_ASSOC);
$defaults=[
'clinic_name_en'=>'Dr. Arman Kabir Care','clinic_name_bn'=>'ডা. আরমান কবির কেয়ার',
'description_en'=>'Consultation and patient care','description_bn'=>'চিকিৎসা পরামর্শ ও রোগীসেবা',
'address_en'=>$legacy['addressEn']??'Dhaka, Bangladesh','address_bn'=>$legacy['addressBn']??'ঢাকা, বাংলাদেশ',
'phone'=>$legacy['phone']??'+880-1751-959262','email'=>$legacy['email']??'dr.armankabir011@gmail.com',
'opening_hours_en'=>$legacy['openingHours']??'Sat–Thu: 9 AM – 8 PM','opening_hours_bn'=>$legacy['openingHoursBn']??null,
'copyright_text_en'=>$legacy['copyrightText']??"Dr. Arman Kabir's Care. All rights reserved.",
'copyright_text_bn'=>$legacy['copyrightTextBn']??null,'copyright_year_mode'=>'automatic',
'privacy_title_en'=>'Privacy Policy','privacy_title_bn'=>'গোপনীয়তা নীতি',
'privacy_content_en'=>"We collect patient information solely for medical care purposes.\nData is stored securely and never shared with third parties without consent.",
'privacy_content_bn'=>null,'theme'=>'slate','is_published'=>1,'logo_icon'=>'stethoscope'
];
if(!$row){$columns=array_keys($defaults);$placeholders=array_map(fn($key)=>':'.$key,$columns);$stmt=$db->prepare('INSERT INTO footer_config ('.implode(',',$columns).',created_by,updated_by) VALUES ('.implode(',',$placeholders).',:uid,:uid)');$params=[':uid'=>footerAdminUserId($user)];foreach($defaults as$key=>$value)$params[':'.$key]=$value;$stmt->execute($params);$id=(int)$db->lastInsertId();}else{$id=(int)$row['id'];$updates=[];$params=[':id'=>$id];foreach($defaults as$key=>$value){$updates[]=$key.'=:'.$key;$params[':'.$key]=$value;} $params[':uid']=footerAdminUserId($user);$stmt=$db->prepare('UPDATE footer_config SET '.implode(',',$updates).',is_published=1,updated_by=:uid WHERE id=:id');$stmt->execute($params);}
if(is_array($legacy['socialLinks']??null)){foreach($legacy['socialLinks'] as$order=>$link){if(!is_array($link))continue;$platform=strtolower((string)($link['platform']??$link['icon']??'custom'));if(strlen($platform)>40)$platform='custom';$url=filter_var($link['url']??null,FILTER_VALIDATE_URL);if(!$url)continue;$label=trim((string)($link['label']??'Social'));$stable=sprintf('10000000-0000-4000-8000-%012d',$order+1);$stmt=$db->prepare('INSERT INTO footer_social_links(stable_id,platform,label,url,display_order,is_enabled) VALUES(:stable,:platform,:label,:url,:order,1) ON DUPLICATE KEY UPDATE platform=:platform,label=:label,url=:url,display_order=:order,is_enabled=1');$stmt->execute([':stable'=>$stable,':platform'=>$platform,':label'=>$label,':url'=>$url,':order'=>$order]);}}
if((int)$db->query('SELECT COUNT(*) FROM footer_quick_links')->fetchColumn()===0){$quick=[['20000000-0000-4000-8000-000000000001','Book Appointment','অ্যাপয়েন্টমেন্ট নিন','#booking-section','_self'],['20000000-0000-4000-8000-000000000002','Emergency WhatsApp','জরুরি হোয়াটসঅ্যাপ','__emergency_whatsapp','_self'],['20000000-0000-4000-8000-000000000003','Doctor Profiles','ডাক্তারের পরিচিতি','#doctors-section','_self'],['20000000-0000-4000-8000-000000000004','Classrooms','শ্রেণীকক্ষ','#classrooms-section','_self'],['20000000-0000-4000-8000-000000000005','Staff Login / Sign Up','স্টাফ লগইন / সাইন আপ','__staff_login','_self'],['20000000-0000-4000-8000-000000000006','Admin Login','অ্যাডমিন লগইন','__admin_login','_self']];$stmt=$db->prepare('INSERT INTO footer_quick_links(stable_id,label_en,label_bn,url,target,display_order,is_enabled) VALUES(:stable,:en,:bn,:url,:target,:order,1)');foreach($quick as$order=>$link)$stmt->execute([':stable'=>$link[0],':en'=>$link[1],':bn'=>$link[2],':url'=>$link[3],':target'=>$link[4],':order'=>$order]);}
if((int)$db->query('SELECT COUNT(*) FROM footer_opening_hours')->fetchColumn()===0){$days=['Sunday','Monday','Tuesday','Wednesday','Thursday','Friday','Saturday'];$stmt=$db->prepare('INSERT INTO footer_opening_hours(day_name,opens_at,closes_at,is_closed,display_order) VALUES(:name,:opens,:closes,:closed,:order)');foreach($days as$order=>$name)$stmt->execute([':name'=>$name,':opens'=>'09:00:00',':closes'=>'20:00:00',':closed'=>$name==='Friday'?1:0,':order'=>$order]);}
$publishedJson=json_encode($defaults,JSON_UNESCAPED_UNICODE);$stmt=$db->prepare('UPDATE footer_config SET published_json=:published WHERE id=:id');$stmt->execute([':published'=>$publishedJson,':id'=>$id]);
logAudit(footerAdminUserId($user),null,'migrate','footer_config',$id,null,['legacy_footer_preserved'=>is_array($legacy)]);
$db->commit();successResponse(['id'=>$id,'legacy_footer_found'=>is_array($legacy)],'Footer migration completed');
}catch(Throwable$e){if(isset($db)&&$db->inTransaction())$db->rollBack();error_log('Footer migrate error: '.$e->getMessage());errorResponse('Could not migrate footer data.',500);}
