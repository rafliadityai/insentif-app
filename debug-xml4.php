<?php
$xml = file_get_contents('C:\xampp\htdocs\experimen\insentif\sadix osram 2w.xls');
echo "File length: " . strlen($xml) . "\n";

// Find raw & occurrences
preg_match_all('/&(?!(?:amp|lt|gt|quot|apos|#\d+|#x[0-9a-fA-F]+);)/', $xml, $m);
echo "Raw & count: " . count($m[0]) . "\n";
if (count($m[0]) > 0) {
    // Show context around first few
    for ($i = 0; $i < min(5, count($m[0])); $i++) {
        $pos = strpos($xml, $m[0][$i]);
        $ctx = substr($xml, max(0, $pos-20), 60);
        echo "  Context: " . json_encode($ctx) . "\n";
    }
}

// Test sanitization
$xml2 = preg_replace('/&(?!(?:amp|lt|gt|quot|apos|#\d+|#x[0-9a-fA-F]+);)/', '&', $xml);
echo "After sanitize length: " . strlen($xml2) . "\n";

preg_match_all('/&(?!(?:amp|lt|gt|quot|apos|#\d+|#x[0-9a-fA-F]+);)/', $xml2, $m2);
echo "Raw & count after: " . count($m2[0]) . "\n";