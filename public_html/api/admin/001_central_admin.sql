CREATE TABLE IF NOT EXISTS admin_roles (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  name VARCHAR(100) NOT NULL,
  slug VARCHAR(100) NOT NULL,
  description VARCHAR(500) NULL,
  is_system TINYINT(1) NOT NULL DEFAULT 0,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_admin_role_slug (slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS admin_permissions (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  key_name VARCHAR(100) NOT NULL,
  module_name VARCHAR(100) NOT NULL,
  description VARCHAR(500) NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (id),
  UNIQUE KEY uq_admin_permission_key (key_name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS admin_role_permissions (
  role_id BIGINT UNSIGNED NOT NULL,
  permission_id BIGINT UNSIGNED NOT NULL,
  PRIMARY KEY (role_id, permission_id),
  CONSTRAINT fk_admin_rp_role FOREIGN KEY (role_id) REFERENCES admin_roles(id) ON DELETE CASCADE,
  CONSTRAINT fk_admin_rp_permission FOREIGN KEY (permission_id) REFERENCES admin_permissions(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS admin_account_roles (
  account_type VARCHAR(20) NOT NULL,
  account_id BIGINT UNSIGNED NOT NULL,
  role_id BIGINT UNSIGNED NOT NULL,
  created_by BIGINT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (account_type, account_id, role_id),
  KEY ix_admin_account_role_account (account_type, account_id),
  CONSTRAINT fk_admin_ar_role FOREIGN KEY (role_id) REFERENCES admin_roles(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS admin_permission_overrides (
  account_type VARCHAR(20) NOT NULL,
  account_id BIGINT UNSIGNED NOT NULL,
  permission_id BIGINT UNSIGNED NOT NULL,
  effect VARCHAR(10) NOT NULL,
  created_by BIGINT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (account_type, account_id, permission_id),
  CONSTRAINT chk_admin_override_effect CHECK (effect IN ('allow','deny')),
  CONSTRAINT fk_admin_po_permission FOREIGN KEY (permission_id) REFERENCES admin_permissions(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS admin_impersonations (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  actor_account_type VARCHAR(20) NOT NULL,
  actor_account_id BIGINT UNSIGNED NOT NULL,
  target_account_type VARCHAR(20) NOT NULL,
  target_account_id BIGINT UNSIGNED NOT NULL,
  reason VARCHAR(1000) NOT NULL,
  started_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  expires_at DATETIME NOT NULL,
  ended_at DATETIME NULL,
  ended_by_account_type VARCHAR(20) NULL,
  ended_by_account_id BIGINT UNSIGNED NULL,
  PRIMARY KEY (id),
  KEY ix_admin_impersonation_active (target_account_type, target_account_id, ended_at, expires_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO admin_roles (name, slug, description, is_system) VALUES
 ('Super Admin','super_admin','Full protected system administration',1),
 ('System Admin','system_admin','System and staff administration',1),
 ('Administrator','admin','Administrator account',1),
 ('Content Admin','content_admin','Public website content management',1),
 ('Appointment Admin','appointment_admin','Appointment scheduling and management',1),
 ('Finance Admin','finance_admin','Payment and finance management',1),
 ('Medical Education Admin','medical_education_admin','Classroom, LMS and video administration',1);

INSERT IGNORE INTO admin_permissions (key_name, module_name, description) VALUES
 ('manage_navigation', 'System', 'Manage centralized sidebar and navigation configuration'),
 ('manage_announcements', 'Website', 'Manage homepage announcements');

INSERT IGNORE INTO admin_role_permissions (role_id, permission_id)
SELECT r.id, p.id
FROM admin_roles r
CROSS JOIN admin_permissions p
WHERE r.slug IN ('system_admin', 'admin')
  AND p.key_name = 'manage_announcements';

DELETE rp
FROM admin_role_permissions rp
JOIN admin_roles r ON r.id = rp.role_id AND r.slug = 'super_admin'
JOIN admin_permissions p ON p.id = rp.permission_id AND p.key_name = 'manage_announcements';
