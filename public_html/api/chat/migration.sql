CREATE TABLE IF NOT EXISTS chat_conversations (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    patient_id INT UNSIGNED NOT NULL,
    conversation_type VARCHAR(32) NOT NULL DEFAULT 'patient_support',
    subject VARCHAR(255) NULL,
    status VARCHAR(32) NOT NULL DEFAULT 'open',
    created_by INT UNSIGNED NULL,
    assigned_staff_id INT UNSIGNED NULL,
    last_message_at DATETIME NULL,
    closed_at DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_chat_conversation_patient_status (patient_id, status),
    KEY idx_chat_conversation_assigned (assigned_staff_id, status),
    KEY idx_chat_conversation_last_message (last_message_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS chat_participants (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    conversation_id BIGINT UNSIGNED NOT NULL,
    user_id INT UNSIGNED NULL,
    participant_type VARCHAR(32) NOT NULL,
    patient_id INT UNSIGNED NULL,
    joined_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    left_at DATETIME NULL,
    last_read_message_id BIGINT UNSIGNED NULL,
    last_read_at DATETIME NULL,
    PRIMARY KEY (id),
    UNIQUE KEY ux_chat_participant (conversation_id, participant_type, user_id, patient_id),
    KEY idx_chat_participant_user (user_id, left_at),
    KEY idx_chat_participant_patient (patient_id, left_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS chat_messages (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    conversation_id BIGINT UNSIGNED NOT NULL,
    sender_user_id INT UNSIGNED NULL,
    sender_patient_id INT UNSIGNED NULL,
    sender_type VARCHAR(32) NOT NULL,
    message_type VARCHAR(32) NOT NULL DEFAULT 'text',
    message_body TEXT NOT NULL,
    client_key VARCHAR(64) NULL,
    status VARCHAR(32) NOT NULL DEFAULT 'sent',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    edited_at DATETIME NULL,
    deleted_at DATETIME NULL,
    PRIMARY KEY (id),
    UNIQUE KEY ux_chat_client_key (conversation_id, client_key),
    KEY idx_chat_message_conversation_created (conversation_id, created_at, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
