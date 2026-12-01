<?php
require_once __DIR__ . '/common.php';

handleCors();
requireMethod('POST');
$user = footerAdmin();
requireCsrfToken();
$input = getJsonInput();

$allowedThemes = ['slate', 'blue', 'navy'];
$theme = (string) ($input['theme'] ?? 'slate');
if (!in_array($theme, $allowedThemes, true)) errorResponse('Invalid footer theme.', 422);
$yearMode = (string) ($input['copyright_year_mode'] ?? 'automatic');
if (!in_array($yearMode, ['automatic', 'manual'], true)) errorResponse('Invalid copyright year mode.', 422);

$fields = [
  'clinic_name_en'=>footerSafeText($input['clinic_name_en'] ?? null,255) ?? 'Dr. Arman Kabir Care',
  'clinic_name_bn'=>footerSafeText($input['clinic_name_bn'] ?? null,255),
  'description_en'=>footerSafeText($input['description_en'] ?? null,2000),
  'description_bn'=>footerSafeText($input['description_bn'] ?? null,2000),
  'logo_icon'=>footerSafeText($input['logo_icon'] ?? 'stethoscope',20) ?? 'stethoscope',
  'organization_url'=>footerSafeUrl($input['organization_url'] ?? null),
  'address_en'=>footerSafeText($input['address_en'] ?? null,500),
  'address_bn'=>footerSafeText($input['address_bn'] ?? null,500),
  'phone'=>footerSafeText($input['phone'] ?? null,50),
  'whatsapp'=>footerSafeText($input['whatsapp'] ?? null,50),
  'email'=>footerSafeText($input['email'] ?? null,255),
  'maps_url'=>footerSafeUrl($input['maps_url'] ?? null),
  'directions_url'=>footerSafeUrl($input['directions_url'] ?? null),
  'opening_hours_en'=>footerSafeText($input['opening_hours_en'] ?? null,500),
  'opening_hours_bn'=>footerSafeText($input['opening_hours_bn'] ?? null,500),
  'holiday_notice_en'=>footerSafeText($input['holiday_notice_en'] ?? null,500),
  'holiday_notice_bn'=>footerSafeText($input['holiday_notice_bn'] ?? null,500),
  'copyright_text_en'=>footerSafeText($input['copyright_text_en'] ?? null,255),
  'copyright_text_bn'=>footerSafeText($input['copyright_text_bn'] ?? null,255),
  'copyright_year_mode'=>$yearMode,
  'copyright_year_manual'=>footerSafeText($input['copyright_year_manual'] ?? null,20),
  'privacy_title_en'=>footerSafeText($input['privacy_title_en'] ?? null,255) ?? 'Privacy Policy',
  'privacy_title_bn'=>footerSafeText($input['privacy_title_bn'] ?? null,255),
  'privacy_content_en'=>footerSafeText($input['privacy_content_en'] ?? null,10000),
  'privacy_content_bn'=>footerSafeText($input['privacy_content_bn'] ?? null,10000),
  'section_order'=>footerSafeText($input['section_order'] ?? 'clinic,contact,opening_hours,social,quick_links,copyright',500) ?? 'clinic,contact,opening_hours,social,quick_links,copyright',
  'theme'=>$theme,
];
foreach (['opening_hours_enabled','privacy_visible','show_clinic','show_contact','show_opening_hours','show_social','show_quick_links','show_copyright','show_privacy'] as $key) {
    $value = filter_var($input[$key] ?? true, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
    if ($value === null) errorResponse("Invalid {$key} value.", 422);
    $fields[$key] = $value ? 1 : 0;
}
$publish = filter_var($input['publish'] ?? false, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
if ($publish === null) errorResponse('Invalid publish flag.', 422);

if ($fields['email'] && !filter_var($fields['email'], FILTER_VALIDATE_EMAIL)) errorResponse('Invalid email address.', 422);
foreach (['phone','whatsapp'] as $key) {
    if ($fields[$key] && !preg_match('/^\+?[0-9][0-9 ()-]{5,49}$/', $fields[$key])) errorResponse("Invalid {$key} number.", 422);
}
foreach (['organization_url','maps_url','directions_url'] as $key) {
    $url = $fields[$key];
    if ($url && str_starts_with($url, '//')) errorResponse("Invalid {$key}.", 422);
}

try {
    $db = Database::getInstance();
    $db->beginTransaction();
    $row = $db->query('SELECT id,draft_json,published_json FROM footer_config ORDER BY id DESC LIMIT 1')->fetch(PDO::FETCH_ASSOC);
    $draftJson = json_encode(array_merge($fields, ['social_links'=>[], 'quick_links'=>[]]), JSON_UNESCAPED_UNICODE);
    if (!$row) {
        $stmt = $db->prepare('INSERT INTO footer_config (draft_json,created_by,updated_by) VALUES (:draft,:uid,:uid)');
        $stmt->execute([':draft'=>$draftJson,':uid'=>footerAdminUserId($user)]);
        $id=(int)$db->lastInsertId();
    } else {
        $id=(int)$row['id'];
        $stmt = $db->prepare('UPDATE footer_config SET draft_json=:draft,updated_by=:uid WHERE id=:id');
        $stmt->execute([':draft'=>$draftJson,':uid'=>footerAdminUserId($user),':id'=>$id]);
    }
    $updates=[];
    $params=[':id'=>$id];
    foreach ($fields as $key=>$value) { $updates[]=$key.'=:'.$key; $params[':'.$key]=$value; }
    $stmt=$db->prepare('UPDATE footer_config SET '.implode(',', $updates).',updated_by=:uid WHERE id=:id');
    $params[':uid']=footerAdminUserId($user);
    $stmt->execute($params);
    if ($publish) {
        $social=$db->query('SELECT stable_id AS id,platform,label,url,display_order,is_enabled FROM footer_social_links ORDER BY display_order ASC,id ASC')->fetchAll(PDO::FETCH_ASSOC);
        $quick=$db->query('SELECT stable_id AS id,label_en,label_bn,url,target,display_order,is_enabled FROM footer_quick_links ORDER BY display_order ASC,id ASC')->fetchAll(PDO::FETCH_ASSOC);
        $publishedJson=json_encode(array_merge($fields,['social_links'=>$social,'quick_links'=>$quick]),JSON_UNESCAPED_UNICODE);
        $stmt=$db->prepare('UPDATE footer_config SET is_published=1,published_json=:published WHERE id=:id');
        $stmt->execute([':published'=>$publishedJson,':id'=>$id]);
    }
    logAudit(footerAdminUserId($user),null,$publish?'publish':'update','footer_config',$id,null,['publish'=>$publish?'true':'false']);
    $db->commit();
    successResponse(['id'=>$id,'is_published'=>$publish?1:0],'Footer changes '.($publish?'published':'saved'));
} catch (Throwable $e) {
    if (isset($db)&&$db->inTransaction()) $db->rollBack();
    error_log('Footer save error: '.$e->getMessage());
    errorResponse('Could not save footer configuration.',500);
}
