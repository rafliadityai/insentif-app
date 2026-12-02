<?php
// process.php - terima upload, olah, simpan output
set_time_limit(0); // tidak ada batas waktu eksekusi
ini_set('memory_limit', '1024M'); // naikkan memori untuk file Excel besar
error_reporting(E_ALL);
ini_set('display_errors', '1');

// Agar output progres langsung ke browser (tidak tampak "hang")
if (function_exists('apache_setenv')) {
    @apache_setenv('no-gzip', '1');
}
@ini_set('zlib.output_compression', '0');
@ini_set('implicit_flush', '1');
@ob_end_clean();
if (function_exists('ob_implicit_flush')) {
    ob_implicit_flush(true);
}

require __DIR__ . '/lib.php';

$outDir = __DIR__ . '/output';
if (!is_dir($outDir)) mkdir($outDir, 0777, true);

$tmpDir = sys_get_temp_dir() . '/insentif_' . uniqid();
mkdir($tmpDir, 0777, true);

function fail($msg, $tmpDir = null) {
    if ($tmpDir && is_dir($tmpDir)) {
        foreach (glob($tmpDir . '/*') as $f) @unlink($f);
        @rmdir($tmpDir);
    }
    header('Location: index.php?err=' . urlencode($msg));
    exit;
}

if (!isset($_FILES['sadix']) || $_FILES['sadix']['error'] !== UPLOAD_ERR_OK) {
    fail('Gagal upload file sadix.', $tmpDir);
}

$mode = (isset($_POST['mode']) && strtoupper(trim((string)$_POST['mode'])) === 'FDR') ? 'FDR' : 'NON_FDR';
$bulanInsentif = isset($_POST['bulan_insentif']) ? (int)trim($_POST['bulan_insentif']) : 0;
if ($bulanInsentif < 1 || $bulanInsentif > 12) {
    fail('Bulan insentif harus dipilih.', $tmpDir);
}

$sadix = $_FILES['sadix'];
$sadixExt = strtolower(pathinfo($sadix['name'], PATHINFO_EXTENSION)) ?: 'xls';
$sadixPath = $tmpDir . '/sadix.' . $sadixExt;
move_uploaded_file($sadix['tmp_name'], $sadixPath);
echo "1. File SADIX di-upload: " . htmlspecialchars($sadix['name']) . "<br>\n";
flush();

$salesNotePath = null;
if (isset($_FILES['salesnote']) && $_FILES['salesnote']['error'] === UPLOAD_ERR_OK && !empty($_FILES['salesnote']['tmp_name'])) {
    $snExt = strtolower(pathinfo($_FILES['salesnote']['name'], PATHINFO_EXTENSION)) ?: 'xls';
    $salesNotePath = $tmpDir . '/salesnote.' . $snExt;
    move_uploaded_file($_FILES['salesnote']['tmp_name'], $salesNotePath);
}

try {
    echo "2. Membaca file SADIX...<br>\n";
    flush();
    $sadixRows = parseSadix($sadixPath);
    echo "   -> Selesai baca, " . count($sadixRows) . " baris.<br>\n";
    flush();
} catch (Throwable $e) {
    fail('Error baca file sadix: ' . $e->getMessage(), $tmpDir);
}

// Deteksi bulan dari Sadix untuk penamaan: INSENTIF NON FDR DATA (BULAN) / INSENTIF FDR DATA (BULAN)
$dataPreview = [];
for ($i = 5; $i < count($sadixRows); $i++) {
    if (!empty($sadixRows[$i][0])) {
        $dataPreview[] = $sadixRows[$i];
        if (count($dataPreview) >= 5) break;
    }
}
$period = detectPeriodInfo($sadixRows, $dataPreview);
$divPrefix = $mode === 'FDR' ? 'INSENTIF FDR DATA ' : 'INSENTIF NON FDR DATA ';
$outName = $divPrefix . $period['monthUpper'] . '.xlsx';
$outPath = $outDir . '/' . $outName;

// Parse file absen (opsional) - cari sheet yang cocok dengan periode output
$absenPath = null;
$absenData = null;
if (isset($_FILES['absen']) && $_FILES['absen']['error'] === UPLOAD_ERR_OK && !empty($_FILES['absen']['tmp_name'])) {
    echo "2b. Membaca file absen...<br>\n";
    flush();
    $abExt = strtolower(pathinfo($_FILES['absen']['name'], PATHINFO_EXTENSION)) ?: 'xlsx';
    $absenPath = $tmpDir . '/absen.' . $abExt;
    move_uploaded_file($_FILES['absen']['tmp_name'], $absenPath);
    try {
        require_once __DIR__ . '/vendor/autoload.php';
        $abss = \PhpOffice\PhpSpreadsheet\IOFactory::load($absenPath);
        $shortMonth = monthTitleToShort($period['monthTitle']);
        $targetSheet = $shortMonth . ' ' . $period['year'];
        foreach ($abss->getAllSheets() as $sheet) {
            if ($sheet->getTitle() === $targetSheet) {
                $rows = [];
                $no = 1;
                foreach ($sheet->getRowIterator() as $row) {
                    $rowIdx = $row->getRowIndex();
                    if ($rowIdx < 7) continue;
                    $cVal = $sheet->getCell('C' . $rowIdx)->getValue();
                    if ($cVal === null || $cVal === '') continue;
                    $rows[] = [
                        'no' => $no++,
                        'nama' => $cVal,
                        'cuti' => $sheet->getCell('D' . $rowIdx)->getValue(),
                        'sakit' => $sheet->getCell('E' . $rowIdx)->getValue(),
                        'keterangan' => $sheet->getCell('F' . $rowIdx)->getValue(),
                    ];
                }
                $absenData = $rows;
                echo "   -> Ditemukan sheet \"$targetSheet\", " . count($rows) . " data absen.<br>\n";
                flush();
                break;
            }
        }
        if ($absenData === null) {
            echo "   -> Sheet \"$targetSheet\" tidak ditemukan di file absen.<br>\n";
            flush();
        }
    } catch (Throwable $e) {
        // absen opsional, tidak gagalkan proses
        echo "   -> Gagal baca absen: " . htmlspecialchars($e->getMessage()) . "<br>\n";
        flush();
    }
}

// build output
try {
    echo "3. Membangun file output...<br>\n";
    flush();
    $stats = buildOutput($sadixRows, $salesNotePath, $outPath, $mode, $bulanInsentif, $period, $absenData);
    echo "   -> File output tersimpan.<br>\n";
    flush();
} catch (Throwable $e) {
    fail('Error olah: ' . $e->getMessage(), $tmpDir);
}

// bersihkan temp
@unlink($sadixPath);
if ($salesNotePath) @unlink($salesNotePath);
if ($absenPath) @unlink($absenPath);
@rmdir($tmpDir);

$bulanSadixLabel = isset($stats['bulanSadixUpper']) ? $stats['bulanSadixUpper'] : $period['monthUpper'];
$summary = sprintf(
    'Berhasil! "%s" siap di-download (SADIX: %s, Data: %d baris, Check Out < 16:00: %d, Not Visit: %d, Durasi < 8 Menit: %d).',
    $outName,
    $bulanSadixLabel,
    $stats['sheet1Rows'],
    $stats['totalCheckOut'],
    $stats['notVisitCount'],
    $stats['durasiCount']
);
header('Location: index.php?msg=' . urlencode($summary));
exit;
