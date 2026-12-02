<?php
require_once 'vendor/autoload.php';
$reader = new \PhpOffice\PhpSpreadsheet\Reader\Xlsx();
$ss = $reader->load('C:\xampp\htdocs\experimen\insentif-app\output_test.xlsx');

echo "Sheet names (in order):\n";
foreach ($ss->getAllSheets() as $i => $sheet) {
    echo "  $i: " . $sheet->getTitle() . " (rows: " . $sheet->getHighestRow() . ", cols: " . $sheet->getHighestColumn() . ")\n";
}

// Check Sheet3 (pivot)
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

// Check CHECK OUT sheet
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

// Check NOT VISIT
$sh = $ss->getSheetByName('NOT VISIT');
echo "\nNOT VISIT (first 5 rows):\n";
for ($r = 1; $r <= min(5, $sh->getHighestRow()); $r++) {
    $row = [];
    for ($c = 'C'; $c <= 'I'; $c++) {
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
    for ($c = 'C'; $c <= 'H'; $c++) {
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
    for ($c = 'C'; $c <= 'F'; $c++) {
        $cell = $sh->getCell($c . $r);
        $row[] = $cell->getValue();
    }
    echo "  Row $r: " . implode(" | ", $row) . "\n";
}

// Check Sheet1
$sh = $ss->getSheetByName('Sheet1');
echo "\nSheet1 (first 5 rows):\n";
for ($r = 1; $r <= min(5, $sh->getHighestRow()); $r++) {
    $row = [];
    for ($c = 'A'; $c <= 'G'; $c++) {
        $cell = $sh->getCell($c . $r);
        $row[] = $cell->getValue();
    }
    echo "  Row $r: " . implode(" | ", $row) . "\n";
}