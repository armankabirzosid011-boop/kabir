<?php
require_once __DIR__ . '/common.php';
handleCors();
requireMethod('POST');
$admin = doctorProfileAdmin();
doctorProfileRequire($admin, 'create_doctor_profiles');
requireCsrfToken();
$input = getJsonInput();
$profiles = $input['profiles'] ?? [
    ['doctor_key'=>'arman','slug'=>'dr-arman-kabir','name'=>'Dr. Arman Kabir','designation'=>'Dr.','specialty'=>'General Surgery','short_qualifications'=>'MBBS (D.U.)','workplace'=>'Dr. Sirajul Islam Medical College Hospital','chamber_name'=>'University Dental College & Hospital'],
    ['doctor_key'=>'samia','slug'=>'dr-samia-shikder','name'=>'Dr. Samia Shikder','designation'=>'Dr.','specialty'=>'Gynae & Obs, Reproductive Endocrinology and Infertility','short_qualifications'=>'MBBS (DU), FCPS Part 2','workplace'=>'Dhaka Medical College','chamber_name'=>'Dhaka Medical College Hospital'],
];
if (!is_array($profiles)) errorResponse('Invalid legacy doctor profiles.',422);
try {
    $db = Database::getInstance();
    $db->beginTransaction();
    $insert = $db->prepare(
        "INSERT INTO doctor_profiles
            (slug,doctor_key,name,designation,specialty,short_qualifications,short_bio,photograph_url,
             workplace,chamber_name,chamber_address,status,homepage_visible,is_featured,display_order,created_by,updated_by)
         VALUES
            (:slug,:doctor_key,:name,:designation,:specialty,:qualifications,:bio,:photo,
             :workplace,:chamber_name,:chamber_address,'published',1,0,:display_order,:user_id,:user_id)
         ON DUPLICATE KEY UPDATE name=VALUES(name),designation=VALUES(designation),specialty=VALUES(specialty),
             updated_at=CURRENT_TIMESTAMP"
    );
    $migrated=[];
    foreach ($profiles as $index=>$profile) {
        if (!is_array($profile)) continue;
        $key=trim((string)($profile['doctor_key']??''));
        $name=trim((string)($profile['name']??''));
        if ($key===''||$name==='') continue;
        $slug=doctorProfileSlug((string)($profile['slug']??$name));
        $insert->execute([
            ':slug'=>$slug,':doctor_key'=>$key,':name'=>$name,
            ':designation'=>(string)($profile['designation']??''),
            ':specialty'=>(string)($profile['specialty']??''),
            ':qualifications'=>(string)($profile['short_qualifications']??''),
            ':bio'=>(string)($profile['short_bio']??''),
            ':photo'=>(string)($profile['photograph_url']??'') ?: null,
            ':workplace'=>(string)($profile['workplace']??''),
            ':chamber_name'=>(string)($profile['chamber_name']??''),
            ':chamber_address'=>(string)($profile['chamber_address']??''),
            ':display_order'=>(int)$index,
            ':user_id'=>(int)$admin['id'],
        ]);
        $migrated[$key]=$slug;
    }
    logAudit((int)$admin['id'],null,'migrate','doctor_profile',null,null,['migrated'=>$migrated]);
    $db->commit();
    successResponse(['migrated'=>$migrated], 'Doctor profiles migrated');
} catch (Throwable $e) {
    if (isset($db)&&$db->inTransaction())$db->rollBack();
    error_log('Doctor profile migration failed: '.$e->getMessage());
    errorResponse('Could not migrate doctor profiles.',500);
}
