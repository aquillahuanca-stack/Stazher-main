<?php
require_once __DIR__ . '/report_theme.php';

$pdf = new StazherReportPdf('L', 'mm', 'LETTER', true, 'UTF-8', false);
$pdf->SetCreator('STAZHER');
$pdf->SetTitle($recordsReportTitle);
$pdf->SetMargins(14, 43, 14);
$pdf->SetAutoPageBreak(true, 33);
$pdf->setPrintHeader(true);
$pdf->setPrintFooter(true);
$pdf->SetFooterMargin(8);
$pdf->AddPage();
$pdf->addLetterheadBackground();
$pdf->reportTitle($recordsReportTitle);

$tableLeft = 14;
$tableWidth = $pdf->getPageWidth() - ($tableLeft * 2);
$pageBottom = $pdf->getPageHeight() - 33;
$columnSpecs = array(
    array(.05, 'N°', 'C'), array(.15, 'Código de pasante', 'C'), array(.25, 'Nombre del pasante', 'L'),
    array(.40, 'Razón o motivo', 'L'), array(.15, $recordsReportDateLabel, 'C')
);
$columnWidths = array_map(static function ($column) use ($tableWidth) { return $column[0] * $tableWidth; }, $columnSpecs);
$tableY = 63;

$drawHeader = static function () use ($pdf, $columnSpecs, $columnWidths, $tableLeft, &$tableY): void {
    $height = 8;
    $x = $tableLeft;
    foreach ($columnSpecs as $index => $column) {
        $isNumber = $index === 0;
        $pdf->SetFillColor($isNumber ? 255 : 10, $isNumber ? 206 : 63, $isNumber ? 0 : 120);
        $pdf->SetTextColor($isNumber ? 10 : 255, $isNumber ? 63 : 255, $isNumber ? 120 : 255);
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

foreach ($recordsReportRows as $index => $row) {
    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $row['record_date']);
    $values = array((string) ($index + 1), (string) $row['empid'], trim($row['lastname'] . ' ' . $row['firstname']), (string) $row['reason'], $date ? $date->format('d/m/Y') : (string) $row['record_date']);
    $pdf->SetFont('helvetica', '', 7.3);
    $rowHeight = 7;
    foreach ($values as $columnIndex => $value) { $rowHeight = max($rowHeight, $pdf->getStringHeight($columnWidths[$columnIndex] - 2, $value, true, false) + 1.4); }
    if ($tableY + $rowHeight > $pageBottom) {
        $pdf->AddPage();
        $pdf->SetY(50);
        $tableY = $pdf->GetY();
        $drawHeader();
    }
    $x = $tableLeft;
    foreach ($values as $columnIndex => $value) {
        $shade = $index % 2 ? array(234, 243, 250) : array(255, 255, 255);
        if ($columnIndex === 0) { $shade = array(255, 248, 217); }
        $pdf->SetFillColor($shade[0], $shade[1], $shade[2]);
        $pdf->SetDrawColor(210, 221, 232);
        $pdf->SetLineWidth(.25);
        $pdf->Rect($x, $tableY, $columnWidths[$columnIndex], $rowHeight, 'DF');
        $pdf->SetTextColor($columnIndex === 0 ? 10 : 25, $columnIndex === 0 ? 63 : 46, $columnIndex === 0 ? 120 : 72);
        $pdf->SetFont('helvetica', $columnIndex === 0 ? 'B' : '', 7.3);
        $pdf->MultiCell($columnWidths[$columnIndex], $rowHeight, $value, 0, $columnSpecs[$columnIndex][2], false, 0, $x, $tableY, true, 0, false, false, $rowHeight, 'M', true);
        $x += $columnWidths[$columnIndex];
    }
    $tableY += $rowHeight;
}

if (!$recordsReportRows) {
    $pdf->SetFillColor(248, 250, 252);
    $pdf->SetDrawColor(210, 221, 232);
    $pdf->SetTextColor(92, 113, 135);
    $pdf->SetFont('helvetica', '', 8);
    $pdf->MultiCell($tableWidth, 9, 'No hay registros disponibles.', 1, 'C', true, 0, $tableLeft, $tableY, true, 0, false, true, 9, 'M', true);
}

$pdf->Output($recordsReportFilename, $recordsReportDestination ?? 'I');
