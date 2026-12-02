<?php
require_once 'vendor/autoload.php';
$reader = new \PhpOffice\PhpSpreadsheet\Reader\Xlsx();
$ss = $reader->load('C:\xampp\htdocs\experimen\insentif-app\output\26-08 NON FDR - hasil olahan_20261202_021335.xlsx');

$sh = $ss->getSheetByName('Sheet1');
echo "Sheet1 (first 5 rows, A-H):\n";
for ($r = 1; $r <= min(5, $sh->getHighestRow()); $r++) {
    $row = [];
    for ($c = 'A'; $c <= 'H'; $c++) {
        $cell = $sh->getCell($c . $r);
        $row[] = $cell->getValue();
    }
    echo "  Row $r: " . implode(" | ", $row) . "\n";
}