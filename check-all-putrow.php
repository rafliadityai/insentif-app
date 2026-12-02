<?php
$c = file_get_contents('C:\xampp\htdocs\experimen\insentif-app\lib.php');
$pos = strpos($c, 'putRow($sh, 4,');
$count = 0;
while ($pos !== false && $count < 5) {
    echo "Match $count at pos $pos:\n";
    echo substr($c, $pos, 150) . "\n\n";
    $pos = strpos($c, 'putRow($sh, 4,', $pos + 1);
    $count++;
}