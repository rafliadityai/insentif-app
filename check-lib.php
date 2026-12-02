<?php
$file = 'C:\xampp\htdocs\experimen\insentif-app\lib.php';
$content = file_get_contents($file);
$pos = strpos($content, 'preg_replace');
if ($pos !== false) {
    $line = substr($content, $pos, 100);
    echo "Line: " . json_encode($line) . "\n";
    
    // Find the replacement part - after the second comma
    $parts = explode("','", $line);
    if (count($parts) >= 3) {
        $replacement = $parts[2];
        $replacement = substr($replacement, 0, strpos($replacement, "')"));
        echo "Replacement: " . json_encode($replacement) . "\n";
        echo "Replacement length: " . strlen($replacement) . "\n";
        echo "Replacement bytes: ";
        for ($i = 0; $i < strlen($replacement); $i++) {
            echo sprintf("%02X ", ord($replacement[$i]));
        }
        echo "\n";
    }
}