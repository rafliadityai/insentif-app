<?php
require_once 'vendor/autoload.php';
for ($i = 1; $i <= 10; $i++) {
    $col = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($i);
    echo "$i -> $col\n";
}