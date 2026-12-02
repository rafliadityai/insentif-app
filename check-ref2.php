<?php
require 'vendor/autoload.php';

$file = 'C:\xampp\htdocs\experimen\insentif\26-08 NON FDR - Copy.xlsx';
$spreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($file);

// Check CHECK OUT sheet more thoroughly
$sheet = $spreadsheet->getSheetByName('CHECK OUT DIBAWAH 1600');
$highestRow = $sheet->getHighestRow();
echo "=== CHECK OUT DIBAWAH 1600 (all rows) ===\n";
for ($row = 1; $row <= $highestRow; $row++) {
    $vals = [];
    for ($col = 'B'; $col <= 'F'; $col++) {
        $cell = $sheet->getCell($col . $row);
        $val = $cell->getValue();
        if ($val !== null && $val !== '') {
            $vals[$col] = $val;
        }
    }
    if (!empty($vals)) {
        echo "Row $row: " . json_encode($vals) . "\n";
    }
}

// Check Sheet3 pivot more thoroughly
$sheet = $spreadsheet->getSheetByName('Sheet3');
$highestRow = $sheet->getHighestRow();
echo "\n=== Sheet3 (all rows) ===\n";
for ($row = 1; $row <= $highestRow; $row++) {
    $vals = [];
    for ($col = 'A'; $col <= 'B'; $col++) {
        $cell = $sheet->getCell($col . $row);
        $val = $cell->getValue();
        if ($val !== null && $val !== '') {
            $vals[$col] = $val;
        }
    }
    if (!empty($vals)) {
        echo "Row $row: " . json_encode($vals) . "\n";
    }
}

// Check Sheet1 header and some data
$sheet = $spreadsheet->getSheetByName('Sheet1');
$highestRow = $sheet->getHighestRow();
$highestCol = $sheet->getHighestColumn();
echo "\n=== Sheet1 header row 5 ===\n";
$vals = [];
for ($col = 'A'; $col <= $highestCol; $col++) {
    $cell = $sheet->getCell($col . '5');
    $val = $cell->getValue();
    if ($val !== null && $val !== '') {
        $vals[$col] = $val;
    }
}
echo json_encode($vals) . "\n";