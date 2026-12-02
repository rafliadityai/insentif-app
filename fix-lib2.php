<?php
// Fix lib.php - build the correct line programmatically
$file = 'C:\xampp\htdocs\experimen\insentif-app\lib.php';
$content = file_get_contents($file);

// The correct replacement string (5 chars: & a m p ;)
$entity = '&' . 'amp;';

// Build the new line
$newLine = "preg_replace('/&(?!(?:amp|lt|gt|quot|apos|#\d+|#x[0-9a-fA-F]+);)/', '$entity', \$xml);";

// Replace the old line
$content = preg_replace(
    "/preg_replace\('\&\(?\!\(?:\:amp\|\:lt\|\:gt\|\:quot\|\:apos\|\#\d+\|\#x\[0-9a-fA-F\]+\);\)/', '.*?'\)/",
    $newLine,
    $content
);

file_put_contents($file, $content);
echo "Fixed lib.php\n";

// Verify
$content2 = file_get_contents($file);
$pos = strpos($content2, 'preg_replace');
$line = substr($content2, $pos, 100);
echo "New line: " . json_encode($line) . "\n";