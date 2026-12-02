<?php
require 'vendor/autoload.php';

$file = 'C:\xampp\htdocs\experimen\insentif\26-08 NON FDR - Copy.xlsx';
$spreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($file);

foreach ($spreadsheet->getAllSheets() as $sheet) {
    $title = $sheet->getTitle();
    echo "=== Sheet: $title ===\n";
    $highestRow = $sheet->getHighestRow();
    $highestCol = $sheet->getHighestColumn();
    echo "Range: A1:$highestCol$highestRow\n";
    
    // Print first 10 rows
    for ($row = 1; $row <= min(10, $highestRow); $row++) {
        $vals = [];
        for ($col = 'A'; $col <= $highestCol; $col++) {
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
    echo "\n";
}