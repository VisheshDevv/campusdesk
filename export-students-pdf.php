<?php
session_start();
include('includes/dbconnection.php');
include('includes/auth_guard.php');

require('fpdf/fpdf.php');

$sql = "SELECT StudentName, StudentEmail, StudentClass, Gender, StuID, ContactNumber, DateofAdmission FROM tblstudent";
$query = $dbh->prepare($sql);
$query->execute();
$students = $query->fetchAll(PDO::FETCH_ASSOC);

$pdf = new FPDF('L', 'mm', 'A4');
$pdf->AddPage();

// Title
$pdf->SetFont('Arial', 'B', 16);
$pdf->Cell(0, 10, utf8_decode('CampusDesk — Student Records'), 0, 1, 'C');
$pdf->SetFont('Arial', '', 11);
$pdf->Cell(0, 7, utf8_decode('Generated on: ' . date('Y-m-d H:i')), 0, 1, 'C');
$pdf->Ln(4);

// Header styling
$pdf->SetFont('Arial', 'B', 10);
$pdf->SetFillColor(79, 70, 229);   // Indigo-ish
$pdf->SetTextColor(255, 255, 255);
$pdf->SetDrawColor(220, 220, 220);

$headers = ['#', 'StuID', 'Name', 'Email', 'Class', 'Gender', 'Contact', 'Admission Date'];
$widths  = [10, 30, 55, 75, 30, 22, 35, 35];

foreach ($headers as $i => $h) {
  $pdf->Cell($widths[$i], 8, utf8_decode($h), 1, 0, 'C', true);
}
$pdf->Ln();

// Reset text color for rows
$pdf->SetFont('Arial', '', 9);
$pdf->SetTextColor(30, 30, 30);

$fill = false;
$rowIndex = 1;

foreach ($students as $s) {
  if ($fill) {
    $pdf->SetFillColor(245, 247, 255);
  } else {
    $pdf->SetFillColor(255, 255, 255);
  }

  $pdf->Cell($widths[0], 7, (string)$rowIndex, 1, 0, 'C', true);
  $pdf->Cell($widths[1], 7, utf8_decode((string)$s['StuID']), 1, 0, 'L', true);
  $pdf->Cell($widths[2], 7, utf8_decode((string)$s['StudentName']), 1, 0, 'L', true);
  $pdf->Cell($widths[3], 7, utf8_decode((string)$s['StudentEmail']), 1, 0, 'L', true);
  $pdf->Cell($widths[4], 7, utf8_decode((string)$s['StudentClass']), 1, 0, 'C', true);
  $pdf->Cell($widths[5], 7, utf8_decode((string)$s['Gender']), 1, 0, 'C', true);
  $pdf->Cell($widths[6], 7, utf8_decode((string)$s['ContactNumber']), 1, 0, 'L', true);
  $pdf->Cell($widths[7], 7, utf8_decode((string)$s['DateofAdmission']), 1, 0, 'C', true);
  $pdf->Ln();

  $fill = !$fill;
  $rowIndex++;
}

$pdf->Output('campusdesk_students_' . date('Y-m-d') . '.pdf', 'D');
exit;
?>
