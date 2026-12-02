<?php
require __DIR__ . '/lib.php';
$xml = file_get_contents('C:\xampp\htdocs\experimen\insentif\sadix osram 2w.xls');
echo "Original length: " . strlen($xml) . "\n";

// Test lib's sanitization (copy the logic)
$xml2 = $xml;
$xml2 = preg_replace('/&(?!(?:amp|lt|gt|quot|apos|#\d+|#x[0-9a-fA-F]+);)/', '&', $xml2);
echo "After lib sanitize: " . strlen($xml2) . "\n";

// Check raw &
if (preg_match('/&(?!(?:amp|lt|gt|quot|apos|#\d+|#x[0-9a-fA-F]+);)/', $xml2)) {
    echo "STILL has raw &\n";
} else {
    echo "NO raw &\n";
}

// Try loading
libxml_use_internal_errors(true);
$sx = simplexml_load_string($xml2);
if ($sx === false) {
    echo "Failed to load\n";
    foreach (libxml_get_errors() as $e) echo "  " . $e->message . "\n";
} else {
    echo "Loaded OK!\n";
}
libxml_clear_errors();