<?php
include 'includes/session.php';
require_once 'includes/audit.php';
require_once __DIR__ . '/includes/report_theme.php';
ensureMonitoringTables($conn);

$type = $_GET['type'] ?? '';
if (!in_array($type, array('audit', 'logs'), true)) { http_response_code(400); exit('Reporte no válido.'); }

if ($type === 'audit') {
    $title = 'REPORTE DE AUDITORÍA';
    $filename = 'Reporte_Auditoria.pdf';
    $columnSpecs = array(array(.05, 'N°', 'C'), array(.15, 'Fecha y hora', 'C'), array(.16, 'Usuario', 'L'), array(.14, 'Acción', 'L'), array(.11, 'Módulo', 'L'), array(.29, 'Detalle', 'L'), array(.10, 'IP', 'C'));
    $query = $conn->query("SELECT l.*, TRIM(CONCAT(COALESCE(a.firstname, ''), ' ', COALESCE(a.lastname, ''))) AS admin_name FROM stazher_audit_log l LEFT JOIN admin a ON a.id = l.admin_id ORDER BY l.id DESC LIMIT 500");
    $rows = $query->fetch_all(MYSQLI_ASSOC);
    $values = static function (array $row, int $number): array { return array((string) $number, date('d/m/Y H:i:s', strtotime($row['created_at'])), $row['admin_name'] ?: 'Sistema / página pública', $row['action'], $row['module'], $row['detail'], $row['ip_address'] ?: 'No disponible'); };
} else {
    $title = 'REPORTE DE LOGS DEL SISTEMA';
    $filename = 'Reporte_Logs_Sistema.pdf';
    $columnSpecs = array(array(.05, 'N°', 'C'), array(.16, 'Fecha y hora', 'C'), array(.12, 'Nivel', 'C'), array(.15, 'Origen', 'L'), array(.32, 'Mensaje', 'L'), array(.20, 'Usuario', 'L'));
    $query = $conn->query("SELECT l.*, TRIM(CONCAT(COALESCE(a.firstname, ''), ' ', COALESCE(a.lastname, ''))) AS admin_name FROM stazher_system_log l LEFT JOIN admin a ON a.id = l.admin_id ORDER BY l.id DESC LIMIT 500");
    $rows = $query->fetch_all(MYSQLI_ASSOC);
    $values = static function (array $row, int $number): array { return array((string) $number, date('d/m/Y H:i:s', strtotime($row['created_at'])), strtoupper($row['level']), $row['source'], $row['message'], $row['admin_name'] ?: 'Sistema / página pública'); };
}

$pdf = new StazherReportPdf('L', 'mm', 'LETTER', true, 'UTF-8', false);
$pdf->SetCreator('STAZHER');
$pdf->SetTitle($title);
$pdf->SetMargins(12, 43, 12);
$pdf->SetAutoPageBreak(true, 33);
$pdf->setPrintHeader(true);
$pdf->setPrintFooter(true);
$pdf->SetFooterMargin(8);
$pdf->AddPage();
$pdf->addLetterheadBackground();
$pdf->reportTitle($title);

$tableLeft = 12;
$tableWidth = $pdf->getPageWidth() - ($tableLeft * 2);
$pageBottom = $pdf->getPageHeight() - 33;
$columnWidths = array_map(static function ($column) use ($tableWidth) { return $column[0] * $tableWidth; }, $columnSpecs);
$tableY = 63;
$drawHeader = static function () use ($pdf, $columnSpecs, $columnWidths, $tableLeft, &$tableY): void {
    $height = 8;
    $x = $tableLeft;
    foreach ($columnSpecs as $index => $column) {
        $numberColumn = $index === 0;
        $pdf->SetFillColor($numberColumn ? 255 : 10, $numberColumn ? 206 : 63, $numberColumn ? 0 : 120);
        $pdf->SetTextColor($numberColumn ? 10 : 255, $numberColumn ? 63 : 255, $numberColumn ? 120 : 255);
        $pdf->SetDrawColor(210, 221, 232);
        $pdf->SetLineWidth(.25);
        $pdf->Rect($x, $tableY, $columnWidths[$index], $height, 'DF');
        $pdf->SetFont('helvetica', 'B', 7);
        $pdf->MultiCell($columnWidths[$index], $height, $column[1], 0, 'C', false, 0, $x, $tableY, true, 0, false, false, $height, 'M', true);
        $x += $columnWidths[$index];
    }
    $tableY += $height;
};

$pdf->SetTextColor(88, 112, 139);
$pdf->SetFont('helvetica', '', 7);
$pdf->SetXY($tableLeft, 57);
$pdf->Cell($tableWidth, 3, 'Generado el ' . date('d/m/Y H:i'), 0, 0, 'R');
$drawHeader();

foreach ($rows as $index => $row) {
    $rowValues = $values($row, $index + 1);
    $pdf->SetFont('helvetica', '', 7.1);
    $rowHeight = 7;
    foreach ($rowValues as $columnIndex => $value) { $rowHeight = max($rowHeight, $pdf->getStringHeight($columnWidths[$columnIndex] - 2, $value, true, false) + 1.4); }
    if ($tableY + $rowHeight > $pageBottom) {
        $pdf->AddPage();
        $pdf->SetY(50);
        $tableY = $pdf->GetY();
        $drawHeader();
    }
    $x = $tableLeft;
    foreach ($rowValues as $columnIndex => $value) {
        $shade = $index % 2 ? array(234, 243, 250) : array(255, 255, 255);
        if ($columnIndex === 0) { $shade = array(255, 248, 217); }
        $pdf->SetFillColor($shade[0], $shade[1], $shade[2]);
        $pdf->SetDrawColor(210, 221, 232);
        $pdf->SetLineWidth(.25);
        $pdf->Rect($x, $tableY, $columnWidths[$columnIndex], $rowHeight, 'DF');
        $pdf->SetTextColor($columnIndex === 0 ? 10 : 25, $columnIndex === 0 ? 63 : 46, $columnIndex === 0 ? 120 : 72);
        $pdf->SetFont('helvetica', $columnIndex === 0 ? 'B' : '', 7.1);
        $pdf->MultiCell($columnWidths[$columnIndex], $rowHeight, $value, 0, $columnSpecs[$columnIndex][2], false, 0, $x, $tableY, true, 0, false, false, $rowHeight, 'M', true);
        $x += $columnWidths[$columnIndex];
    }
    $tableY += $rowHeight;
}

if (!$rows) {
    $pdf->SetFillColor(248, 250, 252);
    $pdf->SetDrawColor(210, 221, 232);
    $pdf->SetTextColor(92, 113, 135);
    $pdf->SetFont('helvetica', '', 8);
    $pdf->MultiCell($tableWidth, 9, 'No hay registros disponibles.', 1, 'C', true, 0, $tableLeft, $tableY, true, 0, false, true, 9, 'M', true);
}

$pdf->Output($filename, 'I');
