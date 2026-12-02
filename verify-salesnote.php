<?php
require_once 'vendor/autoload.php';
$reader = new \PhpOffice\PhpSpreadsheet\Reader\Xlsx();
$ss = $reader->load('C:\xampp\htdocs\experimen\insentif-app\output\26-08 NON FDR - hasil olahan_20261202_022801.xlsx');

echo "Sheet names (in order):\n";
foreach ($ss->getAllSheets() as $i => $sheet) {
    echo "  $i: " . $sheet->getTitle() . " (rows: " . $sheet->getHighestRow() . ")\n";
}

// Check Sheet2 (Sales Note)
$sh = $ss->getSheetByName('Sheet2');
echo "\nSheet2 (Sales Note) - first 15 rows:\n";
for ($r = 1; $r <= min(15, $sh->getHighestRow()); $r++) {
    $row = [];
    for ($c = 'B'; $c <= 'G'; $c++) {
        $cell = $sh->getCell($c . $r);
        $row[] = $cell->getValue();
    }
    echo "  Row $r: " . implode(" | ", $row) . "\n";
}

// Check KET IT columns are empty
$sh = $ss->getSheetByName('CHECK OUT DIBAWAH 1600');
echo "\nCHECK OUT - first 5 rows:\n";
for ($r = 1; $r <= min(5, $sh->getHighestRow()); $r++) {
    $row = [];
    for ($c = 'B'; $c <= 'F'; $c++) {
        $cell = $sh->getCell($c . $r);
        $row[] = $cell->getValue();
    }
    echo "  Row $r: " . implode(" | ", $row) . "\n";
}

$sh = $ss->getSheetByName('IZIN');
echo "\nIZIN - first 5 rows:\n";
for ($r = 1; $r <= min(5, $sh->getHighestRow()); $r++) {
    $row = [];
    for ($c = 'A'; $c <= 'E'; $c++) {
        $cell = $sh->getCell($c . $r);
        $row[] = $cell->getValue();
    }
    echo "  Row $r: " . implode(" | ", $row) . "\n";
}