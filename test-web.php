<?php
require_once 'lib.php';
$outDir = __DIR__ . '/output';

$sadixPath = 'C:\xampp\htdocs\experimen\insentif\sadix osram 2w.xls';
$salesNotePath = 'C:\xampp\htdocs\experimen\insentif\CPN.SalesNote_tmp_di1itsupport3_134406518151287338.xls';

$stamp = date('Ymd_His');
$outName = '26-08 NON FDR - hasil olahan_' . $stamp . '.xlsx';
$outPath = $outDir . '/' . $outName;

try {
    $sadixRows = parseSadix($sadixPath);
    buildOutput($sadixRows, $salesNotePath, $outPath);
    echo "Success! Output: $outPath\n";
} catch (Throwable $e) {
    echo "Error: " . $e->getMessage() . "\n";
    echo $e->getTraceAsString() . "\n";
}