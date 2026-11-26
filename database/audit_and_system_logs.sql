-- Tablas para las pestañas Auditoría y Logs del sistema.
-- Ejecutar sobre la base de datos stazher si no se crean automáticamente al usar el sistema.
CREATE TABLE IF NOT EXISTS stazher_audit_log (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    admin_id INT NULL,
    action VARCHAR(80) NOT NULL,
    module VARCHAR(80) NOT NULL,
    entity_type VARCHAR(80) NULL,
    entity_id INT NULL,
    detail VARCHAR(500) NOT NULL,
    ip_address VARCHAR(45) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_audit_created_at (created_at),
    KEY idx_audit_admin_created (admin_id, created_at),
    KEY idx_audit_module_created (module, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS stazher_system_log (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    admin_id INT NULL,
    level ENUM('info','warning','error') NOT NULL DEFAULT 'info',
    source VARCHAR(80) NOT NULL,
    message VARCHAR(500) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_system_log_created_at (created_at),
    KEY idx_system_log_level_created (level, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
