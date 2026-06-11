<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';
if (!isLoggedIn() || !hasRole('karyawan')) redirect(APP_URL . '/login.php');

$db      = getDB();
$uid     = $_SESSION['user_id'];
$periode = getPeriodeAktif();
$pid     = $periode['id'] ?? 0;

// Data alternatif milik user
$stmt = $db->prepare("SELECT * FROM alternatif WHERE user_id=? AND status='aktif' LIMIT 1");
$stmt->bind_param('i', $uid); $stmt->execute();
$myAlt = $stmt->get_result()->fetch_assoc(); $stmt->close();

// Hasil saya
$myHasil = null;
if ($myAlt && $pid) {
    $stmt = $db->prepare("SELECT * FROM hasil_perhitungan WHERE periode_id=? AND alternatif_id=?");
    $stmt->bind_param('ii', $pid, $myAlt['id']); $stmt->execute();
    $myHasil = $stmt->get_result()->fetch_assoc(); $stmt->close();
}

// Semua hasil (untuk konteks ranking)
$semuaHasil = [];
if ($pid) {
    $res = $db->query("SELECT h.*, a.nama, a.kode FROM hasil_perhitungan h JOIN alternatif a ON h.alternatif_id=a.id WHERE h.periode_id=$pid ORDER BY h.peringkat ASC");
    while ($r = $res->fetch_assoc()) $semuaHasil[] = $r;
}

// Bobot kriteria
$bobotKrit = [];
if ($pid) {
    $res = $db->query("SELECT bk.bobot, k.kode, k.nama as nama_k FROM bobot_kriteria bk JOIN kriteria k ON bk.kriteria_id=k.id WHERE bk.periode_id=$pid ORDER BY k.urutan");
    while ($r = $res->fetch_assoc()) $bobotKrit[] = $r;
}

$pageTitle  = 'Hasil Seleksi Saya';
$activePage = 'hasil';
require_once '../includes/header.php';
?>

<?php if (!$periode): ?>
<div class="alert alert-warning"><i class="fas fa-exclamation-triangle"></i> Belum ada periode seleksi aktif saat ini.</div>
<?php elseif (!$myAlt): ?>
<div class="alert alert-warning"><i class="fas fa-exclamation-triangle"></i> Anda belum terdaftar sebagai calon karyawan. Hubungi admin.</div>
<?php elseif (!$myHasil): ?>
<div style="text-align:center;padding:60px 20px">
  <div style="font-size:5rem;margin-bottom:16px">⏳</div>
  <h2 style="color:var(--gray-700)">Hasil Belum Tersedia</h2>
  <p class="text-muted mt-2">Proses penilaian dan perhitungan masih berlangsung. Silakan pantau halaman ini secara berkala.</p>
  <div style="margin-top:24px;padding:16px;background:var(--gray-50);border-radius:var(--radius);display:inline-block;text-align:left;max-width:360px">
    <p class="text-sm font-bold mb-2">Periode: <?= htmlspecialchars($periode['nama']) ?></p>
    <p class="text-xs text-muted">Data Anda telah terdaftar sebagai <strong><?= htmlspecialchars($myAlt['kode']) ?> — <?= htmlspecialchars($myAlt['nama']) ?></strong>. Hasil akan muncul setelah admin menyelesaikan proses perhitungan.</p>
  </div>
</div>
<?php else:
  $rank   = $myHasil['peringkat'];
  $total  = count($semuaHasil);
  $lulus  = $rank <= 3;
  $rankClass = $rank==1?'rank-1':($rank==2?'rank-2':($rank==3?'rank-3':'rank-other'));
?>

<!-- Hasil Utama -->
<div style="background:linear-gradient(135deg,<?= $lulus ? 'var(--success),#2d9b6a' : 'var(--gray-700),var(--gray-800)' ?> 100%);border-radius:var(--radius-lg);padding:36px;color:#fff;margin-bottom:24px;text-align:center;position:relative;overflow:hidden">
  <div style="position:absolute;left:-20px;top:-20px;width:120px;height:120px;border-radius:50%;background:rgba(255,255,255,.07)"></div>
  <div style="position:absolute;right:-10px;bottom:-30px;width:150px;height:150px;border-radius:50%;background:rgba(255,255,255,.05)"></div>
  <div style="font-size:4rem;margin-bottom:8px"><?= $rank==1?'🥇':($rank==2?'🥈':($rank==3?'🥉':($lulus?'🏅':'📋'))) ?></div>
  <h1 style="font-size:2.5rem;font-weight:900;margin-bottom:4px">Peringkat #<?= $rank ?></h1>
  <p style="opacity:.8;font-size:.95rem">dari <?= $total ?> peserta seleksi</p>
  <div style="margin-top:20px;display:inline-block;padding:12px 28px;border-radius:30px;background:rgba(255,255,255,.2);font-size:1rem;font-weight:700;border:2px solid rgba(255,255,255,.4)">
    <?= $lulus ? '✓ DITERIMA / DIREKOMENDASIKAN' : '✗ Tidak Masuk Prioritas Penerimaan' ?>
  </div>
</div>

<!-- Kartu Nilai -->
<div class="stats-grid mb-4">
  <div class="stat-card">
    <div class="stat-icon amber"><i class="fas fa-bullseye" style="color:var(--warning)"></i></div>
    <div>
      <div class="stat-value mono"><?= number_format($myHasil['nilai_ci'],4) ?></div>
      <div class="stat-label">Nilai Preferensi (Ci)</div>
    </div>
  </div>
  <div class="stat-card">
    <div class="stat-icon blue"><i class="fas fa-arrow-up" style="color:var(--primary)"></i></div>
    <div>
      <div class="stat-value mono"><?= number_format($myHasil['d_plus'],5) ?></div>
      <div class="stat-label">Jarak ke A+ (D+)</div>
    </div>
  </div>
  <div class="stat-card">
    <div class="stat-icon green"><i class="fas fa-arrow-down" style="color:var(--success)"></i></div>
    <div>
      <div class="stat-value mono"><?= number_format($myHasil['d_minus'],5) ?></div>
      <div class="stat-label">Jarak ke A- (D-)</div>
    </div>
  </div>
  <div class="stat-card">
    <div class="stat-icon <?= $lulus?'green':'red' ?>"><i class="fas fa-percent" style="color:var(--<?= $lulus?'success':'danger' ?>)"></i></div>
    <div>
      <div class="stat-value"><?= number_format($myHasil['nilai_ci']*100,1) ?>%</div>
      <div class="stat-label">Skor Persentase</div>
    </div>
  </div>
</div>

<!-- Progress Skor -->
<div class="card mb-4">
  <div class="card-header"><div class="card-title">Visualisasi Skor Anda</div></div>
  <div class="card-body">
    <div style="margin-bottom:8px;display:flex;justify-content:space-between">
      <span class="text-sm font-bold">Nilai Preferensi Ci = <?= number_format($myHasil['nilai_ci'],4) ?></span>
      <span class="text-sm text-muted"><?= number_format($myHasil['nilai_ci']*100,1) ?>%</span>
    </div>
    <div class="progress-bar-wrap" style="height:14px">
      <div class="progress-bar <?= $myHasil['nilai_ci']>=.5?'success':'accent' ?>" style="width:<?= round($myHasil['nilai_ci']*100) ?>%;height:100%"></div>
    </div>
    <div class="flex justify-between text-xs text-muted mt-1"><span>0 (Terburuk)</span><span>0.5</span><span>1 (Terbaik)</span></div>
  </div>
</div>

<!-- Ranking Semua Peserta -->
<div class="card mb-4">
  <div class="card-header">
    <div class="card-title"><i class="fas fa-list-ol" style="margin-right:8px;color:var(--primary)"></i>Ranking Seluruh Peserta</div>
    <span class="badge badge-info"><?= $total ?> Peserta</span>
  </div>
  <div class="card-body" style="padding:0">
    <div class="table-wrap">
      <table>
        <thead><tr><th>Peringkat</th><th>Kode</th><th>Nama</th><th>Nilai Ci</th><th>Skor</th><th>Status</th></tr></thead>
        <tbody>
        <?php foreach ($semuaHasil as $h):
            $isMe   = ($myAlt && $h['alternatif_id'] == $myAlt['id']);
            $rc     = $h['peringkat']==1?'rank-1':($h['peringkat']==2?'rank-2':($h['peringkat']==3?'rank-3':'rank-other'));
            $hlulus = $h['peringkat'] <= 3;
        ?>
        <tr style="<?= $isMe ? 'background:var(--primary-pale);font-weight:600;' : '' ?>">
          <td class="text-center"><span class="rank-badge <?= $rc ?>"><?= $h['peringkat'] ?></span></td>
          <td>
            <span class="badge <?= $isMe?'badge-info':'badge-gray' ?>"><?= htmlspecialchars($h['kode']) ?></span>
            <?= $isMe ? '<span class="text-xs text-primary" style="margin-left:4px">◀ Saya</span>' : '' ?>
          </td>
          <td><?= htmlspecialchars($h['nama']) ?></td>
          <td class="mono font-bold"><?= number_format($h['nilai_ci'],4) ?></td>
          <td style="width:130px">
            <div class="progress-bar-wrap"><div class="progress-bar <?= $h['nilai_ci']>=.5?'success':'accent' ?>" style="width:<?= round($h['nilai_ci']*100) ?>%"></div></div>
            <div class="text-xs mono text-muted"><?= number_format($h['nilai_ci']*100,1) ?>%</div>
          </td>
          <td><?= $hlulus ? '<span class="badge badge-success">Diterima</span>' : '<span class="badge badge-danger">Tidak</span>' ?></td>
        </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<!-- Bobot Kriteria yang Digunakan -->
<?php if (!empty($bobotKrit)): ?>
<div class="card">
  <div class="card-header"><div class="card-title"><i class="fas fa-balance-scale" style="margin-right:8px;color:var(--primary)"></i>Bobot Kriteria yang Digunakan</div></div>
  <div class="card-body">
    <p class="text-sm text-muted mb-3">Berikut adalah bobot setiap kriteria yang digunakan dalam perhitungan, dihasilkan dari kuesioner AHP para responden ahli.</p>
    <div style="display:flex;flex-direction:column;gap:10px">
      <?php usort($bobotKrit, fn($a,$b)=>$b['bobot']<=>$a['bobot']);
      foreach ($bobotKrit as $b): ?>
      <div>
        <div class="flex justify-between text-sm mb-1">
          <span><span class="badge badge-info" style="margin-right:6px"><?= $b['kode'] ?></span><?= htmlspecialchars($b['nama_k']) ?></span>
          <span class="mono font-bold"><?= number_format($b['bobot']*100,1) ?>%</span>
        </div>
        <div class="progress-bar-wrap"><div class="progress-bar" style="width:<?= round($b['bobot']*100) ?>%"></div></div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</div>
<?php endif; ?>

<div style="margin-top:20px;padding:14px 18px;background:var(--gray-50);border:1px solid var(--gray-200);border-radius:var(--radius);font-size:.8rem;color:var(--gray-500)">
  <strong>Catatan:</strong> Nilai Ci (Closeness Coefficient) mendekati 1 berarti kandidat lebih dekat ke solusi ideal positif. Periode seleksi: <strong><?= htmlspecialchars($periode['nama']) ?></strong>. Keputusan ini dihasilkan secara komputasi menggunakan metode AHP-TOPSIS.
</div>

<?php endif; ?>
<?php require_once '../includes/footer.php'; ?>