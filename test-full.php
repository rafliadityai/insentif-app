<?php
require_once 'lib.php';
$sadixFile = 'C:\xampp\htdocs\experimen\insentif\sadix osram 2w.xls';
$absenFile = 'C:\xampp\htdocs\experimen\insentif\absen untuk insentif Okt 2026.xlsx';
$outFile = 'C:\xampp\htdocs\experimen\insentif-app\output_test.xlsx';

try {
    $rows = parseSadix($sadixFile);
    echo "Parsed sadix: " . count($rows) . " rows\n";
    $grandMax = buildOutput($rows, $absenFile, $outFile);
    echo "Output saved to $outFile\n";
    echo "Grand Max: $grandMax\n";
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
    echo $e->getTraceAsString() . "\n";
}