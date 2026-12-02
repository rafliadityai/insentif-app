<?php
$file = 'C:\xampp\htdocs\experimen\insentif-app\lib.php';
$content = file_get_contents($file);
// Fix: replacement must be "&" (entity), not "&" (raw char)
$content = str_replace("'&'", "'&'", $content);
file_put_contents($file, $content);
echo "Fixed\n";