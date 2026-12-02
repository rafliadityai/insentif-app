<?php
$c = file_get_contents('C:\xampp\htdocs\experimen\insentif-app\lib.php');
$pos = strpos($c, 'NOT VISIT');
if ($pos !== false) {
    // Find the second occurrence (the sheet creation)
    $pos2 = strpos($c, 'NOT VISIT', $pos + 1);
    if ($pos2 !== false) {
        echo substr($c, $pos2, 800);
    }
}