<?php
// Fix lib.php - replacement must be "&" entity (5 chars)
$file = 'C:\xampp\htdocs\experimen\insentif-app\lib.php';
$content = file_get_contents($file);
// The current line has '&' (1 char) as replacement
// We need '&' (5 chars) - in PHP source that's written as '&'
$content = str_replace(
    "preg_replace('/&(?!(?:amp|lt|gt|quot|apos|#\d+|#x[0-9a-fA-F]+);)/', '&', \$xml);",
    "preg_replace('/&(?!(?:amp|lt|gt|quot|apos|#\d+|#x[0-9a-fA-F]+);)/', '&', \$xml);",
    $content
);
file_put_contents($file, $content);
echo "Fixed lib.php\n";