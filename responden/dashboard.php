<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';
if (!isLoggedIn() || !hasRole('responden')) redirect(APP_URL . '/login.php');

$db      = getDB();
$uid     = $_SESSION['user_id'];
$periode = getPeriodeAktif();
$pid     = $periode['id'] ?? 0;
$kriteria= getKriteriaAktif();

$sudahKrit  = $pid ? sudahIsiKuesionerKriteria($pid, $uid) : false;
$resultKrit = null;
if ($sudahKrit && $pid) {
    $m = getMatriksKriteria($pid, $uid);
    $resultKrit = hitungAHP($m);
}
$progressPenilaian = $pid ? getProgressPenilaian($pid, $uid) : ['isi'=>0,'total'=>0];
$sudahPenilaian    = $pid ? sudahIsiPenilaian($pid, $uid) : false;

$pageTitle  = 'Dashboard Responden';
$activePage = 'dashboard';
require_once '../includes/header.php';
?>

<div class="stats-grid">
  <div class="stat-card">
    <div class="stat-icon <?= $sudahKrit ? 'green':'red' ?>">
      <i class="fas fa-balance-scale" style="color:var(--<?= $sudahKrit?'success':'danger' ?>)"></i>
    </div>
    <div><div class="stat-value"><?= $sudahKrit ? '✓':'○' ?></div><div class="stat-label">Kuesioner AHP Kriteria</div></div>
  </div>
  <div class="stat-card">
    <div class="stat-icon <?= $sudahPenilaian ? 'green':'blue' ?>">
      <i class="fas fa-star" style="color:var(--<?= $sudahPenilaian?'success':'primary' ?>)"></i>
    </div>
    <div><div class="stat-value"><?= $progressPenilaian['isi'] ?>/<?= $progressPenilaian['total'] ?></div><div class="stat-label">Penilaian Alternatif</div></div>
  </div>
  <div class="stat-card">
    <div class="stat-icon <?= $resultKrit ? ($resultKrit['konsisten']?'green':'red'):'amber' ?>">
      <i class="fas fa-check-double" style="color:var(--<?= $resultKrit?($resultKrit['konsisten']?'success':'danger'):'warning' ?>)"></i>
    </div>
    <div>
      <div class="stat-value"><?= $resultKrit ? number_format($resultKrit['CR'],3):'-' ?></div>
      <div class="stat-label">Nilai CR (AHP)</div>
    </div>
  </div>
  <div class="stat-card">
    <div class="stat-icon amber">
      <i class="fas fa-list-check" style="color:var(--warning)"></i>
    </div>
    <div><div class="stat-value"><?= count($kriteria) ?></div><div class="stat-label">Total Kriteria</div></div>
  </div>
</div>

<?php if (!$periode): ?>
<div class="alert alert-warning"><i class="fas fa-exclamation-triangle"></i> Belum ada periode aktif.</div>
<?php else: ?>

<!-- Alur Kerja -->
<div class="card mb-4">
  <div class="card-header"><div class="card-title"><i class="fas fa-route" style="margin-right:8px;color:var(--primary)"></i>Alur Pengisian Kuesioner Anda</div></div>
  <div class="card-body" style="padding:0">
    <!-- Step 1: AHP Kriteria -->
    <div class="flex items-center gap-4" style="padding:16px 20px;border-bottom:1px solid var(--gray-100);<?= $sudahKrit?'background:rgba(26,122,74,.03)':'' ?>">
      <div style="width:40px;height:40px;border-radius:50%;display:flex;align-items:center;justify-content:center;background:<?= $sudahKrit?'var(--success)':'var(--primary)' ?>;color:#fff;font-weight:800;font-size:1rem;flex-shrink:0">1</div>
      <div style="flex:1">
        <div class="font-bold text-sm">Kuesioner AHP — Perbandingan Antar Kriteria</div>
        <div class="text-xs text-muted mt-1">Bandingkan kepentingan relatif antara 7 kriteria menggunakan skala Saaty 1/9–9. Menghasilkan bobot tiap kriteria.</div>
        <?php if ($resultKrit): ?>
        <div class="flex gap-3 mt-2 text-xs">
          <span class="<?= $resultKrit['konsisten']?'text-success':'text-danger' ?>">
            CR = <strong class="mono"><?= number_format($resultKrit['CR'],4) ?></strong>
            <?= $resultKrit['konsisten']?'✓ Konsisten':'✗ Tidak Konsisten — harap isi ulang' ?>
          </span>
        </div>
        <?php endif; ?>
      </div>
      <?php if ($sudahKrit): ?>
        <a href="<?= APP_URL ?>/responden/kuesioner_kriteria.php" class="btn btn-ghost btn-sm"><i class="fas fa-pencil"></i> Edit</a>
      <?php else: ?>
        <a href="<?= APP_URL ?>/responden/kuesioner_kriteria.php" class="btn btn-primary btn-sm"><i class="fas fa-play"></i> Isi Sekarang</a>
      <?php endif; ?>
    </div>

    <!-- Step 2: Penilaian Alternatif -->
    <div class="flex items-center gap-4" style="padding:16px 20px;<?= $sudahPenilaian?'background:rgba(26,122,74,.03)':'' ?>">
      <div style="width:40px;height:40px;border-radius:50%;display:flex;align-items:center;justify-content:center;background:<?= $sudahPenilaian?'var(--success)':($sudahKrit?'var(--primary)':'var(--gray-300)') ?>;color:#fff;font-weight:800;font-size:1rem;flex-shrink:0">2</div>
      <div style="flex:1">
        <div class="font-bold text-sm">Penilaian Calon Karyawan (Skala 1–5)</div>
        <div class="text-xs text-muted mt-1">Beri nilai <strong>1–5</strong> untuk setiap calon karyawan pada setiap kriteria. Nilai ini akan dirata-rata dari semua responden sebagai matriks keputusan TOPSIS.</div>
        <?php if ($progressPenilaian['total'] > 0): ?>
        <div class="mt-2">
          <div class="progress-bar-wrap" style="width:200px">
            <div class="progress-bar success" style="width:<?= round($progressPenilaian['isi']/$progressPenilaian['total']*100) ?>%"></div>
          </div>
          <span class="text-xs text-muted"><?= $progressPenilaian['isi'] ?>/<?= $progressPenilaian['total'] ?> terisi</span>
        </div>
        <?php endif; ?>
      </div>
      <?php if ($sudahPenilaian): ?>
        <a href="<?= APP_URL ?>/responden/penilaian_alternatif.php" class="btn btn-ghost btn-sm"><i class="fas fa-pencil"></i> Edit</a>
      <?php else: ?>
        <a href="<?= APP_URL ?>/responden/penilaian_alternatif.php" class="btn btn-<?= $sudahKrit?'primary':'ghost' ?> btn-sm">
          <i class="fas fa-<?= $sudahKrit?'play':'lock' ?>"></i> <?= $sudahKrit?'Isi Sekarang':'Isi Dulu Step 1' ?>
        </a>
      <?php endif; ?>
    </div>
  </div>
</div>

<!-- Info Bobot AHP Sementara -->
<?php if ($resultKrit && $resultKrit['konsisten']): ?>
<div class="card">
  <div class="card-header"><div class="card-title">Bobot Kriteria Anda (Sementara)</div>
    <span class="badge badge-success">CR = <?= number_format($resultKrit['CR'],4) ?> ✓</span>
  </div>
  <div class="card-body" style="padding:0">
    <div class="table-wrap">
      <table>
        <thead><tr><th>Kriteria</th><th>Bobot</th><th>Persentase</th><th>Distribusi</th></tr></thead>
        <tbody>
        <?php foreach ($kriteria as $i => $k): ?>
        <tr>
          <td><span class="badge badge-info"><?= $k['kode'] ?></span> <?= htmlspecialchars($k['nama']) ?></td>
          <td class="mono font-bold"><?= number_format($resultKrit['weights'][$i],4) ?></td>
          <td class="mono"><?= number_format($resultKrit['weights'][$i]*100,2) ?>%</td>
          <td style="width:150px"><div class="progress-bar-wrap"><div class="progress-bar" style="width:<?= round($resultKrit['weights'][$i]*100) ?>%"></div></div></td>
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