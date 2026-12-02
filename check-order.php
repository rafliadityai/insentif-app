<?php
$c = file_get_contents('C:\xampp\htdocs\experimen\insentif-app\lib.php');
$pos = strpos($c, 'function putRow');
if ($pos !== false) {
    echo "putRow defined at: $pos\n";
}
$pos2 = strpos($c, 'Sheet2 (Sales Note)');
if ($pos2 !== false) {
    echo "Sheet2 at: $pos2\n";
}
if ($pos < $pos2) {
    echo "putRow defined BEFORE Sheet2\n";
} else {
    echo "putRow defined AFTER Sheet2\n";
}