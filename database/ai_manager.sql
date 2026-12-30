CREATE TABLE IF NOT EXISTS wa_contacts (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    wa_id VARCHAR(32) NOT NULL,
    phone VARCHAR(32) NULL,
    name VARCHAR(160) NULL,
    role VARCHAR(20) NOT NULL DEFAULT 'customer',
    is_authorized TINYINT(1) NOT NULL DEFAULT 0,
    last_message_at DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_wa_contacts_wa_id (wa_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS wa_conversations (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    wa_contact_id BIGINT UNSIGNED NOT NULL,
    mode VARCHAR(20) NOT NULL DEFAULT 'commercial',
    status VARCHAR(20) NOT NULL DEFAULT 'open',
    window_expires_at DATETIME NULL,
    last_message_at DATETIME NULL,
    message_count INT UNSIGNED NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_wa_conversations_contact_mode (wa_contact_id, mode),
    CONSTRAINT fk_wa_conversations_contact FOREIGN KEY (wa_contact_id) REFERENCES wa_contacts (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS wa_messages (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    wa_conversation_id BIGINT UNSIGNED NOT NULL,
    wa_message_id VARCHAR(255) NULL,
    direction VARCHAR(20) NOT NULL,
    type VARCHAR(30) NOT NULL DEFAULT 'text',
    body LONGTEXT NULL,
    media LONGTEXT NULL,
    status VARCHAR(20) NOT NULL DEFAULT 'received',
    raw LONGTEXT NULL,
    error TEXT NULL,
    sent_at DATETIME NULL,
    delivered_at DATETIME NULL,
    read_at DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_wa_messages_wa_message_id (wa_message_id),
    KEY idx_wa_messages_conversation_id (wa_conversation_id),
    KEY idx_wa_messages_direction_status (direction, status),
    CONSTRAINT fk_wa_messages_conversation FOREIGN KEY (wa_conversation_id) REFERENCES wa_conversations (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS wa_agent_runs (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    wa_message_id BIGINT UNSIGNED NOT NULL,
    status VARCHAR(20) NOT NULL DEFAULT 'pending',
    attempts TINYINT UNSIGNED NOT NULL DEFAULT 0,
    lease_owner VARCHAR(120) NULL,
    lease_until DATETIME NULL,
    provider VARCHAR(30) NULL,
    model VARCHAR(120) NULL,
    tokens_in INT UNSIGNED NOT NULL DEFAULT 0,
    tokens_out INT UNSIGNED NOT NULL DEFAULT 0,
    cost DECIMAL(12,6) NOT NULL DEFAULT 0,
    latency_ms INT UNSIGNED NULL,
    error TEXT NULL,
    started_at DATETIME NULL,
    finished_at DATETIME NULL,
    outbound_message_id BIGINT UNSIGNED NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_wa_agent_runs_message (wa_message_id),
    KEY idx_wa_agent_runs_queue (status, lease_until),
    CONSTRAINT fk_wa_agent_runs_message FOREIGN KEY (wa_message_id) REFERENCES wa_messages (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS wa_agent_heartbeats (
    agent_id VARCHAR(120) NOT NULL,
    last_seen_at DATETIME NOT NULL,
    metadata LONGTEXT NULL,
    PRIMARY KEY (agent_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
