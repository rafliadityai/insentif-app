<?php
$xml = file_get_contents('C:\xampp\htdocs\experimen\insentif\CPN.SalesNote_tmp_di1itsupport3_134406518151287338.xls');
echo "Length: " . strlen($xml) . "\n";

// Check if it's XML
if (strpos($xml, '<?xml') === 0 || strpos($xml, '<Workbook') !== false) {
    echo "It's XML SpreadsheetML\n";
    $xml = preg_replace('/&(?!(?:amp|lt|gt|quot|apos|#\d+|#x[0-9a-fA-F]+);)/', chr(38).'amp;', $xml);
    $sx = simplexml_load_string($xml);
    if ($sx === false) {
        echo "Failed to parse\n";
    } else {
        $ns = 'urn:schemas-microsoft-com:office:spreadsheet';
        $sx->registerXPathNamespace('ss', $ns);
        foreach ($sx->Worksheet as $ws) {
            echo "Sheet: " . $ws['ss:Name'] . "\n";
            foreach ($ws->Table->Row as $row) {
                $cells = [];
                foreach ($row->Cell as $cell) {
                    $data = $cell->Data;
                    $val = $data === null ? null : (string)$data;
                    $cells[] = $val;
                }
                if (count($cells) > 0) {
                    echo implode(" | ", $cells) . "\n";
                }
            }
            break;
        }
    }
} else {
    echo "Not XML, might be binary .xls\n";
    // Check first bytes
    $bytes = substr($xml, 0, 20);
    echo "First bytes: ";
    for ($i = 0; $i < strlen($bytes); $i++) {
        echo sprintf("%02X ", ord($bytes[$i]));
    }
    echo "\n";
}