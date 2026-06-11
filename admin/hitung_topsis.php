<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';
if (!isLoggedIn() || !hasRole('admin')) redirect(APP_URL . '/login.php');

$db      = getDB();
$periode = getPeriodeAktif();
$pid     = $periode['id'] ?? 0;
$hasil   = null;
$error   = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['hitung'])) {
    $hasil = hitungTOPSIS($pid);
    if (isset($hasil['error'])) { $error = $hasil['error']; $hasil = null; }
    else setAlert('success', 'Perhitungan AHP-TOPSIS berhasil disimpan!');
}

// Ambil hasil tersimpan
$savedHasil = [];
$savedBobot = [];
if ($pid) {
    $r = $db->query("SELECT h.*, a.nama, a.kode FROM hasil_perhitungan h JOIN alternatif a ON h.alternatif_id=a.id WHERE h.periode_id=$pid ORDER BY h.peringkat ASC");
    while ($row = $r->fetch_assoc()) $savedHasil[] = $row;
    $r = $db->query("SELECT bk.bobot, k.kode, k.nama as nama_k, k.jenis FROM bobot_kriteria bk JOIN kriteria k ON bk.kriteria_id=k.id WHERE bk.periode_id=$pid ORDER BY k.urutan");
    while ($row = $r->fetch_assoc()) $savedBobot[] = $row;
}

$pageTitle  = 'Hitung AHP-TOPSIS';
$activePage = 'hitung_topsis';
require_once '../includes/header.php';
?>

<?php if (!$periode): ?>
<div class="alert alert-warning"><i class="fas fa-exclamation-triangle"></i> Belum ada periode aktif.</div>
<?php else: ?>

<div class="alert alert-info"><i class="fas fa-info-circle"></i> Periode: <strong><?= htmlspecialchars($periode['nama']) ?></strong></div>
<?php if ($error): ?>
<div class="alert alert-danger"><i class="fas fa-times-circle"></i> <?= htmlspecialchars($error) ?></div>
<?php endif; ?>

<!-- Tombol Hitung -->
<div class="card mb-4">
  <div class="card-body">
    <div class="flex items-center gap-4">
      <div style="flex:1">
        <p class="font-bold">Jalankan Perhitungan AHP + TOPSIS</p>
        <div class="text-sm text-muted mt-1" style="display:flex;flex-direction:column;gap:3px">
          <span>1. Hitung bobot kriteria dari AHP (GeoMean responden konsisten)</span>
          <span>2. Bangun matriks keputusan dari rata-rata penilaian responden (skala 1–5)</span>
          <span>3. Normalisasi → kalikan bobot AHP → tentukan A+/A- → hitung D+/D- → nilai CC → ranking</span>
        </div>
      </div>
      <form method="POST" style="flex-shrink:0">
        <button type="submit" name="hitung" class="btn btn-accent btn-lg" onclick="return confirm('Hitung ulang? Hasil sebelumnya akan diganti.')">
          <i class="fas fa-calculator"></i> Hitung Sekarang
        </button>
      </form>
    </div>
  </div>
</div>

<?php if ($hasil): ?>

<!-- Alur Perhitungan Visual -->
<div class="card mb-4">
  <div class="card-header"><div class="card-title"><i class="fas fa-sitemap" style="margin-right:8px;color:var(--primary)"></i>Alur Perhitungan Lengkap</div></div>
  <div class="card-body" style="padding:14px 20px">
    <div style="display:flex;flex-wrap:wrap;gap:6px;align-items:center;font-size:.78rem">
      <?php
      $jumlahResponden = count(getRespondenYangMengisi($pid, 'kriteria'));
      $steps = [
          ['Bobot AHP','GeoMean ' . $jumlahResponden . ' responden','success'],
          ['Matriks Keputusan X','Rata-rata penilaian 1–5','success'],
          ['Normalisasi R','rij = xij / √Σxij²','success'],
          ['Normalisasi Terbobot V','vij = wi × rij','success'],
          ['Solusi Ideal A+/A-','max/min tiap kolom','success'],
          ['Jarak D+/D-','Euclidean distance','success'],
          ['Nilai CC','CC = D- / (D+ + D-)','success'],
          ['Ranking','Urut CC tertinggi','success'],
      ];
      foreach ($steps as $i => [$label,$desc,$type]):
      ?>
      <div style="display:flex;align-items:center;gap:6px">
        <div style="background:var(--success-bg);color:var(--success);padding:6px 12px;border-radius:20px;font-weight:600;white-space:nowrap" title="<?= $desc ?>">
          <?= ($i+1) ?>. <?= $label ?>
        </div>
        <?php if ($i < count($steps)-1): ?>
        <i class="fas fa-arrow-right" style="color:var(--gray-400);font-size:.7rem"></i>
        <?php endif; ?>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</div>

<!-- Bobot AHP -->
<div class="card mb-4">
  <div class="card-header">
    <div><div class="card-title">Langkah 1 — Bobot Kriteria (AHP GeoMean)</div>
    <div class="card-subtitle"><?= count(getRespondenYangMengisi($pid,'kriteria')) ?> responden</div></div>
  </div>
  <div class="card-body" style="padding:0">
    <div class="table-wrap">
      <table>
        <thead><tr><th>Kode</th><th>Nama Kriteria</th><th>Jenis</th><th>Bobot (wi)</th><th>Persentase</th><th>Distribusi</th></tr></thead>
        <tbody>
        <?php foreach ($hasil['kriteria'] as $j => $k): ?>
        <tr>
          <td><span class="badge badge-info"><?= $k['kode'] ?></span></td>
          <td><?= htmlspecialchars($k['nama']) ?></td>
          <td><?= $k['jenis']==='benefit'?'<span class="badge badge-success">Benefit ↑</span>':'<span class="badge badge-warning">Cost ↓</span>' ?></td>
          <td class="mono font-bold"><?= number_format($hasil['wKriteria'][$j],4) ?></td>
          <td class="mono"><?= number_format($hasil['wKriteria'][$j]*100,2) ?>%</td>
          <td style="width:150px"><div class="progress-bar-wrap"><div class="progress-bar" style="width:<?= round($hasil['wKriteria'][$j]*100) ?>%"></div></div></td>
        </tr>
        <?php endforeach; ?>
        <tr style="background:var(--gray-50)"><td colspan="3" class="text-right font-bold">Total</td><td class="mono font-bold"><?= number_format(array_sum($hasil['wKriteria']),4) ?></td><td colspan="2"></td></tr>
        </tbody>
      </table>
    </div>
  </div>
</div>

<!-- Matriks Keputusan X -->
<div class="card mb-4">
  <div class="card-header">
    <div><div class="card-title">Langkah 2 — Matriks Keputusan X (Rata-rata Penilaian Responden)</div>
    <div class="card-subtitle">xij = rata-rata skor 1–5 dari seluruh responden untuk alternatif i pada kriteria j</div></div>
  </div>
  <div class="card-body" style="padding:0">
    <div class="table-wrap">
      <table class="matrix-table">
        <thead><tr>
          <th class="header-cell">Alternatif</th>
          <?php foreach ($hasil['kriteria'] as $k): ?><th class="header-cell text-center"><?= $k['kode'] ?></th><?php endforeach; ?>
          <th class="header-cell text-center">Rata²</th>
        </tr></thead>
        <tbody>
        <?php foreach ($hasil['alternatif'] as $i => $a):
            $rowAvg = array_sum($hasil['X'][$i]) / max(count($hasil['X'][$i]),1);
        ?>
        <tr>
          <td class="header-cell"><?= htmlspecialchars($a['nama']) ?><br><span style="font-size:.68rem;opacity:.7"><?= $a['kode'] ?></span></td>
          <?php foreach ($hasil['kriteria'] as $j => $k): ?>
          <td class="text-center mono"><?= number_format($hasil['X'][$i][$j],2) ?></td>
          <?php endforeach; ?>
          <td class="text-center mono font-bold" style="background:var(--primary-pale);color:var(--primary)"><?= number_format($rowAvg,2) ?></td>
        </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<!-- Matriks Normalisasi Terbobot V -->
<div class="card mb-4">
  <div class="card-header">
    <div><div class="card-title">Langkah 3–4 — Normalisasi & Pembobotan (V = W × R)</div>
    <div class="card-subtitle">rij = xij / √Σxij² &nbsp;|&nbsp; vij = wi × rij</div></div>
  </div>
  <div class="card-body" style="padding:0">
    <div class="table-wrap">
      <table class="matrix-table">
        <thead>
          <tr>
            <th class="header-cell">Alternatif</th>
            <?php foreach ($hasil['kriteria'] as $k): ?><th class="header-cell text-center"><?= $k['kode'] ?></th><?php endforeach; ?>
          </tr>
          <tr>
            <td class="header-cell" style="font-size:.7rem">Bobot wi</td>
            <?php foreach ($hasil['kriteria'] as $j => $k): ?>
            <td class="text-center mono" style="background:var(--primary-pale);color:var(--primary);font-weight:700;font-size:.75rem"><?= number_format($hasil['wKriteria'][$j],4) ?></td>
            <?php endforeach; ?>
          </tr>
        </thead>
        <tbody>
        <?php foreach ($hasil['alternatif'] as $i => $a): ?>
        <tr>
          <td class="header-cell"><?= htmlspecialchars($a['nama']) ?></td>
          <?php foreach ($hasil['kriteria'] as $j => $k): ?>
          <td class="text-center mono"><?= number_format($hasil['V'][$i][$j],5) ?></td>
          <?php endforeach; ?>
        </tr>
        <?php endforeach; ?>
        <tr style="background:var(--success-bg)">
          <td class="header-cell" style="color:var(--success);font-weight:700">A+ (Solusi Ideal+)</td>
          <?php foreach ($hasil['kriteria'] as $j => $k): ?>
          <td class="text-center mono font-bold" style="color:var(--success)"><?= number_format($hasil['Aplus'][$j],5) ?></td>
          <?php endforeach; ?>
        </tr>
        <tr style="background:var(--danger-bg)">
          <td class="header-cell" style="color:var(--danger);font-weight:700">A- (Solusi Ideal-)</td>
          <?php foreach ($hasil['kriteria'] as $j => $k): ?>
          <td class="text-center mono font-bold" style="color:var(--danger)"><?= number_format($hasil['Aminus'][$j],5) ?></td>
          <?php endforeach; ?>
        </tr>
        </tbody>
      </table>
    </div>
  </div>
</div>

<!-- Hasil Akhir: D+, D-, CC, Ranking -->
<div class="card mb-4">
  <div class="card-header"><div class="card-title">Langkah 5–7 — Jarak, Nilai CC, dan Peringkat Akhir</div></div>
  <div class="card-body" style="padding:0">
    <div class="table-wrap">
      <table>
        <thead><tr>
          <th>Peringkat</th><th>Kode</th><th>Nama Karyawan</th>
          <th>D+ (ke A+)</th><th>D- (ke A-)</th><th>CC = D-/(D++D-)</th>
          <th>Skor</th><th>Rekomendasi</th>
        </tr></thead>
        <tbody>
        <?php
        $sorted = $hasil['alternatif'];
        usort($sorted, function($x,$y) use ($hasil){
            $ix=array_search($x['id'],array_column($hasil['alternatif'],'id'));
            $iy=array_search($y['id'],array_column($hasil['alternatif'],'id'));
            return $hasil['peringkat'][$ix]<=>$hasil['peringkat'][$iy];
        });
        foreach ($sorted as $a):
            $i    = array_search($a['id'], array_column($hasil['alternatif'],'id'));
            $rank = $hasil['peringkat'][$i];
            $rc   = $rank==1?'rank-1':($rank==2?'rank-2':($rank==3?'rank-3':'rank-other'));
        ?>
        <tr>
          <td class="text-center"><span class="rank-badge <?= $rc ?>"><?= $rank ?></span></td>
          <td><span class="badge badge-info"><?= $a['kode'] ?></span></td>
          <td><strong><?= htmlspecialchars($a['nama']) ?></strong></td>
          <td class="mono"><?= number_format($hasil['Dplus'][$i],5) ?></td>
          <td class="mono"><?= number_format($hasil['Dminus'][$i],5) ?></td>
          <td class="mono font-bold"><?= number_format($hasil['Ci'][$i],4) ?></td>
          <td style="width:130px">
            <div class="progress-bar-wrap"><div class="progress-bar <?= $hasil['Ci'][$i]>=.5?'success':'accent' ?>" style="width:<?= round($hasil['Ci'][$i]*100) ?>%"></div></div>
            <div class="text-xs mono text-muted mt-1"><?= number_format($hasil['Ci'][$i]*100,1) ?>%</div>
          </td>
          <td><?= $rank<=3?'<span class="badge badge-success">✓ Direkomendasikan</span>':'<span class="badge badge-gray">Tidak Diprioritaskan</span>' ?></td>
        </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<?php elseif (!empty($savedHasil)): ?>

<!-- Hasil tersimpan sebelumnya -->
<div class="card mb-4">
  <div class="card-header"><div class="card-title"><i class="fas fa-trophy" style="margin-right:8px;color:var(--accent)"></i>Hasil Tersimpan</div>
    <a href="<?= APP_URL ?>/admin/laporan.php" class="btn btn-primary btn-sm">Laporan Lengkap</a></div>
  <div class="card-body" style="padding:0">
    <div class="table-wrap">
      <table>
        <thead><tr><th>Peringkat</th><th>Nama</th><th>D+</th><th>D-</th><th>CC</th><th>Skor</th><th>Status</th></tr></thead>
        <tbody>
        <?php foreach ($savedHasil as $h):
            $rc = $h['peringkat']==1?'rank-1':($h['peringkat']==2?'rank-2':($h['peringkat']==3?'rank-3':'rank-other'));
        ?>
        <tr>
          <td class="text-center"><span class="rank-badge <?= $rc ?>"><?= $h['peringkat'] ?></span></td>
          <td><strong><?= htmlspecialchars($h['nama']) ?></strong><br><span class="text-xs text-muted"><?= $h['kode'] ?></span></td>
          <td class="mono"><?= number_format($h['d_plus'],5) ?></td>
          <td class="mono"><?= number_format($h['d_minus'],5) ?></td>
          <td class="mono font-bold"><?= number_format($h['nilai_ci'],4) ?></td>
          <td style="width:130px"><div class="progress-bar-wrap"><div class="progress-bar <?= $h['nilai_ci']>=.5?'success':'accent' ?>" style="width:<?= round($h['nilai_ci']*100) ?>%"></div></div></td>
          <td><?= $h['peringkat']<=3?'<span class="badge badge-success">Direkomendasikan</span>':'<span class="badge badge-gray">Tidak Diprioritaskan</span>' ?></td>
        </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<?php endif; ?>
<?php endif; ?>
<?php require_once '../includes/footer.php'; ?>