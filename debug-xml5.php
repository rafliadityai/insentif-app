<?php
$xml = file_get_contents('C:\xampp\htdocs\experimen\insentif\sadix osram 2w.xls');

// Find position of first match
preg_match('/&(?!(?:amp|lt|gt|quot|apos|#\d+|#x[0-9a-fA-F]+);)/', $xml, $m, PREG_OFFSET_CAPTURE);
echo "Match: " . json_encode($m) . "\n";
if ($m) {
    $pos = $m[0][1];
    // Show 10 chars before and 20 after
    $ctx = substr($xml, $pos - 10, 30);
    echo "Context bytes: ";
    for ($i = 0; $i < strlen($ctx); $i++) {
        echo sprintf("%02X ", ord($ctx[$i]));
    }
    echo "\n";
    echo "Context chars: " . json_encode($ctx) . "\n";
}