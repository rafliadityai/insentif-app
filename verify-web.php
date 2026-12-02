<?php
require_once 'vendor/autoload.php';
$reader = new \PhpOffice\PhpSpreadsheet\Reader\Xlsx();
$ss = $reader->load('C:\xampp\htdocs\experimen\insentif-app\output\26-08 NON FDR - hasil olahan_20261202_021335.xlsx');

echo "Sheet names (in order):\n";
foreach ($ss->getAllSheets() as $i => $sheet) {
    echo "  $i: " . $sheet->getTitle() . " (rows: " . $sheet->getHighestRow() . ")\n";
}

// Check Sheet3
$sh = $ss->getSheetByName('Sheet3');
echo "\nSheet3 (first 10 rows):\n";
for ($r = 1; $r <= min(10, $sh->getHighestRow()); $r++) {
    $row = [];
    for ($c = 'A'; $c <= 'B'; $c++) {
        $cell = $sh->getCell($c . $r);
        $row[] = $cell->getValue();
    }
    echo "  Row $r: " . implode(" | ", $row) . "\n";
}

// Check CHECK OUT
$sh = $ss->getSheetByName('CHECK OUT DIBAWAH 1600');
echo "\nCHECK OUT (first 10 rows):\n";
for ($r = 1; $r <= min(10, $sh->getHighestRow()); $r++) {
    $row = [];
    for ($c = 'B'; $c <= 'F'; $c++) {
        $cell = $sh->getCell($c . $r);
        $row[] = $cell->getValue();
    }
    echo "  Row $r: " . implode(" | ", $row) . "\n";
}

// Check Durasi
$sh = $ss->getSheetByName('Durasi dibawah 8 Menit');
echo "\nDurasi (first 5 rows):\n";
for ($r = 1; $r <= min(5, $sh->getHighestRow()); $r++) {
    $row = [];
    for ($c = 'C'; $c <= 'I'; $c++) {
        $cell = $sh->getCell($c . $r);
        $row[] = $cell->getValue();
    }
    echo "  Row $r: " . implode(" | ", $row) . "\n";
}

// Check IZIN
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