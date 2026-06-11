<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';
if (!isLoggedIn() || !hasRole('admin')) redirect(APP_URL . '/login.php');

$db      = getDB();
$periode = getPeriodeAktif();
$pid     = $periode['id'] ?? 0;

$hasil  = $pid ? $db->query("SELECT h.*, a.nama, a.kode, a.pendidikan, a.ipk, a.pengalaman_tahun FROM hasil_perhitungan h JOIN alternatif a ON h.alternatif_id=a.id WHERE h.periode_id=$pid ORDER BY h.peringkat ASC")->fetch_all(MYSQLI_ASSOC) : [];
$bobot  = $pid ? $db->query("SELECT bk.bobot, k.kode, k.nama as nama_k, k.jenis FROM bobot_kriteria bk JOIN kriteria k ON bk.kriteria_id=k.id WHERE bk.periode_id=$pid ORDER BY k.urutan")->fetch_all(MYSQLI_ASSOC) : [];

$pageTitle  = 'Laporan Hasil Seleksi';
$activePage = 'laporan';
require_once '../includes/header.php';
?>

<?php if (empty($hasil)): ?>
<div class="alert alert-warning"><i class="fas fa-exclamation-triangle"></i> Belum ada hasil perhitungan. <a href="<?= APP_URL ?>/admin/hitung_topsis.php">Jalankan perhitungan</a> terlebih dahulu.</div>
<?php else: ?>

<div style="margin-bottom:16px;display:flex;gap:12px;justify-content:flex-end">
  <button onclick="window.print()" class="btn btn-ghost"><i class="fas fa-print"></i> Cetak</button>
</div>

<!-- Summary -->
<div class="stats-grid mb-4">
  <div class="stat-card">
    <div class="stat-icon green"><i class="fas fa-trophy" style="color:var(--success)"></i></div>
    <div><div class="stat-value"><?= count($hasil) ?></div><div class="stat-label">Total Calon Dievaluasi</div></div>
  </div>
  <div class="stat-card">
    <div class="stat-icon blue"><i class="fas fa-thumbs-up" style="color:var(--primary)"></i></div>
    <div><div class="stat-value"><?= count(array_filter($hasil, fn($h)=>$h['peringkat']<=3)) ?></div><div class="stat-label">Direkomendasikan</div></div>
  </div>
  <div class="stat-card">
    <div class="stat-icon amber"><i class="fas fa-chart-bar" style="color:var(--warning)"></i></div>
    <div><div class="stat-value"><?= number_format(max(array_column($hasil,'nilai_ci')),4) ?></div><div class="stat-label">Nilai Ci Tertinggi</div></div>
  </div>
  <div class="stat-card">
    <div class="stat-icon red"><i class="fas fa-calendar" style="color:var(--danger)"></i></div>
    <div><div class="stat-value"><?= date('d/m/Y') ?></div><div class="stat-label">Tanggal Laporan</div></div>
  </div>
</div>

<!-- Bobot Kriteria -->
<?php if (!empty($bobot)): ?>
<div class="card mb-4">
  <div class="card-header"><div class="card-title">Bobot Kriteria (Hasil AHP)</div></div>
  <div class="card-body" style="padding:0">
    <div class="table-wrap">
      <table>
        <thead><tr><th>Kode</th><th>Nama Kriteria</th><th>Jenis</th><th>Bobot</th><th>Persentase</th><th>Distribusi</th></tr></thead>
        <tbody>
        <?php usort($bobot, fn($a,$b) => $b['bobot'] <=> $a['bobot']);
        foreach ($bobot as $b): ?>
        <tr>
          <td><span class="badge badge-info"><?= $b['kode'] ?></span></td>
          <td><?= htmlspecialchars($b['nama_k']) ?></td>
          <td><?= $b['jenis']==='benefit' ? '<span class="badge badge-success">Benefit</span>' : '<span class="badge badge-warning">Cost</span>' ?></td>
          <td class="mono font-bold"><?= number_format($b['bobot'],4) ?></td>
          <td class="mono"><?= number_format($b['bobot']*100,2) ?>%</td>
          <td style="width:160px"><div class="progress-bar-wrap"><div class="progress-bar" style="width:<?= round($b['bobot']*100) ?>%"></div></div></td>
        </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
<?php endif; ?>

<!-- Hasil Ranking -->
<div class="card">
  <div class="card-header">
    <div>
      <div class="card-title"><i class="fas fa-medal" style="margin-right:8px;color:var(--accent)"></i>Hasil Perangkingan Seleksi Karyawan</div>
      <div class="card-subtitle">Periode: <?= htmlspecialchars($periode['nama']) ?> — <?= date('d F Y') ?></div>
    </div>
  </div>
  <div class="card-body" style="padding:0">
    <div class="table-wrap">
      <table>
        <thead><tr>
          <th>Peringkat</th><th>Kode</th><th>Nama Karyawan</th>
          <th>Pendidikan</th><th>IPK</th><th>Pengalaman</th>
          <th>D+</th><th>D-</th><th>Ci</th><th>Skor</th><th>Keterangan</th>
        </tr></thead>
        <tbody>
        <?php foreach ($hasil as $h):
            $rank = $h['peringkat'];
            $rankClass = $rank==1 ? 'rank-1' : ($rank==2 ? 'rank-2' : ($rank==3 ? 'rank-3' : 'rank-other'));
            $lulus = $rank <= 3;
        ?>
        <tr style="<?= $lulus ? 'background:rgba(26,122,74,.04)' : '' ?>">
          <td class="text-center"><span class="rank-badge <?= $rankClass ?>"><?= $rank ?></span></td>
          <td><span class="badge badge-info"><?= htmlspecialchars($h['kode']) ?></span></td>
          <td>
            <strong><?= htmlspecialchars($h['nama']) ?></strong>
            <?php if ($rank === 1): ?><span style="margin-left:6px;font-size:1rem">🥇</span><?php endif; ?>
          </td>
          <td><?= htmlspecialchars($h['pendidikan'] ?: '-') ?></td>
          <td class="mono"><?= $h['ipk'] ? number_format($h['ipk'],2) : '-' ?></td>
          <td><?= $h['pengalaman_tahun'] ?> thn</td>
          <td class="mono"><?= number_format($h['d_plus'],5) ?></td>
          <td class="mono"><?= number_format($h['d_minus'],5) ?></td>
          <td class="mono font-bold"><?= number_format($h['nilai_ci'],4) ?></td>
          <td style="width:120px">
            <div class="progress-bar-wrap"><div class="progress-bar <?= $h['nilai_ci']>=.5 ? 'success' : 'accent' ?>" style="width:<?= round($h['nilai_ci']*100) ?>%"></div></div>
            <div class="text-xs mono text-muted mt-1"><?= number_format($h['nilai_ci']*100,1) ?>%</div>
          </td>
          <td><?= $lulus ? '<span class="badge badge-success">✓ DITERIMA</span>' : '<span class="badge badge-danger">✗ Tidak Diterima</span>' ?></td>
        </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<div style="margin-top:24px;padding:16px;background:var(--gray-50);border:1px solid var(--gray-200);border-radius:var(--radius);font-size:.82rem;color:var(--gray-600)">
  <strong>Catatan:</strong> Laporan ini dihasilkan secara otomatis oleh Sistem Pendukung Keputusan menggunakan metode AHP (Analytical Hierarchy Process) untuk pembobotan kriteria dan TOPSIS (Technique for Order Preference by Similarity to Ideal Solution) untuk perangkingan alternatif. Nilai Ci mendekati 1 menunjukkan kandidat mendekati solusi ideal positif.
</div>

<style>
@media print {
  .sidebar, .topbar, .btn, .stats-grid { display:none !important; }
  .main { margin-left:0 !important; }
  .card { box-shadow:none !important; border:1px solid #ccc !important; }
}
</style>
<?php endif; ?>
<?php require_once '../includes/footer.php'; ?>