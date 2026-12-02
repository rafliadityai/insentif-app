<?php
$c = file_get_contents('C:\xampp\htdocs\experimen\insentif-app\lib.php');
$pos = strpos($c, 'Sales Note');
if ($pos !== false) {
    // Find the putRow for Sheet2 header
    $pos2 = strpos($c, 'putRow($sh, 4,', $pos);
    if ($pos2 !== false) {
        echo substr($c, $pos2, 200);
    }
}