<?php
include 'includes/session.php';
if (empty($_SESSION['admin'])) { exit; }

$fromValue = $_GET['from'] ?? '';
$toValue = $_GET['to'] ?? '';
$parseDate = static function ($value) {
    if (!is_string($value) || !preg_match('/^\d{4}-\d{2}-\d{2}$/D', $value)) { return false; }
    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
    return $date && $date->format('Y-m-d') === $value ? $date : false;
};

$reportFrom = $parseDate($fromValue);
// Cuando no se indica "Hasta", el reporte conserva el comportamiento de un solo día.
$reportTo = $toValue === '' ? $reportFrom : $parseDate($toValue);
if (!$reportFrom || !$reportTo || $reportFrom > $reportTo) {
    $_SESSION['date_notice'] = 'Seleccione la fecha desde para generar el reporte.';
    if ($reportFrom && $toValue !== '') {
        $_SESSION['date_notice'] = 'La fecha desde debe ser anterior o igual a la fecha hasta.';
    }
    header('Location: attendance.php');
    exit;
}

session_write_close();
$reportToValue = $toValue === '' ? $fromValue : $toValue;
$attendanceReportPeriod = $reportFrom == $reportTo
    ? 'Fecha: ' . $reportFrom->format('d/m/Y')
    : 'Del ' . $reportFrom->format('d/m/Y') . ' al ' . $reportTo->format('d/m/Y');
$sql = "SELECT e.id AS intern_id, e.employee_id, e.firstname, e.lastname,
        a.date, a.time_in, a.time_out, a.status2,
        " . attendanceSecondsSql('a') . " AS duration_seconds
        FROM attendance a JOIN employees e ON e.id = a.employee_id
        WHERE a.time_in IS NOT NULL AND a.time_in <> '00:00:00'
          AND a.time_out IS NOT NULL AND a.time_out <> '00:00:00'
          AND a.date BETWEEN ? AND ?
        ORDER BY a.date ASC, e.lastname ASC, e.firstname ASC, a.time_in ASC";
$statement = $conn->prepare($sql);
$statement->bind_param('ss', $fromValue, $reportToValue);
$statement->execute();
$attendanceReportRows = $statement->get_result()->fetch_all(MYSQLI_ASSOC);
$statement->close();
$attendanceReportDestination = 'I';
$attendanceReportFilename = 'Reporte_Asistencia_' . $reportFrom->format('Y-m-d')
    . ($reportFrom == $reportTo ? '' : '_a_' . $reportTo->format('Y-m-d')) . '.pdf';
require __DIR__ . '/includes/attendance_report_pdf.php';
