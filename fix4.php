<?php
$file = 'C:\xampp\htdocs\experimen\insentif-app\lib.php';
$content = file_get_contents($file);
echo "File length: " . strlen($content) . "\n";

// Find the preg_replace line
$pos = strpos($content, 'preg_replace');
if ($pos !== false) {
    $line = substr($content, $pos, 100);
    echo "Line: " . json_encode($line) . "\n";
    
    // Check the replacement part
    $pos2 = strpos($line, "','");
    if ($pos2 !== false) {
        $replacement = substr($line, $pos2 + 2, 10);
        echo "Replacement: " . json_encode($replacement) . "\n";
        echo "Replacement bytes: ";
        for ($i = 0; $i < strlen($replacement); $i++) {
            echo sprintf("%02X ", ord($replacement[$i]));
        }
        echo "\n";
    }
}

// Now fix it properly - replace the entire preg_replace line
$old = "preg_replace('/&(?!(?:amp|lt|gt|quot|apos|#\d+|#x[0-9a-fA-F]+);)/', '&', \$xml);";
$new = "preg_replace('/&(?!(?:amp|lt|gt|quot|apos|#\d+|#x[0-9a-fA-F]+);)/', '&', \$xml);";
if (strpos($content, $old) !== false) {
    $content = str_replace($old, $new, $content);
    file_put_contents($file, $content);
    echo "Replaced using exact match\n";
} else {
    echo "Old pattern not found, trying alternative...\n";
    // The file might have the literal & character
    $content = preg_replace(
        "/preg_replace\('\&\(?\!\(?:\:amp\|\:lt\|\:gt\|\:quot\|\:apos\|\#\d+\|\#x\[0-9a-fA-F\]+\);\)/', '.*?'\)/",
        "preg_replace('/&(?!(?:amp|lt|gt|quot|apos|#\d+|#x[0-9a-fA-F]+);)/', '&', \$xml)",
        $content
    );
    file_put_contents($file, $content);
    echo "Replaced using regex\n";
}