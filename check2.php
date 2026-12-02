<?php
$c = file_get_contents('C:\xampp\htdocs\experimen\insentif-app\lib.php');
$p = strpos($c, 'preg_replace');
echo substr($c, $p, 100);