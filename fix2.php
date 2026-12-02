<?php
// Fix the lib.php sanitization - replacement must be literal "&"
$file = 'C:\xampp\htdocs\experimen\insentif-app\lib.php';
$content = file_get_contents($file);
$content = str_replace("'&'", "'&'", $content);
file_put_contents($file, $content);
echo "Fixed\n";