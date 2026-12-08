CREATE TABLE IF NOT EXISTS doctor_chambers (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    doctor_profile_id BIGINT UNSIGNED NOT NULL,
    name_en VARCHAR(255) NULL,
    name_bn VARCHAR(255) NULL,
    address_en TEXT NULL,
    address_bn TEXT NULL,
    phone VARCHAR(50) NULL,
    emergency_phone VARCHAR(50) NULL,
    visiting_days VARCHAR(255) NULL,
    opens_at TIME NULL,
    closes_at TIME NULL,
    latitude DECIMAL(10,7) NULL,
    longitude DECIMAL(10,7) NULL,
    google_maps_url VARCHAR(1000) NULL,
    appointment_instructions TEXT NULL,
    appointment_instructions_bn TEXT NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    display_order INT NOT NULL DEFAULT 0,
    created_by BIGINT UNSIGNED NULL,
    updated_by BIGINT UNSIGNED NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_doctor_chambers_public (doctor_profile_id, is_active, display_order),
    CONSTRAINT fk_doctor_chambers_profile FOREIGN KEY (doctor_profile_id)
        REFERENCES doctor_profiles(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO doctor_chambers
    (doctor_profile_id, name_en, address_en, address_bn, phone, is_active, display_order)
SELECT id, NULLIF(chamber_name, ''), NULLIF(chamber_address, ''), NULLIF(chamber_address_bn, ''),
       NULLIF(public_contact, ''), 1, 0
FROM doctor_profiles
WHERE (chamber_name IS NOT NULL OR chamber_address IS NOT NULL OR chamber_address_bn IS NOT NULL)
  AND NOT EXISTS (
      SELECT 1 FROM doctor_chambers existing
      WHERE existing.doctor_profile_id = doctor_profiles.id
  );
