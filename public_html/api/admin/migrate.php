<?php
require_once __DIR__ . '/../database.php';
require_once __DIR__ . '/../helpers.php';
require_once __DIR__ . '/../auth/middleware.php';

handleCors();
requireMethod('POST');
requireAdmin();
requireCsrfToken();

$sqlFile = __DIR__ . '/001_central_admin.sql';
$sql = file_get_contents($sqlFile);
if (!is_string($sql) || trim($sql) === '') errorResponse('Admin migration file is unavailable.', 500);

try {
    $db = Database::getInstance();
    $statements = array_filter(array_map('trim', explode(';', $sql)));
    $db->beginTransaction();
    foreach ($statements as $statement) {
        if ($statement !== '') $db->exec($statement);
    }

    $permissions = [
        'view_admins'=>'System','create_admin'=>'System','edit_admin'=>'System','manage_roles'=>'System','manage_permissions'=>'System',
        'manage_users'=>'System','manage_settings'=>'System','view_audit_logs'=>'System','manage_sessions'=>'System',
        'manage_homepage_content'=>'Website','publish_homepage_content'=>'Website','manage_announcements'=>'Website',
        'manage_testimonials'=>'Website','manage_gallery'=>'Website','view_doctors'=>'Doctor','create_doctor'=>'Doctor',
        'edit_doctor'=>'Doctor','publish_doctor'=>'Doctor','archive_doctor'=>'Doctor','manage_doctor_cv'=>'Doctor',
        'view_appointments'=>'Appointments','create_appointment'=>'Appointments','confirm_appointment'=>'Appointments',
        'reschedule_appointment'=>'Appointments','cancel_appointment'=>'Appointments','manage_appointment_schedule'=>'Appointments',
        'view_patients'=>'Patient','create_patient'=>'Patient','edit_patient'=>'Patient','deactivate_patient'=>'Patient',
        'view_staff'=>'Staff','create_staff'=>'Staff','edit_staff'=>'Staff','deactivate_staff'=>'Staff',
        'manage_classroom'=>'Education','manage_courses'=>'Education','manage_lessons'=>'Education','manage_quizzes'=>'Education',
        'upload_video'=>'Video','publish_video'=>'Video','archive_video'=>'Video','manage_recommendations'=>'Video',
        'view_finance'=>'Finance','manage_payments'=>'Finance','issue_refunds'=>'Finance','view_financial_reports'=>'Finance',
    ];
    $insertPermission = $db->prepare(
        'INSERT IGNORE INTO admin_permissions (key_name,module_name,description) VALUES (:key,:module,:description)'
    );
    foreach ($permissions as $key => $module) {
        $insertPermission->execute([':key'=>$key,':module'=>$module,':description'=>'Central administration permission']);
    }

    $assignments = [
        'super_admin' => array_keys($permissions),
        'system_admin' => ['view_admins','create_admin','edit_admin','manage_users','manage_settings','view_audit_logs','manage_sessions','view_staff','create_staff','edit_staff','deactivate_staff'],
        'content_admin' => ['manage_homepage_content','publish_homepage_content','manage_announcements','manage_testimonials','manage_gallery','view_doctors','create_doctor','edit_doctor','publish_doctor','manage_doctor_cv'],
        'appointment_admin' => ['view_appointments','create_appointment','confirm_appointment','reschedule_appointment','cancel_appointment','manage_appointment_schedule','view_patients'],
        'finance_admin' => ['view_finance','manage_payments','issue_refunds','view_financial_reports','view_appointments'],
        'medical_education_admin' => ['manage_classroom','manage_courses','manage_lessons','manage_quizzes','upload_video','publish_video','archive_video','manage_recommendations'],
    ];
    foreach ($assignments as $roleSlug=>$keys) {
        $roleStmt=$db->prepare('SELECT id FROM admin_roles WHERE slug=:slug');
        $roleStmt->execute([':slug'=>$roleSlug]);
        $roleId=(int)$roleStmt->fetchColumn();
        if (!$roleId) continue;
        foreach ($keys as $key) {
            $permissionStmt=$db->prepare('SELECT id FROM admin_permissions WHERE key_name=:key');
            $permissionStmt->execute([':key'=>$key]);
            $permissionId=(int)$permissionStmt->fetchColumn();
            if ($permissionId) $db->prepare('INSERT IGNORE INTO admin_role_permissions (role_id,permission_id) VALUES (:role,:permission)')
                ->execute([':role'=>$roleId,':permission'=>$permissionId]);
        }
    }

    $db->commit();
    successResponse(['migrated'=>true], 'Central administration schema migration completed');
} catch (Throwable $e) {
    if ($db->inTransaction()) $db->rollBack();
    error_log('Central admin migration failed: '.$e->getMessage());
    errorResponse('Could not migrate central administration schema.',500);
}
