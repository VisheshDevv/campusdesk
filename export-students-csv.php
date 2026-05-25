<?php
session_start();
include('includes/dbconnection.php');
include('includes/auth_guard.php');

$sql = "SELECT StudentName, StudentEmail, StudentClass, Gender, DOB, StuID, FatherName, MotherName, ContactNumber, Address, DateofAdmission FROM tblstudent";
$query = $dbh->prepare($sql);
$query->execute();

header('Content-Type: text/csv');
header('Content-Disposition: attachment; filename="campusdesk_students_' . date('Y-m-d') . '.csv"');

$out = fopen('php://output', 'w');

fputcsv($out, [
  'StudentName',
  'StudentEmail',
  'StudentClass',
  'Gender',
  'DOB',
  'StuID',
  'FatherName',
  'MotherName',
  'ContactNumber',
  'Address',
  'DateofAdmission'
]);

while ($row = $query->fetch(PDO::FETCH_ASSOC)) {
  fputcsv($out, [
    $row['StudentName'],
    $row['StudentEmail'],
    $row['StudentClass'],
    $row['Gender'],
    $row['DOB'],
    $row['StuID'],
    $row['FatherName'],
    $row['MotherName'],
    $row['ContactNumber'],
    $row['Address'],
    $row['DateofAdmission']
  ]);
}

fclose($out);
exit;
?>
