<?php
// Fix the lib.php sanitization
$file = 'C:\xampp\htdocs\experimen\insentif-app\lib.php';
$content = file_get_contents($file);
// Fix: replacement should be literal "&" (5 chars)
$content = preg_replace(
    "/preg_replace\('\&\(?\!\(?:\:amp\|\:lt\|\:gt\|\:quot\|\:apos\|\#\d+\|\#x\[0-9a-fA-F\]+\);\)/', '.*?'\)/",
    "preg_replace('/&(?!(?:amp|lt|gt|quot|apos|#\d+|#x[0-9a-fA-F]+);)/', '&', \$xml)",
    $content
);
file_put_contents($file, $content);
echo "Fixed\n";