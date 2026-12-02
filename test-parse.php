<?php
require_once 'lib.php';
try {
    $rows = parseSadix('C:\xampp\htdocs\experimen\insentif\sadix osram 2w.xls');
    echo "Parsed OK! Rows: " . count($rows) . "\n";
    if (count($rows) > 4) {
        echo "Header: " . implode(" | ", $rows[4]) . "\n";
        echo "First data: " . implode(" | ", $rows[5]) . "\n";
    }
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}