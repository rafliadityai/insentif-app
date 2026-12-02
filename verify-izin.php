<?php
require_once 'vendor/autoload.php';
$reader = new \PhpOffice\PhpSpreadsheet\Reader\Xlsx();
$ss = $reader->load('C:\xampp\htdocs\experimen\insentif-app\output\26-08 NON FDR - hasil olahan_20261202_021753.xlsx');

echo "Sheet names (in order):\n";
foreach ($ss->getAllSheets() as $i => $sheet) {
    echo "  $i: " . $sheet->getTitle() . " (rows: " . $sheet->getHighestRow() . ")\n";
}

// Check IZIN - should have data from absen file
$sh = $ss->getSheetByName('IZIN');
echo "\nIZIN (first 10 rows):\n";
for ($r = 1; $r <= min(10, $sh->getHighestRow()); $r++) {
    $row = [];
    for ($c = 'A'; $c <= 'E'; $c++) {
        $cell = $sh->getCell($c . $r);
        $row[] = $cell->getValue();
    }
    echo "  Row $r: " . implode(" | ", $row) . "\n";
}