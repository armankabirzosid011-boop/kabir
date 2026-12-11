-- Central RBAC normalization for staff/users and content/admin accounts.
-- Additive migration; preserves existing admin_* tables and role strings.

CREATE TABLE IF NOT EXISTS user_roles (
  user_id BIGINT UNSIGNED NOT NULL,
  role_id BIGINT UNSIGNED NOT NULL,
  assigned_by BIGINT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (user_id, role_id),
  KEY ix_user_roles_role (role_id),
  CONSTRAINT fk_user_roles_role FOREIGN KEY (role_id) REFERENCES admin_roles(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS user_permission_overrides (
  user_id BIGINT UNSIGNED NOT NULL,
  permission_id BIGINT UNSIGNED NOT NULL,
  effect VARCHAR(10) NOT NULL,
  assigned_by BIGINT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (user_id, permission_id),
  KEY ix_user_permission_overrides_permission (permission_id),
  CONSTRAINT chk_user_permission_override_effect CHECK (effect IN ('allow','deny')),
  CONSTRAINT fk_user_permission_overrides_permission FOREIGN KEY (permission_id) REFERENCES admin_permissions(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO admin_roles (name, slug, description, is_system) VALUES
 ('Super Admin','super_admin','Full protected system administration',1),
 ('System Admin','system_admin','System administration',1),
 ('Administrator','admin','Administrator account',1),
 ('Content Admin','content_admin','Public website content management',1),
 ('Doctor','doctor','Doctor clinical access',0),
 ('Consultant Doctor','consultant_doctor','Consultant doctor clinical access',0),
 ('Assistant Professor','assistant_professor','Assistant professor clinical access',0),
 ('Associate Professor','associate_professor','Associate professor clinical access',0),
 ('Professor','professor','Professor clinical access',0),
 ('Medical Officer','medical_officer','Medical officer clinical access',0),
 ('Intern Doctor','intern_doctor','Intern doctor supervised clinical access',0),
 ('Registrar','registrar','Registrar clinical and operational access',0),
 ('Assistant Registrar','assistant_registrar','Assistant registrar clinical access',0),
 ('Nurse','nurse','Nursing and medication administration access',0),
 ('Receptionist','reception','Reception and appointment access',0),
 ('Staff','staff','General staff access',0),
 ('Patient','patient','Patient portal access',0),
 ('Student','student','Classroom student access',0),
 ('Pharmacist','pharmacist','Pharmacy access',0),
 ('Laboratory Staff','laboratory_staff','Laboratory and investigation access',0),
 ('Accountant','accountant','Finance and accounting access',0);

INSERT IGNORE INTO admin_permissions (key_name, module_name, description) VALUES
 ('patient.view','Patients','View patient records'),
 ('patient.create','Patients','Create patient records'),
 ('patient.edit','Patients','Edit patient records'),
 ('patient.archive','Patients','Archive patient records'),
 ('appointment.view','Appointments','View appointments'),
 ('appointment.create','Appointments','Create appointments'),
 ('appointment.edit','Appointments','Edit appointments'),
 ('appointment.cancel','Appointments','Cancel appointments'),
 ('appointment.assign_doctor','Appointments','Assign an appointment doctor'),
 ('clinical_record.view','Clinical','View clinical records'),
 ('clinical_record.create','Clinical','Create clinical records'),
 ('clinical_record.edit','Clinical','Edit clinical records'),
 ('prescription.create','Prescriptions','Create prescriptions'),
 ('prescription.edit','Prescriptions','Edit prescription drafts'),
 ('prescription.finalize','Prescriptions','Finalize prescriptions'),
 ('prescription.approve','Prescriptions','Approve prescriptions'),
 ('prescription.issue','Prescriptions','Issue prescriptions'),
 ('investigation.create','Investigations','Create investigation orders'),
 ('investigation.verify','Investigations','Verify investigation results'),
 ('admission.create','Admissions','Create admissions'),
 ('admission.discharge','Admissions','Discharge admissions'),
 ('payment.collect','Finance','Collect payments'),
 ('payment.refund','Finance','Process refunds'),
 ('staff.manage','Staff','Manage staff'),
 ('user.manage','Users','Manage users'),
 ('role.manage','Roles','Manage roles and permissions'),
 ('audit.view','Audit','View audit records'),
 ('settings.manage','Settings','Manage system settings');

INSERT IGNORE INTO admin_permissions (key_name, module_name, description) VALUES
 ('manage_announcements','Website','Manage homepage announcements');

INSERT IGNORE INTO admin_role_permissions (role_id, permission_id)
SELECT r.id, p.id
FROM admin_roles r
CROSS JOIN admin_permissions p
WHERE r.slug IN ('system_admin','admin')
  AND p.key_name = 'manage_announcements';

DELETE rp
FROM admin_role_permissions rp
JOIN admin_roles r ON r.id = rp.role_id AND r.slug = 'super_admin'
JOIN admin_permissions p ON p.id = rp.permission_id AND p.key_name = 'manage_announcements';

-- Backfill legacy user role column into normalized user_roles.
INSERT IGNORE INTO user_roles (user_id, role_id)
SELECT u.id, r.id
FROM users u
JOIN admin_roles r ON r.slug = u.role
WHERE u.role IS NOT NULL;
