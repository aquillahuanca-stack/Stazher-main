<?php
/**
 * Registro no intrusivo de actividades administrativas y eventos del sistema.
 * Si las tablas no están disponibles, el registro nunca debe detener la acción principal.
 */
function ensureMonitoringTables(mysqli $conn): void
{
    static $initialized = false;
    if ($initialized) { return; }
    $initialized = true;

    try {
        $conn->query("CREATE TABLE IF NOT EXISTS stazher_audit_log (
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
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        $conn->query("CREATE TABLE IF NOT EXISTS stazher_system_log (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            admin_id INT NULL,
            level ENUM('info','warning','error') NOT NULL DEFAULT 'info',
            source VARCHAR(80) NOT NULL,
            message VARCHAR(500) NOT NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY idx_system_log_created_at (created_at),
            KEY idx_system_log_level_created (level, created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    } catch (Throwable $exception) {
        error_log('Stazher: no se pudieron preparar las tablas de monitoreo.');
    }
}

function monitoringAdminId(): ?int
{
    $id = $_SESSION['admin'] ?? null;
    return is_numeric($id) && (int) $id > 0 ? (int) $id : null;
}

function monitoringClientIp(): ?string
{
    $ip = $_SERVER['REMOTE_ADDR'] ?? '';
    return filter_var($ip, FILTER_VALIDATE_IP) ? $ip : null;
}

function auditLog(mysqli $conn, string $action, string $module, ?string $entityType, ?int $entityId, string $detail): void
{
    try {
        ensureMonitoringTables($conn);
        $adminId = monitoringAdminId();
        $ip = monitoringClientIp();
        $action = mb_substr($action, 0, 80);
        $module = mb_substr($module, 0, 80);
        $entityType = $entityType === null ? null : mb_substr($entityType, 0, 80);
        $detail = mb_substr($detail, 0, 500);
        $stmt = $conn->prepare('INSERT INTO stazher_audit_log (admin_id, action, module, entity_type, entity_id, detail, ip_address) VALUES (?, ?, ?, ?, ?, ?, ?)');
        $stmt->bind_param('isssiss', $adminId, $action, $module, $entityType, $entityId, $detail, $ip);
        $stmt->execute();
        $stmt->close();
    } catch (Throwable $exception) {
        error_log('Stazher: no se pudo registrar la auditoría.');
    }
}

function systemLog(mysqli $conn, string $level, string $source, string $message): void
{
    try {
        ensureMonitoringTables($conn);
        if (!in_array($level, array('info', 'warning', 'error'), true)) { $level = 'info'; }
        $adminId = monitoringAdminId();
        $source = mb_substr($source, 0, 80);
        $message = mb_substr($message, 0, 500);
        $stmt = $conn->prepare('INSERT INTO stazher_system_log (admin_id, level, source, message) VALUES (?, ?, ?, ?)');
        $stmt->bind_param('isss', $adminId, $level, $source, $message);
        $stmt->execute();
        $stmt->close();
    } catch (Throwable $exception) {
        error_log('Stazher: no se pudo registrar el log del sistema.');
    }
}
