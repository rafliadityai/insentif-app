<?php
require_once 'lib.php';
$xml = file_get_contents('C:\xampp\htdocs\experimen\insentif\sadix osram 2w.xls');
echo "Original length: " . strlen($xml) . "\n";

// Replacement must be the 5-char entity string
$xml2 = preg_replace('/&(?!(?:amp|lt|gt|quot|apos|#\d+|#x[0-9a-fA-F]+);)/', '&', $xml);
echo "After sanitize length: " . strlen($xml2) . "\n";

preg_match_all('/&(?!(?:amp|lt|gt|quot|apos|#\d+|#x[0-9a-fA-F]+);)/', $xml2, $m);
echo "Raw & count: " . count($m[0]) . "\n";

$prev = libxml_use_internal_errors(true);
$sx = simplexml_load_string($xml2);
libxml_clear_errors();
libxml_use_internal_errors($prev);
if ($sx === false) {
    echo "Failed to load\n";
    foreach (libxml_get_errors() as $e) echo "  " . $e->message . "\n";
} else {
    echo "Loaded OK!\n";
}