<?php
$c = file_get_contents('C:\xampp\htdocs\experimen\insentif-app\lib.php');
$pos = strpos($c, 'Sheet2 (Sales Note)');
if ($pos !== false) {
    echo substr($c, $pos, 800);
}