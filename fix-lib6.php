<?php
$file = 'C:\xampp\htdocs\experimen\insentif-app\lib.php';
$content = file_get_contents($file);

$lines = explode("\n", $content);
foreach ($lines as $i => $line) {
    if (strpos($line, 'preg_replace') !== false) {
        echo "Found at line $i: " . json_encode($line) . "\n";
        // Build entity string: & + amp; = &
        $entity = chr(38) . 'amp;';
        $lines[$i] = "    \$xml = preg_replace('/&(?!(?:amp|lt|gt|quot|apos|#\d+|#x[0-9a-fA-F]+);)/', '$entity', \$xml);";
        break;
    }
}
$content = implode("\n", $lines);
file_put_contents($file, $content);
echo "Fixed\n";

$content2 = file_get_contents($file);
$pos = strpos($content2, 'preg_replace');
$line = substr($content2, $pos, 100);
echo "New line: " . json_encode($line) . "\n";