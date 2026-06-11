<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';
if (!isLoggedIn() || !hasRole('admin')) redirect(APP_URL . '/login.php');

$db      = getDB();
$periode = getPeriodeAktif();
$pid     = $periode['id'] ?? 0;

$kriteria   = getKriteriaAktif();
$responden  = getAllResponden();
$n          = count($kriteria);

$pageTitle  = 'Hasil Perhitungan AHP';
$activePage = 'hitung_ahp';
require_once '../includes/header.php';
?>

<?php if (!$periode): ?>
<div class="alert alert-warning"><i class="fas fa-exclamation-triangle"></i> Belum ada periode aktif.</div>
<?php else: ?>

<div class="alert alert-info mb-4"><i class="fas fa-info-circle"></i> Periode: <strong><?= htmlspecialchars($periode['nama']) ?></strong></div>

<!-- Per Responden -->
<?php foreach ($responden as $r):
    $matrix = getMatriksKriteria($pid, $r['id']);
    $result = hitungAHP($matrix);
?>
<div class="card mb-4">
  <div class="card-header">
    <div>
      <div class="card-title">
        <i class="fas fa-user-tie" style="margin-right:8px;color:var(--primary)"></i>
        <?= htmlspecialchars($r['nama']) ?>
      </div>
      <div class="card-subtitle">Responden: <?= $r['username'] ?></div>
    </div>
    <?php if ($result): ?>
      <?= $result['konsisten'] ? '<span class="badge badge-success">✓ Konsisten (CR = ' . number_format($result['CR'],4) . ')</span>' : '<span class="badge badge-danger">✗ Tidak Konsisten (CR = ' . number_format($result['CR'],4) . ')</span>' ?>
    <?php else: ?>
      <span class="badge badge-warning">Belum mengisi kuesioner</span>
    <?php endif; ?>
  </div>
  <div class="card-body" style="padding:0">
    <?php if ($result && sudahIsiKuesionerKriteria($pid, $r['id'])): ?>
    <div style="padding:16px 24px;background:var(--gray-50);border-bottom:1px solid var(--gray-100)">
      <div class="flex gap-4 flex-wrap">
        <div><span class="text-xs text-muted">λ maks</span><div class="mono font-bold"><?= number_format($result['lambda'],4) ?></div></div>
        <div><span class="text-xs text-muted">n</span><div class="mono font-bold"><?= $result['n'] ?></div></div>
        <div><span class="text-xs text-muted">CI</span><div class="mono font-bold"><?= number_format($result['CI'],4) ?></div></div>
        <div><span class="text-xs text-muted">RI</span><div class="mono font-bold"><?= number_format($result['RI'],4) ?></div></div>
        <div><span class="text-xs text-muted">CR</span><div class="mono font-bold <?= $result['CR'] <= 0.1 ? 'text-success' : 'text-danger' ?>"><?= number_format($result['CR'],4) ?></div></div>
      </div>
    </div>

    <!-- Matriks Perbandingan -->
    <div style="padding:16px 24px">
      <p class="text-sm font-bold mb-2">Matriks Perbandingan Berpasangan</p>
      <div class="table-wrap">
        <table class="matrix-table">
          <thead><tr>
            <th class="header-cell">Kriteria</th>
            <?php foreach ($kriteria as $k): ?><th class="header-cell"><?= $k['kode'] ?></th><?php endforeach; ?>
            <th class="header-cell">Bobot</th>
          </tr></thead>
          <tbody>
          <?php foreach ($kriteria as $i => $ki): ?>
          <tr>
            <td class="header-cell"><?= htmlspecialchars($ki['kode']) ?><br><span style="font-size:.68rem;opacity:.7"><?= htmlspecialchars($ki['nama']) ?></span></td>
            <?php foreach ($kriteria as $j => $kj): ?>
              <td class="<?= $i===$j ? 'diagonal' : '' ?> text-center mono">
                <?= number_format($matrix[$i][$j], 4) ?>
              </td>
            <?php endforeach; ?>
            <td class="text-center mono font-bold" style="background:var(--primary-pale);color:var(--primary)">
              <?= number_format($result['weights'][$i], 4) ?>
            </td>
          </tr>
          <?php endforeach; ?>
          <tr>
            <td class="header-cell">Jumlah (Σ)</td>
            <?php foreach ($result['colSum'] as $s): ?><td class="text-center mono"><?= number_format($s,4) ?></td><?php endforeach; ?>
            <td class="text-center mono"><?= number_format(array_sum($result['weights']),4) ?></td>
          </tr>
          </tbody>
        </table>
      </div>
    </div>
    <?php else: ?>
    <div style="padding:24px;text-align:center;color:var(--gray-400)"><i class="fas fa-inbox" style="font-size:2rem;display:block;margin-bottom:8px"></i>Responden belum mengisi kuesioner kriteria.</div>
    <?php endif; ?>
  </div>
</div>
<?php endforeach; ?>

<!-- Bobot Gabungan GeoMean -->
<?php $bobotGabungan = hitungBobotGabungan($pid); ?>
<?php if ($bobotGabungan): ?>
<div class="card" style="border:2px solid var(--primary)">
  <div class="card-header" style="background:var(--primary-pale)">
    <div>
      <div class="card-title" style="color:var(--primary)"><i class="fas fa-star" style="margin-right:8px"></i>Bobot Kriteria Final (Rata-rata Geometrik)</div>
      <div class="card-subtitle"><?= $bobotGabungan['jumlahValid'] ?> responden konsisten</div>
    </div>
  </div>
  <div class="card-body" style="padding:0">
    <div class="table-wrap">
      <table>
        <thead><tr><th>Kode</th><th>Nama Kriteria</th><th>Jenis</th><th>Bobot Final</th><th>Presentase</th><th>Visualisasi</th></tr></thead>
        <tbody>
        <?php
        $sorted = $bobotGabungan['weights'];
        arsort($sorted);
        foreach ($sorted as $i => $w):
        $k = $kriteria[$i];
        ?>

        <tr>
          <td><span class="badge badge-info"><?= $k['kode'] ?></span></td>
          <td><strong><?= htmlspecialchars($k['nama']) ?></strong></td>
          <td><?= $k['jenis']==='benefit' ? '<span class="badge badge-success">Benefit</span>' : '<span class="badge badge-warning">Cost</span>' ?></td>
          <td class="mono font-bold"><?= number_format($w,4) ?></td>
          <td class="mono"><?= number_format($w*100,2) ?>%</td>
          <td style="width:150px">
            <div class="progress-bar-wrap"><div class="progress-bar" style="width:<?= round($w*100) ?>%"></div></div>
          </td>
        </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
<?php else: ?>
<div class="alert alert-warning"><i class="fas fa-exclamation-triangle"></i> Belum ada data responden yang konsisten untuk dihitung bobot gabungan.</div>
<?php endif; ?>
<?php endif; ?>

<?php require_once '../includes/footer.php'; ?>