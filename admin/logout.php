<?php
session_start();
require_once 'includes/conn.php';
require_once 'includes/audit.php';
auditLog($conn, 'CIERRE_SESION', 'Autenticación', 'admin', monitoringAdminId(), 'Cierre de sesión administrativo.');
systemLog($conn, 'info', 'Autenticación', 'Un administrador cerró sesión.');
session_destroy();
header('Location: index.php');
exit;
