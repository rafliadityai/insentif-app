<?php
$xml = file_get_contents('C:\xampp\htdocs\experimen\insentif\sadix osram 2w.xls');

// Correct sanitization: replace raw & with &
$xml = preg_replace('/&(?!(?:amp|lt|gt|quot|apos|#\d+|#x[0-9a-fA-F]+);)/', '&', $xml);

echo "After correct sanitize: " . strlen($xml) . "\n";

// Check if raw & still exist
if (preg_match('/&(?!(?:amp|lt|gt|quot|apos|#\d+|#x[0-9a-fA-F]+);)/', $xml)) {
    echo "STILL has raw &\n";
} else {
    echo "NO raw &\n";
}

// Try loading
libxml_use_internal_errors(true);
$sx = simplexml_load_string($xml);
if ($sx === false) {
    echo "Failed to load\n";
    foreach (libxml_get_errors() as $e) echo "  " . $e->message . "\n";
} else {
    echo "Loaded OK!\n";
}
libxml_clear_errors();