<?php
$c = file_get_contents('C:\xampp\htdocs\experimen\insentif-app\lib.php');
$pos = strpos($c, 'foreach ($salesmenOrder as $sm) {');
$pos2 = strpos($c, 'foreach ($salesmenOrder as $sm) {', $pos + 1);
if ($pos2 !== false) {
    echo substr($c, $pos2, 800);
}