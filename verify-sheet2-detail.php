<?php
require_once 'vendor/autoload.php';
$reader = new \PhpOffice\PhpSpreadsheet\Reader\Xlsx();
$ss = $reader->load('C:\xampp\htdocs\experimen\insentif-app\output\26-08 NON FDR - hasil olahan_20261202_023020.xlsx');

$sh = $ss->getSheetByName('Sheet2');
echo "Sheet2 - Row 4 (header), columns A-H:\n";
for ($c = 'A'; $c <= 'H'; $c++) {
    $cell = $sh->getCell($c . '4');
    $val = $cell->getValue();
    echo "  $c: " . json_encode($val) . "\n";
}
echo "\nRow 5 (first data), columns A-H:\n";
for ($c = 'A'; $c <= 'H'; $c++) {
    $cell = $sh->getCell($c . '5');
    $val = $cell->getValue();
    echo "  $c: " . json_encode($val) . "\n";
}