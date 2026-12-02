<?php
require __DIR__ . '/lib.php';
$sadix = __DIR__ . '/../insentif/sadix osram 2w.xls';
$absen = __DIR__ . '/../insentif/absen untuk insentif Okt 2026.xlsx';
$out = __DIR__ . '/output/test_output.xlsx';
if (!is_dir(__DIR__ . '/output')) mkdir(__DIR__ . '/output', 0777, true);
echo "Parsing sadix...\n";
$rows = parseSadix($sadix);
echo "Sadix rows: " . count($rows) . "\n";
echo "Building output...\n";
$grand = buildOutput($rows, $absen, $out);
echo "Done. GrandMax = " . $grand . "\n";
echo "Output: $out (" . filesize($out) . " bytes)\n";