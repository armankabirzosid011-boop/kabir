-- Central authentication session registry.
-- Additive and safe to rerun. Existing session tables remain compatibility sources.

CREATE TABLE IF NOT EXISTS auth_sessions (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  account_type VARCHAR(32) NOT NULL,
  account_id BIGINT UNSIGNED NOT NULL,
  token_hash CHAR(64) NOT NULL,
  ip_address VARCHAR(45) NULL,
  user_agent VARCHAR(500) NULL,
  expires_at DATETIME NOT NULL,
  last_activity DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  revoked_at DATETIME NULL,
  PRIMARY KEY (id),
  UNIQUE KEY ux_auth_sessions_token_hash (token_hash),
  KEY ix_auth_sessions_account (account_type, account_id, revoked_at, expires_at),
  KEY ix_auth_sessions_expiry (expires_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Backfill existing staff sessions.
INSERT IGNORE INTO auth_sessions
  (account_type, account_id, token_hash, ip_address, user_agent, expires_at)
SELECT 'user', s.user_id,
       COALESCE(s.token_hash, SHA2(s.token, 256)),
       s.ip_address, s.user_agent, s.expires_at
FROM user_sessions s
WHERE s.expires_at > NOW();

-- Backfill existing patient sessions.
INSERT IGNORE INTO auth_sessions
  (account_type, account_id, token_hash, ip_address, user_agent, expires_at)
SELECT 'patient', s.patient_login_id,
       COALESCE(s.token_hash, SHA2(s.token, 256)),
       s.ip_address, s.user_agent, s.expires_at
FROM patient_sessions s
WHERE s.expires_at > NOW();

-- Backfill existing content-admin sessions.
INSERT IGNORE INTO auth_sessions
  (account_type, account_id, token_hash, ip_address, user_agent, expires_at)
SELECT 'admin_content', s.admin_id,
       COALESCE(s.token_hash, SHA2(s.token, 256)),
       s.ip_address, s.user_agent, s.expires_at
FROM admin_sessions s
WHERE s.expires_at > NOW();
