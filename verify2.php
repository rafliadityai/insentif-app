<?php
require_once 'vendor/autoload.php';
$reader = new \PhpOffice\PhpSpreadsheet\Reader\Xlsx();
$ss = $reader->load('C:\xampp\htdocs\experimen\insentif-app\output_test.xlsx');

// Check Durasi header (row 5, columns C-I)
$sh = $ss->getSheetByName('Durasi dibawah 8 Menit');
echo "Durasi header (row 5, C-I):\n";
for ($c = 'C'; $c <= 'I'; $c++) {
    $cell = $sh->getCell($c . '5');
    echo "  $c: " . $cell->getValue() . "\n";
}
echo "Highest column: " . $sh->getHighestColumn() . "\n";

// Check IZIN header (row 4, columns A-E)
$sh = $ss->getSheetByName('IZIN');
echo "\nIZIN header (row 4, A-E):\n";
for ($c = 'A'; $c <= 'E'; $c++) {
    $cell = $sh->getCell($c . '4');
    echo "  $c: " . $cell->getValue() . "\n";
}
echo "Highest column: " . $sh->getHighestColumn() . "\n";

// Check NOT VISIT header (row 5, columns C-I)
$sh = $ss->getSheetByName('NOT VISIT');
echo "\nNOT VISIT header (row 5, C-I):\n";
for ($c = 'C'; $c <= 'I'; $c++) {
    $cell = $sh->getCell($c . '5');
    echo "  $c: " . $cell->getValue() . "\n";
}