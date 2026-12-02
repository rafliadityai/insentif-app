<?php
// index.php - UI aplikasi insentif (PHP native)
$outDir = __DIR__ . '/output';
$files = is_dir($outDir) ? array_values(array_diff(scandir($outDir), ['.', '..'])) : [];
usort($files, function ($a, $b) use ($outDir) {
    return filemtime($outDir . '/' . $b) <=> filemtime($outDir . '/' . $a);
});
$msg = $_GET['msg'] ?? '';
$err = $_GET['err'] ?? '';
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Aplikasi Insentif - Olah Sadix</title>
<style>
  * { box-sizing: border-box; }
  body { font-family: 'Segoe UI', Arial, sans-serif; background: #f2f6fc; color: #1f2d3d; margin: 0; padding: 0; }
  .wrap { max-width: 860px; margin: 0 auto; padding: 28px 18px 60px; }
  h1 { font-size: 24px; margin: 0 0 4px; color: #1976d2; }
  .sub { color: #5b6b7f; margin: 0 0 24px; font-size: 14px; }
  .card { background: #fff; border-radius: 12px; box-shadow: 0 4px 18px rgba(25,118,210,.10); padding: 24px; margin-bottom: 20px; }
  .card h2 { font-size: 16px; margin: 0 0 16px; color: #1976d2; border-bottom: 2px solid #e3ecf7; padding-bottom: 8px; }
  label { display: block; font-size: 13px; font-weight: 600; margin: 14px 0 6px; }
  input[type=file] { width: 100%; padding: 10px; border: 1px dashed #90b4e0; border-radius: 8px; background: #f8fbff; font-size: 13px; }
  .mode-group { display: flex; gap: 12px; margin-top: 6px; }
  .mode-opt { flex: 1; display: flex; align-items: center; gap: 8px; padding: 10px 14px; border: 2px solid #dbe6f5; border-radius: 8px; cursor: pointer; font-weight: 600; font-size: 14px; margin: 0; background: #f8fbff; }
  .mode-opt:has(input:checked) { border-color: #1976d2; background: #e8f2fd; color: #1565c0; }
  .btn { display: inline-block; background: #1976d2; color: #fff; border: none; padding: 12px 26px; border-radius: 8px; font-size: 15px; font-weight: 700; cursor: pointer; margin-top: 20px; }
  .btn:hover { background: #1565c0; }
  .alert { padding: 12px 16px; border-radius: 8px; margin-bottom: 18px; font-size: 14px; }
  .alert.ok { background: #e6f4ea; color: #1e7e34; border: 1px solid #b7dfc2; }
  .alert.bad { background: #fdecea; color: #b3261e; border: 1px solid #f5c6c2; }
  ul.files { list-style: none; padding: 0; margin: 0; }
  ul.files li { display: flex; justify-content: space-between; align-items: center; padding: 12px 4px; border-bottom: 1px solid #eef2f7; font-size: 14px; }
  ul.files li:last-child { border-bottom: none; }
  .dl { color: #1976d2; font-weight: 700; text-decoration: none; }
  .dl:hover { text-decoration: underline; }
  .hint { font-size: 12px; color: #8a9bb0; margin-top: 6px; }
  .row2 { display: grid; grid-template-columns: 1fr 1fr; gap: 18px; }
  @media (max-width: 640px) { .row2 { grid-template-columns: 1fr; } }
</style>
</head>
<body>
<div class="wrap">
  <h1>Aplikasi Insentif</h1>
  <p class="sub">Olah data Sadix menjadi format <b>INSENTIF NON FDR / FDR</b> (pivot max checkout tanpa Direct Call &amp; Not visited, auto-filter Check Out &lt; 16:00 Senin–Jumat).</p>

  <?php if ($msg): ?><div class="alert ok"><?= htmlspecialchars($msg) ?></div><?php endif; ?>
  <?php if ($err): ?><div class="alert bad"><?= htmlspecialchars($err) ?></div><?php endif; ?>

  <form class="card" action="process.php" method="post" enctype="multipart/form-data">
    <h2>Upload &amp; Proses</h2>

    <label>Divisi / Tipe Insentif *</label>
    <div class="mode-group">
      <label class="mode-opt">
        <input type="radio" name="mode" value="NON_FDR" checked>
        <span>NON FDR</span>
      </label>
      <label class="mode-opt">
        <input type="radio" name="mode" value="FDR">
        <span>FDR</span>
      </label>
    </div>

    <div class="row2">
      <div>
        <label for="bulan_insentif">Bulan Insentif (untuk) *</label>
        <select id="bulan_insentif" name="bulan_insentif" required>
          <option value="">-- Pilih Bulan --</option>
          <option value="1">Januari</option>
          <option value="2">Februari</option>
          <option value="3">Maret</option>
          <option value="4">April</option>
          <option value="5">Mei</option>
          <option value="6">Juni</option>
          <option value="7">Juli</option>
          <option value="8">Agustus</option>
          <option value="9">September</option>
          <option value="10">Oktober</option>
          <option value="11">November</option>
          <option value="12">Desember</option>
        </select>
        <div class="hint">Bulan yang menjadi target perhitungan insentif</div>
      </div>
      <div>
        <label for="sadix">File Sadix (mentah) *</label>
        <input type="file" id="sadix" name="sadix" accept=".xls,.xlsx,.xml" required>
        <div class="hint">Contoh: data sadix agustus.xls / sadix osram 2w.xls</div>
      </div>
      <div>
        <label for="salesnote">File Sales Note (pendukung)</label>
        <input type="file" id="salesnote" name="salesnote" accept=".xls,.xlsx,.xml">
        <div class="hint">Opsional. Contoh: CPN.SalesNote_*.xls</div>
      </div>
      <div>
        <label for="absen">File Absen (untuk sheet IZIN)</label>
        <input type="file" id="absen" name="absen" accept=".xls,.xlsx">
        <div class="hint">Opsional. Contoh: absen untuk insentif Okt 2026.xlsx. Sheet bulan harus cocok (misal: "Sept 2026").</div>
      </div>
    </div>

    <div class="card" style="margin-top:16px;">
      <h2 style="font-size:14px;">Aturan Data SADIX (Offset Bulan)</h2>
      <table style="width:100%;font-size:13px;border-collapse:collapse;">
        <tr style="border-bottom:1px solid#eef2f7;"><th style="text-align:left;padding:6px;">Mode</th><th style="text-align:left;padding:6px;">Insentif Untuk</th><th style="text-align:left;padding:6px;">Pekerjaan</th><th style="text-align:left;padding:6px;">Data SADIX yang Digunakan</th></tr>
        <tr style="border-bottom:1px solid#eef2f7;"><td style="padding:6px;font-weight:600;color:#1976d2;">NON FDR</td><td style="padding:6px;">November</td><td style="padding:6px;">Oktober</td><td style="padding:6px;">Agustus (3 bulan belakang)</td></tr>
        <tr style="border-bottom:1px solid#eef2f7;"><td style="padding:6px;font-weight:600;color:#1976d2;">FDR</td><td style="padding:6px;">November</td><td style="padding:6px;">Oktober</td><td style="padding:6px;">September (2 bulan belakang)</td></tr>
      </table>
      <div class="hint">Sistem akan menyesuaikan nama output berdasarkan bulan SADIX yang dikenakan otomatis.</div>
    </div>
    <button type="submit" class="btn">Proses &amp; Export</button>
  </form>

  <div class="card">
    <h2>File Hasil (Output)</h2>
    <?php if (count($files) === 0): ?>
      <p class="hint">Belum ada file. Silakan upload &amp; proses terlebih dahulu.</p>
    <?php else: ?>
      <ul class="files">
        <?php foreach ($files as $f): ?>
          <li>
            <span><?= htmlspecialchars($f) ?></span>
            <a class="dl" href="output/<?= urlencode($f) ?>" download>Download</a>
          </li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
  </div>
</div>
</body>
</html>
