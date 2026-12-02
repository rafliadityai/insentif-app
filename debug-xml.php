<?php
$xml = file_get_contents('C:\xampp\htdocs\experimen\insentif\sadix osram 2w.xls');
echo "Original length: " . strlen($xml) . "\n";
echo "First 500 chars:\n" . substr($xml, 0, 500) . "\n\n";

// Test different sanitizations
$test1 = preg_replace('/&(?!(?:amp|lt|gt|quot|apos|#\d+|#x[0-9a-fA-F]+);)/', '&', $xml);
echo "After sanitize (&): " . strlen($test1) . "\n";
echo "First 500:\n" . substr($test1, 0, 500) . "\n\n";

// Check if there are raw & in the original
if (preg_match('/&(?!(?:amp|lt|gt|quot|apos|#\d+|#x[0-9a-fA-F]+);)/', $xml)) {
    echo "FOUND raw &\n";
} else {
    echo "NO raw &\n";
}

// Try loading
libxml_use_internal_errors(true);
$sx = simplexml_load_string($xml);
if ($sx === false) {
    echo "Original failed to load\n";
    foreach (libxml_get_errors() as $e) echo "  " . $e->message . "\n";
} else {
    echo "Original loaded OK\n";
}
libxml_clear_errors();

// Try with sanitization
$sx2 = simplexml_load_string($test1);
if ($sx2 === false) {
    echo "Sanitized failed to load\n";
    foreach (libxml_get_errors() as $e) echo "  " . $e->message . "\n";
} else {
    echo "Sanitized loaded OK\n";
}
libxml_clear_errors();