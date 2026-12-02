<?php
$c = file_get_contents('C:\xampp\htdocs\experimen\insentif-app\lib.php');
$pos = strpos($c, 'Durasi dibawah 8 Menit');
if ($pos !== false) {
    echo substr($c, $pos, 800);
}