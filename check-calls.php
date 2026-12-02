<?php
$c = file_get_contents('C:\xampp\htdocs\experimen\insentif-app\lib.php');
// Find Sheet2 header putRow
$pos = strpos($c, "putRow(\$sh, 4, ['No', 'Date Note'");
if ($pos !== false) {
    echo "Sheet2 header:\n";
    echo substr($c, $pos, 200) . "\n\n";
}

// Find Sheet2 data putRow
$pos2 = strpos($c, "putRow(\$sh, \$rIdx\+\+, \[\$row\[0\]");
if ($pos2 !== false) {
    echo "Sheet2 data:\n";
    echo substr($c, $pos2, 200) . "\n\n";
}

// Find Sheet1 header putRow
$pos3 = strpos($c, "putRow(\$sh, 5, \$hdr");
if ($pos3 !== false) {
    echo "Sheet1 header:\n";
    echo substr($c, $pos3, 200) . "\n\n";
}

// Find Sheet1 data putRow
$pos4 = strpos($c, "putRow(\$sh, \$rIdx\+\+, \$out");
if ($pos4 !== false) {
    echo "Sheet1 data:\n";
    echo substr($c, $pos4, 200) . "\n\n";
}