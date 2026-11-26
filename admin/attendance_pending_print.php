<?php
include 'includes/session.php';

$query = $conn->query("SELECT e.employee_id AS empid, e.firstname, e.lastname, a.date AS record_date, 'Marcación sin salida registrada' AS reason FROM attendance a INNER JOIN employees e ON e.id = a.employee_id WHERE a.time_in IS NOT NULL AND a.time_in <> '00:00:00' AND (a.time_out IS NULL OR a.time_out = '00:00:00') ORDER BY a.date DESC, e.lastname ASC, e.firstname ASC");
$recordsReportRows = $query->fetch_all(MYSQLI_ASSOC);
$recordsReportTitle = 'MARCACIONES PENDIENTES DE SALIDA';
$recordsReportDateLabel = 'Fecha de entrada';
$recordsReportFilename = 'Marcaciones_Pendientes.pdf';
$recordsReportDestination = 'I';
require __DIR__ . '/includes/records_report_pdf.php';
