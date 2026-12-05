CREATE TABLE IF NOT EXISTS app_navigation_sections (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  section_key VARCHAR(64) NOT NULL,
  section_label VARCHAR(100) NOT NULL,
  section_order INT UNSIGNED NOT NULL DEFAULT 0,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  is_system TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uk_navigation_section_key (section_key),
  INDEX idx_navigation_section_order_active (is_active, section_order)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS app_navigation_items (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  menu_key VARCHAR(64) NOT NULL,
  label VARCHAR(100) NOT NULL,
  route_path VARCHAR(255) NOT NULL,
  icon_key VARCHAR(64) NOT NULL,
  section_id BIGINT UNSIGNED NOT NULL,
  sort_order INT UNSIGNED NOT NULL DEFAULT 0,
  required_permission VARCHAR(255) NULL,
  visibility_mode VARCHAR(32) NOT NULL DEFAULT 'permission',
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  is_system TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uk_navigation_menu_key (menu_key),
  UNIQUE KEY uk_navigation_route (route_path),
  INDEX idx_navigation_section_sort (section_id, sort_order),
  INDEX idx_navigation_active (is_active),
  CONSTRAINT fk_navigation_item_section FOREIGN KEY (section_id)
    REFERENCES app_navigation_sections(id) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS app_navigation_audit (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  actor_user_id BIGINT UNSIGNED NULL,
  action VARCHAR(64) NOT NULL,
  menu_id BIGINT UNSIGNED NULL,
  old_values LONGTEXT NULL,
  new_values LONGTEXT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  INDEX idx_navigation_audit_actor (actor_user_id),
  INDEX idx_navigation_audit_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO app_navigation_sections
  (section_key, section_label, section_order, is_active, is_system)
VALUES
  ('workspace', 'My Workspace', 10, 1, 1),
  ('clinical_care', 'Clinical Care', 20, 1, 1),
  ('learning_tools', 'Learning & Tools', 30, 1, 1),
  ('administration', 'Administration', 40, 1, 1),
  ('account', 'My Account', 50, 1, 1)
ON DUPLICATE KEY UPDATE
  section_label = VALUES(section_label),
  section_order = VALUES(section_order),
  is_active = VALUES(is_active),
  is_system = VALUES(is_system);

INSERT INTO app_navigation_items
  (menu_key, label, route_path, icon_key, section_id, sort_order, required_permission, is_active, is_system)
SELECT 'dashboard', 'Dashboard', '/Dashboard', 'layout-dashboard',
       s.id, 10, NULL, 1, 1
FROM app_navigation_sections s WHERE s.section_key='workspace'
ON DUPLICATE KEY UPDATE label=VALUES(label), route_path=VALUES(route_path), icon_key=VALUES(icon_key),
  section_id=VALUES(section_id), sort_order=VALUES(sort_order),
  required_permission=VALUES(required_permission), is_active=VALUES(is_active), is_system=VALUES(is_system);

INSERT INTO app_navigation_items
  (menu_key, label, route_path, icon_key, section_id, sort_order, required_permission, is_active, is_system)
SELECT 'patients', 'My Patients', '/Patients', 'users',
       s.id, 20, 'view_assigned_patients|view_all_patients|register_patient|view_patients', 1, 1
FROM app_navigation_sections s WHERE s.section_key='workspace'
ON DUPLICATE KEY UPDATE label=VALUES(label), route_path=VALUES(route_path), icon_key=VALUES(icon_key),
  section_id=VALUES(section_id), sort_order=VALUES(sort_order),
  required_permission=VALUES(required_permission), is_active=VALUES(is_active), is_system=VALUES(is_system);

INSERT INTO app_navigation_items
  (menu_key, label, route_path, icon_key, section_id, sort_order, required_permission, is_active, is_system)
SELECT 'appointments', 'My Appointments', '/Appointments', 'calendar-days',
       s.id, 30, 'view_appointments', 1, 1
FROM app_navigation_sections s WHERE s.section_key='workspace'
ON DUPLICATE KEY UPDATE label=VALUES(label), route_path=VALUES(route_path), icon_key=VALUES(icon_key),
  section_id=VALUES(section_id), sort_order=VALUES(sort_order),
  required_permission=VALUES(required_permission), is_active=VALUES(is_active), is_system=VALUES(is_system);

INSERT INTO app_navigation_items
  (menu_key, label, route_path, icon_key, section_id, sort_order, required_permission, is_active, is_system)
SELECT 'bed_management', 'Admission & Bed Management', '/BedManagement', 'bed-double',
       s.id, 40, 'view_beds|manage_beds|view_admissions|admit_patient', 1, 1
FROM app_navigation_sections s WHERE s.section_key='workspace'
ON DUPLICATE KEY UPDATE label=VALUES(label), route_path=VALUES(route_path), icon_key=VALUES(icon_key),
  section_id=VALUES(section_id), sort_order=VALUES(sort_order),
  required_permission=VALUES(required_permission), is_active=VALUES(is_active), is_system=VALUES(is_system);

INSERT INTO app_navigation_items
  (menu_key, label, route_path, icon_key, section_id, sort_order, required_permission, is_active, is_system)
SELECT 'clinical_records', 'Patient Records', '/PatientProfile', 'clipboard-list',
       s.id, 10, 'view_assigned_patients|view_all_patients|view_patients|manage_patient_records', 1, 1
FROM app_navigation_sections s WHERE s.section_key='clinical_care'
ON DUPLICATE KEY UPDATE label=VALUES(label), route_path=VALUES(route_path), icon_key=VALUES(icon_key),
  section_id=VALUES(section_id), sort_order=VALUES(sort_order),
  required_permission=VALUES(required_permission), is_active=VALUES(is_active), is_system=VALUES(is_system);

INSERT INTO app_navigation_items
  (menu_key, label, route_path, icon_key, section_id, sort_order, required_permission, is_active, is_system)
SELECT 'ward_round', 'Ward Round', '/WardRound', 'activity',
       s.id, 20, 'view_assigned_patients|view_all_patients|view_patients|view_admissions', 1, 1
FROM app_navigation_sections s WHERE s.section_key='clinical_care'
ON DUPLICATE KEY UPDATE label=VALUES(label), route_path=VALUES(route_path), icon_key=VALUES(icon_key),
  section_id=VALUES(section_id), sort_order=VALUES(sort_order),
  required_permission=VALUES(required_permission), is_active=VALUES(is_active), is_system=VALUES(is_system);

INSERT INTO app_navigation_items
  (menu_key, label, route_path, icon_key, section_id, sort_order, required_permission, is_active, is_system)
SELECT 'prescriptions', 'Prescriptions', '/EmergencyPrescription', 'file-text',
       s.id, 30, 'create_prescription|edit_prescription|view_prescriptions', 1, 1
FROM app_navigation_sections s WHERE s.section_key='clinical_care'
ON DUPLICATE KEY UPDATE label=VALUES(label), route_path=VALUES(route_path), icon_key=VALUES(icon_key),
  section_id=VALUES(section_id), sort_order=VALUES(sort_order),
  required_permission=VALUES(required_permission), is_active=VALUES(is_active), is_system=VALUES(is_system);

INSERT INTO app_navigation_items
  (menu_key, label, route_path, icon_key, section_id, sort_order, required_permission, is_active, is_system)
SELECT 'investigations', 'Investigations', '/InvestigationPayment', 'flask-conical',
       s.id, 40, 'view_results|order_investigations|complete_investigations|update_investigation_results', 1, 1
FROM app_navigation_sections s WHERE s.section_key='clinical_care'
ON DUPLICATE KEY UPDATE label=VALUES(label), route_path=VALUES(route_path), icon_key=VALUES(icon_key),
  section_id=VALUES(section_id), sort_order=VALUES(sort_order),
  required_permission=VALUES(required_permission), is_active=VALUES(is_active), is_system=VALUES(is_system);

INSERT INTO app_navigation_items
  (menu_key, label, route_path, icon_key, section_id, sort_order, required_permission, is_active, is_system)
SELECT 'medical_calculators', 'Medical Calculators', '/MedicalCalculators', 'calculator',
       s.id, 10, NULL, 1, 1
FROM app_navigation_sections s WHERE s.section_key='learning_tools'
ON DUPLICATE KEY UPDATE label=VALUES(label), route_path=VALUES(route_path), icon_key=VALUES(icon_key),
  section_id=VALUES(section_id), sort_order=VALUES(sort_order),
  required_permission=VALUES(required_permission), is_active=VALUES(is_active), is_system=VALUES(is_system);

INSERT INTO app_navigation_items
  (menu_key, label, route_path, icon_key, section_id, sort_order, required_permission, is_active, is_system)
SELECT 'payments', 'Payments', '/OutstandingBalances', 'wallet',
       s.id, 10, 'view_finances|view_all_finances|manage_finances', 1, 1
FROM app_navigation_sections s WHERE s.section_key='administration'
ON DUPLICATE KEY UPDATE label=VALUES(label), route_path=VALUES(route_path), icon_key=VALUES(icon_key),
  section_id=VALUES(section_id), sort_order=VALUES(sort_order),
  required_permission=VALUES(required_permission), is_active=VALUES(is_active), is_system=VALUES(is_system);

INSERT INTO app_navigation_items
  (menu_key, label, route_path, icon_key, section_id, sort_order, required_permission, is_active, is_system)
SELECT 'staff', 'Staff', '/Staff', 'stethoscope',
       s.id, 20, 'view_staff_directory', 1, 1
FROM app_navigation_sections s WHERE s.section_key='administration'
ON DUPLICATE KEY UPDATE label=VALUES(label), route_path=VALUES(route_path), icon_key=VALUES(icon_key),
  section_id=VALUES(section_id), sort_order=VALUES(sort_order),
  required_permission=VALUES(required_permission), is_active=VALUES(is_active), is_system=VALUES(is_system);

INSERT INTO app_navigation_items
  (menu_key, label, route_path, icon_key, section_id, sort_order, required_permission, is_active, is_system)
SELECT 'audit_log', 'Audit Log', '/AuditLog', 'shield-check',
       s.id, 30, 'view_audit_logs', 1, 1
FROM app_navigation_sections s WHERE s.section_key='administration'
ON DUPLICATE KEY UPDATE label=VALUES(label), route_path=VALUES(route_path), icon_key=VALUES(icon_key),
  section_id=VALUES(section_id), sort_order=VALUES(sort_order),
  required_permission=VALUES(required_permission), is_active=VALUES(is_active), is_system=VALUES(is_system);

INSERT INTO app_navigation_items
  (menu_key, label, route_path, icon_key, section_id, sort_order, required_permission, is_active, is_system)
SELECT 'registrar_dashboard', 'Registrar Dashboard', '/RegistrarDashboard', 'users',
       s.id, 40, 'view_admissions|view_all_patients', 1, 1
FROM app_navigation_sections s WHERE s.section_key='administration'
ON DUPLICATE KEY UPDATE label=VALUES(label), route_path=VALUES(route_path), icon_key=VALUES(icon_key),
  section_id=VALUES(section_id), sort_order=VALUES(sort_order),
  required_permission=VALUES(required_permission), is_active=VALUES(is_active), is_system=VALUES(is_system);

INSERT INTO app_navigation_items
  (menu_key, label, route_path, icon_key, section_id, sort_order, required_permission, is_active, is_system)
SELECT 'settings', 'Settings', '/Settings', 'settings',
       s.id, 50, 'manage_settings', 1, 1
FROM app_navigation_sections s WHERE s.section_key='administration'
ON DUPLICATE KEY UPDATE label=VALUES(label), route_path=VALUES(route_path), icon_key=VALUES(icon_key),
  section_id=VALUES(section_id), sort_order=VALUES(sort_order),
  required_permission=VALUES(required_permission), is_active=VALUES(is_active), is_system=VALUES(is_system);

INSERT INTO app_navigation_items
  (menu_key, label, route_path, icon_key, section_id, sort_order, required_permission, is_active, is_system)
SELECT 'appointment_payment', 'Appointment Payment', '/AppointmentPayment', 'credit-card',
       s.id, 11, 'process_payments|manage_finances', 1, 1
FROM app_navigation_sections s WHERE s.section_key='administration'
ON DUPLICATE KEY UPDATE label=VALUES(label), route_path=VALUES(route_path), icon_key=VALUES(icon_key),
  section_id=VALUES(section_id), sort_order=VALUES(sort_order),
  required_permission=VALUES(required_permission), is_active=VALUES(is_active), is_system=VALUES(is_system);

INSERT INTO app_navigation_items
  (menu_key, label, route_path, icon_key, section_id, sort_order, required_permission, is_active, is_system)
SELECT 'procedure_payment', 'Procedure Payment', '/ProcedurePayment', 'receipt',
       s.id, 12, 'process_payments|manage_finances', 1, 1
FROM app_navigation_sections s WHERE s.section_key='administration'
ON DUPLICATE KEY UPDATE label=VALUES(label), route_path=VALUES(route_path), icon_key=VALUES(icon_key),
  section_id=VALUES(section_id), sort_order=VALUES(sort_order),
  required_permission=VALUES(required_permission), is_active=VALUES(is_active), is_system=VALUES(is_system);

INSERT INTO app_navigation_items
  (menu_key, label, route_path, icon_key, section_id, sort_order, required_permission, is_active, is_system)
SELECT 'other_payments', 'Other Payments', '/OtherPayment', 'receipt',
       s.id, 13, 'process_payments|manage_finances', 1, 1
FROM app_navigation_sections s WHERE s.section_key='administration'
ON DUPLICATE KEY UPDATE label=VALUES(label), route_path=VALUES(route_path), icon_key=VALUES(icon_key),
  section_id=VALUES(section_id), sort_order=VALUES(sort_order),
  required_permission=VALUES(required_permission), is_active=VALUES(is_active), is_system=VALUES(is_system);

INSERT INTO app_navigation_items
  (menu_key, label, route_path, icon_key, section_id, sort_order, required_permission, is_active, is_system)
SELECT 'total_income', 'Total Income', '/TotalIncome', 'wallet',
       s.id, 14, 'view_finances|view_all_finances|manage_finances', 1, 1
FROM app_navigation_sections s WHERE s.section_key='administration'
ON DUPLICATE KEY UPDATE label=VALUES(label), route_path=VALUES(route_path), icon_key=VALUES(icon_key),
  section_id=VALUES(section_id), sort_order=VALUES(sort_order),
  required_permission=VALUES(required_permission), is_active=VALUES(is_active), is_system=VALUES(is_system);
