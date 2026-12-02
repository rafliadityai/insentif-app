<?php
require_once 'vendor/autoload.php';

$ss = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
$sh = $ss->getActiveSheet();

function putRow($sheet, $rowIdx, $values, $style, $dateCols = [], $jamCols = [], $offset = 0) {
    foreach ($values as $c => $val) {
        $colLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($c + 1 + $offset);
        $cell = $sheet->getCell($colLetter . $rowIdx);
        if ($val !== null && $val !== '') $cell->setValue($val);
        echo "c=$c, offset=$offset -> index=" . ($c + 1 + $offset) . " -> col=$colLetter, val=" . json_encode($val) . "\n";
    }
}

putRow($sh, 1, ['No', 'Date Note', 'Salesman Name', 'Type', 'Jam', 'Description'], [], [], [], 1);
putRow($sh, 2, [1, '04/08/2026', 'BDG-FDR-02', 'LAINNYA', '14:51:59', 'Test desc'], [], [], [], 1);

echo "\nResult row 1:\n";
for ($c = 'A'; $c <= 'H'; $c++) {
    $val = $sh->getCell($c . '1')->getValue();
    echo "$c: " . json_encode($val) . "\n";
}
echo "\nResult row 2:\n";
for ($c = 'A'; $c <= 'H'; $c++) {
    $val = $sh->getCell($c . '2')->getValue();
    echo "$c: " . json_encode($val) . "\n";
}