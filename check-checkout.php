<?php
$c = file_get_contents('C:\xampp\htdocs\experimen\insentif-app\lib.php');
$pos = strpos($c, 'CHECK OUT DIBAWAH 1600');
if ($pos !== false) {
    echo substr($c, $pos, 800);
}