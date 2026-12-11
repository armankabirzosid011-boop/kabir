-- Super Admin bootstrap and administrator lifecycle support.
-- Safe and idempotent; existing credentials and data are preserved.

ALTER TABLE admin_accounts
  ADD COLUMN IF NOT EXISTS approval_status ENUM('pending','approved','rejected','suspended','deactivated')
    NOT NULL DEFAULT 'approved',
  ADD COLUMN IF NOT EXISTS approved_by BIGINT UNSIGNED NULL,
  ADD COLUMN IF NOT EXISTS approved_at DATETIME NULL,
  ADD COLUMN IF NOT EXISTS rejection_reason VARCHAR(1000) NULL,
  ADD COLUMN IF NOT EXISTS suspended_at DATETIME NULL,
  ADD COLUMN IF NOT EXISTS deactivated_at DATETIME NULL,
  ADD COLUMN IF NOT EXISTS created_by BIGINT UNSIGNED NULL;

CREATE TABLE IF NOT EXISTS super_admin_bootstrap_lock (
  id TINYINT UNSIGNED NOT NULL PRIMARY KEY,
  account_id BIGINT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY ux_super_admin_bootstrap_account (account_id),
  CONSTRAINT fk_super_admin_bootstrap_account
    FOREIGN KEY (account_id) REFERENCES admin_accounts(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE super_admin_bootstrap_lock MODIFY account_id BIGINT UNSIGNED NULL;
ALTER TABLE admin_sessions ADD COLUMN IF NOT EXISTS token_hash CHAR(64) NULL;

INSERT IGNORE INTO admin_roles (name, slug, description, is_system)
VALUES
  ('Super Admin', 'super_admin', 'Highest system authority', 1),
  ('System Admin', 'system_admin', 'System administration', 1),
  ('Content Admin', 'content_admin', 'Website content administration', 1);

INSERT IGNORE INTO admin_permissions (key_name, module_name, description)
VALUES
  ('view_admins', 'System', 'View administrator accounts'),
  ('create_admin', 'System', 'Create administrator accounts'),
  ('edit_admin', 'System', 'Edit administrator accounts'),
  ('manage_users', 'System', 'Manage system users'),
  ('manage_roles', 'System', 'Manage roles'),
  ('manage_permissions', 'System', 'Manage permissions'),
  ('manage_settings', 'System', 'Manage system configuration'),
  ('manage_navigation', 'System', 'Manage application navigation'),
  ('view_audit_logs', 'System', 'View audit logs'),
  ('manage_audit', 'System', 'Manage audit configuration'),
  ('manage_sessions', 'System', 'Manage account sessions'),
  ('manage_patient_accounts', 'Patients', 'Manage patient accounts'),
  ('view_staff', 'Staff', 'View staff accounts'),
  ('create_staff', 'Staff', 'Create staff accounts'),
  ('edit_staff', 'Staff', 'Edit staff accounts'),
  ('deactivate_staff', 'Staff', 'Deactivate staff accounts'),
  ('manage_announcements', 'Website', 'Manage homepage announcements');

INSERT IGNORE INTO admin_role_permissions (role_id, permission_id)
SELECT r.id, p.id
FROM admin_roles r
CROSS JOIN admin_permissions p
WHERE r.slug = 'super_admin'
  AND p.key_name <> 'manage_announcements';

DELETE rp
FROM admin_role_permissions rp
JOIN admin_roles r ON r.id = rp.role_id AND r.slug = 'super_admin'
JOIN admin_permissions p ON p.id = rp.permission_id AND p.key_name = 'manage_announcements';

INSERT IGNORE INTO super_admin_bootstrap_lock (id, account_id) VALUES (1, NULL);
