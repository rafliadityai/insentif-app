<?php
// process.php - terima upload, olah, simpan output
set_time_limit(0);
ini_set('memory_limit', '1024M');
error_reporting(E_ALL);
ini_set('display_errors', '1');

ob_start();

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
    ob_end_clean();
    $escMsg = htmlspecialchars($msg);
    ?>
<!DOCTYPE html>
<html lang="id">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Proses Gagal - Aplikasi Insentif</title>
<style>* { box-sizing: border-box; } body { font-family: 'Segoe UI', Arial, sans-serif; background: #f2f6fc; color: #1f2d3d; margin: 0; padding: 0; } .wrap { max-width: 860px; margin: 0 auto; padding: 28px 18px 60px; } h1 { font-size: 24px; margin: 0 0 4px; color: #1976d2; } .sub { color: #5b6b7f; margin: 0 0 24px; font-size: 14px; } .card { background: #fff; border-radius: 12px; box-shadow: 0 4px 18px rgba(25,118,210,.10); padding: 24px; margin-bottom: 20px; } .card h2 { font-size: 16px; margin: 0 0 16px; color: #1976d2; border-bottom: 2px solid #e3ecf7; padding-bottom: 8px; } .alert { padding: 12px 16px; border-radius: 8px; margin-bottom: 18px; font-size: 14px; } .alert.bad { background: #fdecea; color: #b3261e; border: 1px solid #f5c6c2; } .btn { display: inline-block; background: #1976d2; color: #fff; border: none; padding: 12px 26px; border-radius: 8px; font-size: 15px; font-weight: 700; cursor: pointer; text-decoration: none; } .btn:hover { background: #1565c0; } .btn-outline { display: inline-block; background: transparent; color: #1976d2; border: 1px solid #1976d2; padding: 12px 26px; border-radius: 8px; font-size: 15px; font-weight: 700; cursor: pointer; text-decoration: none; margin-left: 10px; } .btn-outline:hover { background: #e8f2fd; }</style>
</head>
<body>
<div class="wrap">
<h1>Proses Gagal</h1>
<p class="sub">Terjadi kesalahan saat memproses data Sadix.</p>
<div class="card">
<div class="alert bad"><?= $escMsg ?></div>
<a href="index.php" class="btn">Kembali ke Halaman Utama</a>
<a href="javascript:history.back()" class="btn-outline">Coba Lagi</a>
</div>
</div>
</body>
</html>
    <?php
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
ob_end_clean();
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<style>
* { box-sizing: border-box; }
body { font-family: 'Segoe UI', Arial, sans-serif; background: #f2f6fc; color: #1f2d3d; margin: 0; padding: 0; }
.wrap { max-width: 860px; margin: 0 auto; padding: 28px 18px 60px; }
h1 { font-size: 24px; margin: 0 0 4px; color: #1976d2; }
.sub { color: #5b6b7f; margin: 0 0 24px; font-size: 14px; }
.card { background: #fff; border-radius: 12px; box-shadow: 0 4px 18px rgba(25,118,210,.10); padding: 24px; margin-bottom: 20px; }
.card h2 { font-size: 16px; margin: 0 0 16px; color: #1976d2; border-bottom: 2px solid #e3ecf7; padding-bottom: 8px; }
.progress-wrap { margin-bottom: 24px; }
.progress-label { display: flex; justify-content: space-between; font-size: 13px; font-weight: 600; color: #5b6b7f; margin-bottom: 6px; }
.progress-bar { height: 8px; background: #e3ecf7; border-radius: 4px; overflow: hidden; }
.progress-fill { height: 100%; background: #1976d2; width: 0%; transition: width 0.4s ease; }
.steps { display: flex; flex-direction: column; gap: 12px; }
.step { display: flex; align-items: flex-start; gap: 14px; padding: 16px; border-radius: 10px; border: 1px solid #eef2f7; background: #fbfdff; transition: all 0.3s ease; }
.step.processing { border-color: #1976d2; background: #e8f2fd; }
.step.completed { border-color: #2e7d32; background: #e8f5e9; }
.step.error { border-color: #b3261e; background: #fdecea; }
.step-number { flex-shrink: 0; width: 32px; height: 32px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-weight: 700; font-size: 14px; color: #fff; background: #90b4e0; }
.step.processing .step-number { background: #1976d2; }
.step.completed .step-number { background: #2e7d32; }
.step.error .step-number { background: #b3261e; }
.step-content h3 { margin: 0 0 4px; font-size: 15px; color: #1f2d3d; }
.step.processing h3 { color: #1565c0; }
.step.completed h3 { color: #1e7e34; }
.step.error h3 { color: #b3261e; }
.step-detail { font-size: 13px; color: #5b6b7f; margin: 0; line-height: 1.5; }
.step.processing .step-detail { color: #1565c0; }
.step.completed .step-detail { color: #1e7e34; }
.step.error .step-detail { color: #b3261e; }
.spinner { display: inline-block; width: 16px; height: 16px; border: 2px solid #ffffff; border-top-color: transparent; border-radius: 50%; animation: spin 0.8s linear infinite; margin-right: 8px; vertical-align: middle; }
@keyframes spin { to { transform: rotate(360deg); } }
.success-card { border: 2px solid #2e7d32; background: #e8f5e9; }
.success-icon { font-size: 48px; margin-bottom: 16px; }
.success-title { font-size: 20px; font-weight: 700; color: #1e7e34; margin: 0 0 8px; }
.success-summary { font-size: 14px; color: #1f2d3d; background: #fff; padding: 16px; border-radius: 8px; margin: 16px 0; border-left: 4px solid #2e7d32; }
.btn { display: inline-block; background: #1976d2; color: #fff; border: none; padding: 12px 26px; border-radius: 8px; font-size: 15px; font-weight: 700; cursor: pointer; text-decoration: none; margin-right: 10px; }
.btn:hover { background: #1565c0; }
.btn-success { background: #2e7d32; }
.btn-success:hover { background: #1b5e20; }
.btn-outline { display: inline-block; background: transparent; color: #1976d2; border: 1px solid #1976d2; padding: 12px 26px; border-radius: 8px; font-size: 15px; font-weight: 700; cursor: pointer; text-decoration: none; }
.btn-outline:hover { background: #e8f2fd; }
.file-info { font-size: 13px; color: #5b6b7f; margin-top: 8px; background: #f8fbff; padding: 12px; border-radius: 8px; }
</style>
</head>
<body>
<div class="wrap">
<h1>Proses Data Sadix</h1>
<p class="sub">Mohon tunggu, data sedang diproses...</p>
<title>Proses Data - Aplikasi Insentif</title>
<div class="progress-wrap">
<div class="progress-label"><span id="progLabel">Memulai...</span><span id="progPct">0%</span></div>
<div class="progress-bar"><div class="progress-fill" id="progFill"></div></div>
</div>
<div class="card">
<h2>Langkah Proses</h2>
<div class="steps">
<div class="step processing" id="step1">
<div class="step-number">1</div>
<div class="step-content"><h3><span class="spinner"></span>Upload File SADIX</h3><p class="step-detail" id="step1Detail">Menerima file upload...</p></div>
</div>
<div class="step" id="step2">
<div class="step-number">2</div>
<div class="step-content"><h3>Membaca File SADIX</h3><p class="step-detail" id="step2Detail">Menunggu...</p></div>
</div>
<div class="step" id="step2b">
<div class="step-number">2b</div>
<div class="step-content"><h3>Membaca File Absen</h3><p class="step-detail" id="step2bDetail">Menunggu...</p></div>
</div>
<div class="step" id="step3">
<div class="step-number">3</div>
<div class="step-content"><h3>Membangun File Output</h3><p class="step-detail" id="step3Detail">Menunggu...</p></div>
</div>
</div>
</div>
<div class="file-info" id="fileInfo"><strong>File:</strong> <?= htmlspecialchars($sadix['name']) ?> &nbsp;|&nbsp; <strong>Mode:</strong> <?= htmlspecialchars($mode) ?> &nbsp;|&nbsp; <strong>Bulan:</strong> <?= htmlspecialchars((string)$bulanInsentif) ?></div>
</div>
<script>
function updateStep(stepId, status, detailHtml) {
  const el = document.getElementById(stepId);
  if (!el) return;
  el.className = 'step ' + status;
  const detail = el.querySelector('.step-detail');
  if (detail && detailHtml !== undefined) detail.innerHTML = detailHtml;
}
function updateProgress(pct, label) {
  const fill = document.getElementById('progFill');
  const pctEl = document.getElementById('progPct');
  const lblEl = document.getElementById('progLabel');
  if (fill) fill.style.width = pct + '%';
  if (pctEl) pctEl.textContent = pct + '%';
  if (lblEl && label) lblEl.textContent = label;
}
</script>
<?php
flush();
echo "<script>updateProgress(10, 'Upload file...');</script>\n";
flush();

$step1Msg = 'File <strong>' . htmlspecialchars($sadix['name']) . '</strong> diterima, ukuran: ' . number_format($sadix['size']) . ' bytes';
echo "<script>updateStep('step1', 'processing', '" . addslashes($step1Msg) . "');</script>\n";
flush();

$salesNotePath = null;
if (isset($_FILES['salesnote']) && $_FILES['salesnote']['error'] === UPLOAD_ERR_OK && !empty($_FILES['salesnote']['tmp_name'])) {
    $snExt = strtolower(pathinfo($_FILES['salesnote']['name'], PATHINFO_EXTENSION)) ?: 'xls';
    $salesNotePath = $tmpDir . '/salesnote.' . $snExt;
    move_uploaded_file($_FILES['salesnote']['tmp_name'], $salesNotePath);
}

echo "<script>updateProgress(25, 'Membaca file SADIX...');</script>\n";
flush();

echo "<script>updateStep('step1', 'completed', 'File SADIX berhasil di-upload');</script>\n";
echo "<script>updateStep('step2', 'processing', 'Sedang membaca dan memparsing data...');</script>\n";
flush();
try {
    $sadixRows = parseSadix($sadixPath);
    $step2Msg = 'Selesai baca, <strong>' . count($sadixRows) . '</strong> baris data';
    echo "<script>updateStep('step2', 'completed', '" . addslashes($step2Msg) . "');</script>\n";
    flush();
} catch (Throwable $e) {
    $errMsg = 'Error: ' . addslashes($e->getMessage());
    echo "<script>updateStep('step2', 'error', '" . $errMsg . "');</script>\n";
    flush();
    fail('Error baca file sadix: ' . $e->getMessage(), $tmpDir);
}