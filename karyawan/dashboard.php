<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';
if (!isLoggedIn() || !hasRole('karyawan')) redirect(APP_URL . '/login.php');

$db      = getDB();
$uid     = $_SESSION['user_id'];
$periode = getPeriodeAktif();
$pid     = $periode['id'] ?? 0;

// Ambil data alternatif milik user ini
$stmt = $db->prepare("SELECT * FROM alternatif WHERE user_id=? AND status='aktif' LIMIT 1");
$stmt->bind_param('i', $uid);
$stmt->execute();
$myAlt = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Ambil hasil ranking jika ada
$myHasil = null;
if ($myAlt && $pid) {
    $stmt = $db->prepare("SELECT * FROM hasil_perhitungan WHERE periode_id=? AND alternatif_id=?");
    $stmt->bind_param('ii', $pid, $myAlt['id']);
    $stmt->execute();
    $myHasil = $stmt->get_result()->fetch_assoc();
    $stmt->close();
}

// Total peserta
$totalPeserta = $pid ? $db->query("SELECT COUNT(*) FROM hasil_perhitungan WHERE periode_id=$pid")->fetch_row()[0] : 0;

$pageTitle  = 'Dashboard Karyawan';
$activePage = 'dashboard';
require_once '../includes/header.php';
?>

<!-- Greeting Card -->
<div style="background:linear-gradient(135deg,var(--primary) 0%,var(--primary-light) 100%);border-radius:var(--radius-lg);padding:28px 32px;color:#fff;margin-bottom:24px;position:relative;overflow:hidden">
  <div style="position:absolute;right:-20px;top:-20px;width:140px;height:140px;border-radius:50%;background:rgba(255,255,255,.06)"></div>
  <div style="position:absolute;right:40px;bottom:-30px;width:100px;height:100px;border-radius:50%;background:rgba(255,255,255,.04)"></div>
  <h2 style="font-size:1.3rem;font-weight:800;margin-bottom:4px">Selamat Datang, <?= htmlspecialchars($_SESSION['nama']) ?>! 👋</h2>
  <p style="opacity:.75;font-size:.88rem">Portal Calon Karyawan — <?= APP_NAME ?></p>
  <?php if ($periode): ?>
  <div style="margin-top:16px;display:inline-flex;align-items:center;gap:8px;background:rgba(255,255,255,.15);padding:8px 16px;border-radius:20px;font-size:.83rem">
    <i class="fas fa-calendar-check"></i> Periode Aktif: <strong><?= htmlspecialchars($periode['nama']) ?></strong>
  </div>
  <?php endif; ?>
</div>

<!-- Stats -->
<div class="stats-grid mb-4">
  <div class="stat-card">
    <div class="stat-icon <?= $myAlt ? 'green' : 'red' ?>">
      <i class="fas fa-id-card" style="color:var(--<?= $myAlt ? 'success' : 'danger' ?>)"></i>
    </div>
    <div>
      <div class="stat-value"><?= $myAlt ? '✓' : '✗' ?></div>
      <div class="stat-label">Status Terdaftar</div>
    </div>
  </div>
  <div class="stat-card">
    <div class="stat-icon <?= $myHasil ? 'amber' : 'blue' ?>">
      <i class="fas fa-trophy" style="color:var(--<?= $myHasil ? 'warning' : 'primary' ?>)"></i>
    </div>
    <div>
      <div class="stat-value"><?= $myHasil ? '#'.$myHasil['peringkat'] : '-' ?></div>
      <div class="stat-label">Peringkat Saya</div>
    </div>
  </div>
  <div class="stat-card">
    <div class="stat-icon blue">
      <i class="fas fa-chart-line" style="color:var(--primary)"></i>
    </div>
    <div>
      <div class="stat-value"><?= $myHasil ? number_format($myHasil['nilai_ci'],3) : '-' ?></div>
      <div class="stat-label">Nilai Preferensi (Ci)</div>
    </div>
  </div>
  <div class="stat-card">
    <div class="stat-icon green">
      <i class="fas fa-users" style="color:var(--success)"></i>
    </div>
    <div>
      <div class="stat-value"><?= $totalPeserta ?: '-' ?></div>
      <div class="stat-label">Total Peserta Seleksi</div>
    </div>
  </div>
</div>

<div class="grid-2" style="gap:20px">
  <!-- Profil Singkat -->
  <div class="card">
    <div class="card-header">
      <div class="card-title"><i class="fas fa-user-circle" style="margin-right:8px;color:var(--primary)"></i>Profil Saya</div>
      <a href="<?= APP_URL ?>/karyawan/profil.php" class="btn btn-ghost btn-sm">Lihat Detail</a>
    </div>
    <div class="card-body">
      <?php if ($myAlt): ?>
      <div style="display:flex;flex-direction:column;gap:12px">
        <div class="flex items-center gap-3">
          <div style="width:52px;height:52px;border-radius:50%;background:var(--primary);display:flex;align-items:center;justify-content:center;font-size:1.4rem;font-weight:800;color:#fff;flex-shrink:0">
            <?= strtoupper(mb_substr($myAlt['nama'],0,1)) ?>
          </div>
          <div>
            <div class="font-bold"><?= htmlspecialchars($myAlt['nama']) ?></div>
            <div class="text-xs text-muted"><?= htmlspecialchars($myAlt['kode']) ?></div>
          </div>
        </div>
        <?php
        $rows = [
            ['Pendidikan', $myAlt['pendidikan'] ?: '-', 'fa-graduation-cap'],
            ['Jurusan', $myAlt['jurusan'] ?: '-', 'fa-book'],
            ['Universitas', $myAlt['universitas'] ?: '-', 'fa-university'],
            ['IPK', $myAlt['ipk'] ? number_format($myAlt['ipk'],2) : '-', 'fa-star'],
            ['Pengalaman', $myAlt['pengalaman_tahun'].' tahun', 'fa-briefcase'],
            ['Email', $myAlt['email'] ?: '-', 'fa-envelope'],
        ];
        foreach ($rows as [$label,$val,$icon]): ?>
        <div class="flex items-center gap-3" style="padding:8px 0;border-bottom:1px solid var(--gray-100)">
          <i class="fas <?= $icon ?>" style="width:16px;color:var(--gray-400);font-size:.85rem"></i>
          <span class="text-xs text-muted" style="width:80px;flex-shrink:0"><?= $label ?></span>
          <span class="text-sm font-bold"><?= htmlspecialchars($val) ?></span>
        </div>
        <?php endforeach; ?>
      </div>
      <?php else: ?>
      <div class="alert alert-warning"><i class="fas fa-exclamation-triangle"></i> Data profil Anda belum terdaftar sebagai calon karyawan. Hubungi admin.</div>
      <?php endif; ?>
    </div>
  </div>

  <!-- Hasil Seleksi Singkat -->
  <div class="card">
    <div class="card-header">
      <div class="card-title"><i class="fas fa-chart-bar" style="margin-right:8px;color:var(--primary)"></i>Status Seleksi Saya</div>
      <?php if ($myHasil): ?>
      <a href="<?= APP_URL ?>/karyawan/hasil.php" class="btn btn-primary btn-sm">Detail</a>
      <?php endif; ?>
    </div>
    <div class="card-body">
      <?php if ($myHasil): ?>
        <?php
        $rank = $myHasil['peringkat'];
        $lulus = $rank <= 3;
        $rankClass = $rank==1?'rank-1':($rank==2?'rank-2':($rank==3?'rank-3':'rank-other'));
        ?>
        <div style="text-align:center;padding:16px 0">
          <div style="font-size:3.5rem;margin-bottom:8px">
            <?= $rank==1?'🥇':($rank==2?'🥈':($rank==3?'🥉':'📋')) ?>
          </div>
          <div style="font-size:2.2rem;font-weight:800;color:var(--gray-800)">Peringkat #<?= $rank ?></div>
          <div class="text-muted text-sm mt-1">dari <?= $totalPeserta ?> peserta</div>
          <div style="margin:16px 0">
            <?= $lulus
              ? '<span class="badge badge-success" style="font-size:.9rem;padding:8px 20px">✓ DITERIMA / DIREKOMENDASIKAN</span>'
              : '<span class="badge badge-danger" style="font-size:.9rem;padding:8px 20px">Tidak Masuk Prioritas</span>' ?>
          </div>
        </div>

        <hr style="border:none;border-top:1px solid var(--gray-100);margin:12px 0">

        <div style="display:flex;flex-direction:column;gap:10px">
          <div class="flex justify-between items-center">
            <span class="text-sm text-muted">Nilai Preferensi (Ci)</span>
            <span class="mono font-bold"><?= number_format($myHasil['nilai_ci'],4) ?></span>
          </div>
          <div class="progress-bar-wrap">
            <div class="progress-bar <?= $myHasil['nilai_ci']>=.5?'success':'accent' ?>" style="width:<?= round($myHasil['nilai_ci']*100) ?>%"></div>
          </div>
          <div class="flex justify-between text-xs text-muted">
            <span>Jarak ke A+ (D+): <span class="mono"><?= number_format($myHasil['d_plus'],5) ?></span></span>
            <span>Jarak ke A- (D-): <span class="mono"><?= number_format($myHasil['d_minus'],5) ?></span></span>
          </div>
        </div>

      <?php elseif ($myAlt): ?>
        <div style="text-align:center;padding:32px 16px;color:var(--gray-400)">
          <i class="fas fa-hourglass-half" style="font-size:3rem;display:block;margin-bottom:16px"></i>
          <p class="font-bold">Hasil Belum Tersedia</p>
          <p class="text-sm mt-2">Proses seleksi masih berlangsung. Pantau terus halaman ini.</p>
        </div>
      <?php else: ?>
        <div style="text-align:center;padding:32px 16px;color:var(--gray-400)">
          <i class="fas fa-user-slash" style="font-size:3rem;display:block;margin-bottom:16px"></i>
          <p class="font-bold">Belum Terdaftar</p>
          <p class="text-sm mt-2">Anda belum terdaftar sebagai calon karyawan dalam periode ini.</p>
        </div>
      <?php endif; ?>
    </div>
  </div>
</div>

<!-- Informasi Proses Seleksi -->
<div class="card mt-4">
  <div class="card-header"><div class="card-title"><i class="fas fa-info-circle" style="margin-right:8px;color:var(--primary)"></i>Informasi Proses Seleksi</div></div>
  <div class="card-body">
    <div class="grid-3" style="gap:16px">
      <div style="padding:16px;background:var(--primary-pale);border-radius:var(--radius);text-align:center">
        <i class="fas fa-balance-scale" style="font-size:1.8rem;color:var(--primary);display:block;margin-bottom:8px"></i>
        <div class="font-bold text-sm">Metode AHP</div>
        <div class="text-xs text-muted mt-1">Penentuan bobot kriteria oleh para responden ahli menggunakan perbandingan berpasangan</div>
      </div>
      <div style="padding:16px;background:var(--accent-light);border-radius:var(--radius);text-align:center">
        <i class="fas fa-chart-bar" style="font-size:1.8rem;color:var(--warning);display:block;margin-bottom:8px"></i>
        <div class="font-bold text-sm">Metode TOPSIS</div>
        <div class="text-xs text-muted mt-1">Perangkingan calon karyawan berdasarkan kedekatan ke solusi ideal positif dan negatif</div>
      </div>
      <div style="padding:16px;background:var(--success-bg);border-radius:var(--radius);text-align:center">
        <i class="fas fa-trophy" style="font-size:1.8rem;color:var(--success);display:block;margin-bottom:8px"></i>
        <div class="font-bold text-sm">Hasil Objektif</div>
        <div class="text-xs text-muted mt-1">Keputusan penerimaan didasarkan pada perhitungan ilmiah yang terukur dan transparan</div>
      </div>
    </div>
  </div>
</div>

<?php require_once '../includes/footer.php'; ?>