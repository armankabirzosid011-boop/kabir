<?php

require_once __DIR__ . '/bootstrap.php';

handleCors();
requireMethod('POST');

$user = navigationRequireAdmin();

try {
    $db = Database::getInstance();
    $sqlFile = __DIR__ . '/001_create_navigation.sql';
    if (!is_readable($sqlFile)) {
        errorResponse('Navigation defaults migration is unavailable.', 500);
    }

    $db->beginTransaction();
    $sectionDefaults = [
        'workspace' => ['My Workspace', 10],
        'clinical_care' => ['Clinical Care', 20],
        'learning_tools' => ['Learning & Tools', 30],
        'administration' => ['Administration', 40],
        'account' => ['My Account', 50],
    ];
    foreach ($sectionDefaults as $key => [$label, $order]) {
        $stmt = $db->prepare(
            'UPDATE app_navigation_sections
             SET section_label=:label, section_order=:sort_order, is_active=1
             WHERE section_key=:key AND is_system=1'
        );
        $stmt->execute([':label' => $label, ':sort_order' => $order, ':key' => $key]);
    }

    $items = [
        ['dashboard', 'Dashboard', '/Dashboard', 'layout-dashboard', 'workspace', 10, null],
        ['patients', 'My Patients', '/Patients', 'users', 'workspace', 20, 'view_assigned_patients|view_all_patients|register_patient|view_patients'],
        ['appointments', 'Appointment Management', '/Staff/Appointments', 'calendar-days', 'workspace', 30, 'view_appointments'],
        ['bed_management', 'Admission & Bed Management', '/BedManagement', 'bed-double', 'workspace', 40, 'view_beds|manage_beds|view_admissions|admit_patient'],
        ['clinical_records', 'Patient Records', '/PatientProfile', 'clipboard-list', 'clinical_care', 10, 'view_assigned_patients|view_all_patients|view_patients|manage_patient_records'],
        ['ward_round', 'Ward Round', '/WardRound', 'activity', 'clinical_care', 20, 'view_assigned_patients|view_all_patients|view_patients|view_admissions'],
        ['prescriptions', 'Prescriptions', '/EmergencyPrescription', 'file-text', 'clinical_care', 30, 'create_prescription|edit_prescription|view_prescriptions'],
        ['investigations', 'Investigations', '/InvestigationPayment', 'flask-conical', 'clinical_care', 40, 'view_results|order_investigations|complete_investigations|update_investigation_results'],
        ['medical_calculators', 'Medical Calculators', '/MedicalCalculators', 'calculator', 'learning_tools', 10, null],
        ['payments', 'Payments', '/OutstandingBalances', 'wallet', 'administration', 10, 'view_finances|view_all_finances|manage_finances'],
        ['appointment_payment', 'Appointment Payment', '/AppointmentPayment', 'credit-card', 'administration', 11, 'process_payments|manage_finances'],
        ['procedure_payment', 'Procedure Payment', '/ProcedurePayment', 'receipt', 'administration', 12, 'process_payments|manage_finances'],
        ['other_payments', 'Other Payments', '/OtherPayment', 'receipt', 'administration', 13, 'process_payments|manage_finances'],
        ['total_income', 'Total Income', '/TotalIncome', 'wallet', 'administration', 14, 'view_finances|view_all_finances|manage_finances'],
        ['staff', 'Staff', '/Staff', 'stethoscope', 'administration', 20, 'view_staff_directory'],
        ['audit_log', 'Audit Log', '/AuditLog', 'shield-check', 'administration', 30, 'view_audit_logs'],
        ['registrar_dashboard', 'Registrar Dashboard', '/RegistrarDashboard', 'users', 'administration', 40, 'view_admissions|view_all_patients'],
        ['settings', 'Settings', '/Settings', 'settings', 'administration', 50, 'manage_settings'],
    ];

    foreach ($items as [$key, $label, $route, $icon, $sectionKey, $sort, $permission]) {
        $section = $db->prepare('SELECT id FROM app_navigation_sections WHERE section_key=:key');
        $section->execute([':key' => $sectionKey]);
        $sectionId = (int) $section->fetchColumn();
        $stmt = $db->prepare(
            'UPDATE app_navigation_items i
             JOIN app_navigation_sections s ON s.id=:section_id
             SET i.label=:label, i.route_path=:route, i.icon_key=:icon,
                 i.section_id=:section_id, i.sort_order=:sort_order,
                 i.required_permission=:permission, i.is_active=1
             WHERE i.menu_key=:key AND i.is_system=1'
        );
        $stmt->execute([
            ':label' => $label, ':route' => $route, ':icon' => $icon,
            ':section_id' => $sectionId, ':sort_order' => $sort,
            ':permission' => $permission, ':key' => $key,
        ]);
    }

    navigationAudit($db, $user, 'restore_defaults', null, [], ['restored' => true]);
    $db->commit();
    successResponse(['restored' => true], 'Default navigation restored');
} catch (Throwable $e) {
    if (isset($db) && $db->inTransaction()) {
        $db->rollBack();
    }
    error_log('navigation/admin-restore-defaults.php: ' . $e->getMessage());
    errorResponse('Unable to restore default navigation.', 500);
}
