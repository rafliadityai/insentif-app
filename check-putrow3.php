<?php
$c = file_get_contents('C:\xampp\htdocs\experimen\insentif-app\lib.php');
$pos = strpos($c, 'Salesman Name');
if ($pos !== false) {
    // Find the putRow call before this
    $pos2 = strrpos(substr($c, 0, $pos), 'putRow');
    if ($pos2 !== false) {
        echo substr($c, $pos2, 200);
    }
}