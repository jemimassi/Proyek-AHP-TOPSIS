<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';
if (!isLoggedIn() || !hasRole('admin')) redirect(APP_URL . '/login.php');

$db       = getDB();
$periode  = getPeriodeAktif();
$pid      = $periode['id'] ?? 0;

$totalKriteria   = $db->query("SELECT COUNT(*) FROM kriteria WHERE aktif=1")->fetch_row()[0];
$totalAlternatif = $db->query("SELECT COUNT(*) FROM alternatif WHERE status='aktif'")->fetch_row()[0];
$totalResponden  = $db->query("SELECT COUNT(*) FROM users WHERE role='responden' AND aktif=1")->fetch_row()[0];
$totalKaryawan   = $db->query("SELECT COUNT(*) FROM users WHERE role='karyawan' AND aktif=1")->fetch_row()[0];

// Responden yang sudah mengisi kuesioner kriteria
$sudahIsiKrit = $pid ? count(getRespondenYangMengisi($pid, 'kriteria')) : 0;

// Cek apakah sudah ada hasil perhitungan
$adaHasil = $pid ? $db->query("SELECT COUNT(*) FROM hasil_perhitungan WHERE periode_id=$pid")->fetch_row()[0] > 0 : false;

$pageTitle  = 'Dashboard Admin';
$activePage = 'dashboard';
require_once '../includes/header.php';
?>

<div class="stats-grid">
  <div class="stat-card">
    <div class="stat-icon blue"><i class="fas fa-list-check" style="color:var(--primary)"></i></div>
    <div><div class="stat-value"><?= $totalKriteria ?></div><div class="stat-label">Total Kriteria</div></div>
  </div>
  <div class="stat-card">
    <div class="stat-icon green"><i class="fas fa-users" style="color:var(--success)"></i></div>
    <div><div class="stat-value"><?= $totalAlternatif ?></div><div class="stat-label">Calon Karyawan</div></div>
  </div>
  <div class="stat-card">
    <div class="stat-icon amber"><i class="fas fa-user-tie" style="color:var(--warning)"></i></div>
    <div><div class="stat-value"><?= $totalResponden ?></div><div class="stat-label">Responden</div></div>
  </div>
  <div class="stat-card">
    <div class="stat-icon red"><i class="fas fa-id-card" style="color:var(--danger)"></i></div>
    <div><div class="stat-value"><?= $totalKaryawan ?></div><div class="stat-label">Akun Karyawan</div></div>
  </div>
</div>

<div class="grid-2" style="gap:20px">
  <!-- Status Periode -->
  <div class="card">
    <div class="card-header">
      <div><div class="card-title"><i class="fas fa-calendar-alt" style="margin-right:8px;color:var(--primary)"></i>Periode Aktif</div></div>
      <a href="<?= APP_URL ?>/admin/periode.php" class="btn btn-ghost btn-sm">Kelola</a>
    </div>
    <div class="card-body">
      <?php if ($periode): ?>
        <p class="font-bold" style="font-size:1.05rem"><?= htmlspecialchars($periode['nama']) ?></p>
        <p class="text-sm text-muted mt-1"><?= htmlspecialchars($periode['keterangan']) ?></p>
        <div class="mt-3">
          <span class="badge badge-success"><i class="fas fa-circle" style="font-size:.5rem"></i> Aktif</span>
        </div>
        <hr style="margin:16px 0;border:none;border-top:1px solid var(--gray-100)">
        <div class="flex items-center justify-between text-sm">
          <span class="text-muted">Kuesioner Kriteria Terisi:</span>
          <strong><?= $sudahIsiKrit ?>/<?= $totalResponden ?> Responden</strong>
        </div>
        <div class="progress-bar-wrap mt-2">
          <div class="progress-bar" style="width:<?= $totalResponden > 0 ? round($sudahIsiKrit/$totalResponden*100) : 0 ?>%"></div>
        </div>
      <?php else: ?>
        <div class="alert alert-warning"><i class="fas fa-exclamation-triangle"></i> Belum ada periode aktif. <a href="<?= APP_URL ?>/admin/periode.php">Buat periode</a></div>
      <?php endif; ?>
    </div>
  </div>

  <!-- Alur Kerja -->
  <div class="card">
    <div class="card-header">
      <div><div class="card-title"><i class="fas fa-route" style="margin-right:8px;color:var(--primary)"></i>Alur Perhitungan</div></div>
    </div>
    <div class="card-body">
      <?php
      $step1 = $totalKriteria >= 2 && $totalAlternatif >= 2;
      $step2 = $sudahIsiKrit >= 1;
      $step3 = $adaHasil;
      ?>
      <div style="display:flex;flex-direction:column;gap:12px">
        <div class="flex items-center gap-3 p-4 rounded border <?= $step1 ? 'border-success' : 'border' ?>" style="<?= $step1 ? 'background:var(--success-bg)' : '' ?>">
          <div style="width:32px;height:32px;border-radius:50%;display:flex;align-items:center;justify-content:center;background:<?= $step1 ? 'var(--success)' : 'var(--gray-200)' ?>;color:<?= $step1 ? '#fff' : 'var(--gray-500)' ?>;font-weight:700;flex-shrink:0">1</div>
          <div>
            <div class="text-sm font-bold">Setup Data</div>
            <div class="text-xs text-muted">Kriteria & calon karyawan</div>
          </div>
          <?= $step1 ? '<span class="badge badge-success" style="margin-left:auto">✓ Selesai</span>' : '<a href="' . APP_URL . '/admin/kriteria.php" class="btn btn-ghost btn-sm" style="margin-left:auto">Mulai</a>' ?>
        </div>
        <div class="flex items-center gap-3 p-4 rounded border <?= $step2 ? 'border-success' : 'border' ?>" style="<?= $step2 ? 'background:var(--success-bg)' : '' ?>">
          <div style="width:32px;height:32px;border-radius:50%;display:flex;align-items:center;justify-content:center;background:<?= $step2 ? 'var(--success)' : 'var(--gray-200)' ?>;color:<?= $step2 ? '#fff' : 'var(--gray-500)' ?>;font-weight:700;flex-shrink:0">2</div>
          <div>
            <div class="text-sm font-bold">Kuesioner AHP</div>
            <div class="text-xs text-muted">Responden mengisi perbandingan</div>
          </div>
          <?= $step2 ? '<span class="badge badge-success" style="margin-left:auto">✓ Ada Data</span>' : '<span class="badge badge-warning" style="margin-left:auto">Menunggu</span>' ?>
        </div>
        <div class="flex items-center gap-3 p-4 rounded border <?= $step3 ? 'border-success' : 'border' ?>" style="<?= $step3 ? 'background:var(--success-bg)' : '' ?>">
          <div style="width:32px;height:32px;border-radius:50%;display:flex;align-items:center;justify-content:center;background:<?= $step3 ? 'var(--success)' : 'var(--gray-200)' ?>;color:<?= $step3 ? '#fff' : 'var(--gray-500)' ?>;font-weight:700;flex-shrink:0">3</div>
          <div>
            <div class="text-sm font-bold">Hitung & Laporan</div>
            <div class="text-xs text-muted">AHP + TOPSIS → Ranking</div>
          </div>
          <?php if ($step3): ?>
            <a href="<?= APP_URL ?>/admin/laporan.php" class="btn btn-success btn-sm" style="margin-left:auto">Lihat</a>
          <?php else: ?>
            <a href="<?= APP_URL ?>/admin/hitung_topsis.php" class="btn btn-primary btn-sm" style="margin-left:auto">Hitung</a>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- Tabel Hasil Terakhir -->
<?php if ($adaHasil): ?>
<div class="card mt-4">
  <div class="card-header">
    <div><div class="card-title"><i class="fas fa-trophy" style="margin-right:8px;color:var(--accent)"></i>Hasil Ranking Terbaru</div></div>
    <a href="<?= APP_URL ?>/admin/laporan.php" class="btn btn-primary btn-sm">Laporan Lengkap</a>
  </div>
  <div class="card-body" style="padding:0">
    <div class="table-wrap">
      <table>
        <thead><tr>
          <th>Peringkat</th><th>Nama Karyawan</th><th>Nilai Ci</th><th>D+</th><th>D-</th><th>Status</th>
        </tr></thead>
        <tbody>
        <?php
        $hasil = $db->query("SELECT h.*, a.nama, a.kode FROM hasil_perhitungan h JOIN alternatif a ON h.alternatif_id=a.id WHERE h.periode_id=$pid ORDER BY h.peringkat ASC LIMIT 7");
        while ($r = $hasil->fetch_assoc()):
            $rankClass = $r['peringkat']==1 ? 'rank-1' : ($r['peringkat']==2 ? 'rank-2' : ($r['peringkat']==3 ? 'rank-3' : 'rank-other'));
        ?>
        <tr>
          <td class="text-center"><span class="rank-badge <?= $rankClass ?>"><?= $r['peringkat'] ?></span></td>
          <td><strong><?= htmlspecialchars($r['nama']) ?></strong><br><span class="text-xs text-muted"><?= $r['kode'] ?></span></td>
          <td><span class="mono"><?= number_format($r['nilai_ci'], 4) ?></span>
            <div class="progress-bar-wrap mt-1" style="width:100px"><div class="progress-bar <?= $r['nilai_ci']>=.5 ? 'success' : 'accent' ?>" style="width:<?= round($r['nilai_ci']*100) ?>%"></div></div>
          </td>
          <td class="mono"><?= number_format($r['d_plus'], 5) ?></td>
          <td class="mono"><?= number_format($r['d_minus'], 5) ?></td>
          <td><?php if ($r['peringkat'] <= 3): ?><span class="badge badge-success">Direkomendasikan</span><?php else: ?><span class="badge badge-gray">Tidak Diprioritaskan</span><?php endif; ?></td>
        </tr>
        <?php endwhile; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
<?php endif; ?>

<?php require_once '../includes/footer.php'; ?>