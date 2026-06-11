<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';
if (!isLoggedIn() || !hasRole('responden')) redirect(APP_URL . '/login.php');

$db      = getDB();
$uid     = $_SESSION['user_id'];
$periode = getPeriodeAktif();
$pid     = $periode['id'] ?? 0;
$kriteria= getKriteriaAktif();

$pageTitle  = 'Hasil Kuesioner Saya';
$activePage = 'hasil_saya';
require_once '../includes/header.php';
?>

<?php if (!$periode): ?>
<div class="alert alert-warning"><i class="fas fa-exclamation-triangle"></i> Belum ada periode aktif.</div>
<?php else: ?>

<!-- Hasil Kuesioner Kriteria -->
<div class="card mb-4">
  <div class="card-header">
    <div class="card-title"><i class="fas fa-balance-scale" style="margin-right:8px;color:var(--primary)"></i>Hasil Kuesioner Kriteria Saya</div>
  </div>
  <div class="card-body">
    <?php
    $sudah  = sudahIsiKuesionerKriteria($pid, $uid);
    $matrix = $sudah ? getMatriksKriteria($pid, $uid) : null;
    $result = $matrix ? hitungAHP($matrix) : null;
    ?>
    <?php if ($result): ?>
    <div class="flex gap-4 flex-wrap mb-4 p-3 rounded" style="background:var(--gray-50);border:1px solid var(--gray-200)">
      <div><span class="text-xs text-muted">λ maks</span><div class="mono font-bold"><?= number_format($result['lambda'],4) ?></div></div>
      <div><span class="text-xs text-muted">CI</span><div class="mono font-bold"><?= number_format($result['CI'],4) ?></div></div>
      <div><span class="text-xs text-muted">RI (n=<?= $result['n'] ?>)</span><div class="mono font-bold"><?= number_format($result['RI'],4) ?></div></div>
      <div><span class="text-xs text-muted">CR</span><div class="mono font-bold <?= $result['CR']<=0.1?'text-success':'text-danger' ?>"><?= number_format($result['CR'],4) ?></div></div>
      <div><span class="text-xs text-muted">Status</span><div><?= $result['konsisten'] ? '<span class="badge badge-success">✓ Konsisten</span>' : '<span class="badge badge-danger">✗ Tidak Konsisten</span>' ?></div></div>
    </div>
    <div class="table-wrap">
      <table>
        <thead><tr><th>Kriteria</th><th>Bobot Anda</th><th>Persentase</th><th>Visualisasi</th></tr></thead>
        <tbody>
        <?php foreach ($kriteria as $i => $k): ?>
        <tr>
          <td><span class="badge badge-info"><?= $k['kode'] ?></span> <?= htmlspecialchars($k['nama']) ?></td>
          <td class="mono font-bold"><?= number_format($result['weights'][$i],4) ?></td>
          <td class="mono"><?= number_format($result['weights'][$i]*100,2) ?>%</td>
          <td style="width:160px"><div class="progress-bar-wrap"><div class="progress-bar" style="width:<?= round($result['weights'][$i]*100) ?>%"></div></div></td>
        </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php else: ?>
    <div class="alert alert-warning"><i class="fas fa-exclamation-triangle"></i> Anda belum mengisi kuesioner kriteria. <a href="<?= APP_URL ?>/responden/kuesioner_kriteria.php">Isi sekarang</a></div>
    <?php endif; ?>
  </div>
</div>

<!-- Status Kelengkapan Penilaian -->
<div class="card mb-4">
  <div class="card-header">
    <div class="card-title">
      <i class="fas fa-check-circle" style="margin-right:8px;color:var(--success)"></i>
      Status Penilaian Alternatif
    </div>
  </div>

  <div class="card-body">

    <div style="display:flex;flex-direction:column;gap:10px">

      <?php foreach($kriteria as $k): ?>

      <?php
      $stmt = $db->prepare("
          SELECT COUNT(*)
          FROM penilaian_alternatif
          WHERE periode_id = ?
          AND responden_id = ?
          AND kriteria_id = ?
      ");

      $stmt->bind_param("iii", $pid, $uid, $k['id']);
      $stmt->execute();

      $jumlah = $stmt->get_result()->fetch_row()[0];

      $stmt->close();

      $sudah = $jumlah > 0;
      ?>

      <div>
        <?= $sudah
            ? '<span style="color:green;font-weight:600">✓</span>'
            : '<span style="color:red;font-weight:600">✗</span>'
        ?>

        <?= htmlspecialchars($k['nama']) ?>
      </div>

      <?php endforeach; ?>

    </div>

  </div>
</div>

<!-- Ringkasan Nilai Alternatif -->
<div class="card">
  <div class="card-header">
    <div class="card-title">
      <i class="fas fa-table" style="margin-right:8px;color:var(--primary)"></i>
      Rata-rata Nilai Alternatif
    </div>
  </div>

  <div class="card-body" style="padding:0">

    <?php

    $stmt = $db->prepare("
      SELECT
          a.nama,
          AVG(pa.nilai) AS rata_nilai
      FROM penilaian_alternatif pa
      JOIN alternatif a
          ON a.id = pa.alternatif_id
      WHERE pa.periode_id = ?
      AND pa.responden_id = ?
      GROUP BY pa.alternatif_id
      ORDER BY rata_nilai DESC
    ");

    $stmt->bind_param("ii", $pid, $uid);
    $stmt->execute();

    $res = $stmt->get_result();
    ?>

    <div class="table-wrap">
      <table>

        <thead>
          <tr>
            <th>Nama Alternatif</th>
            <th>Rata-rata Nilai</th>
          </tr>
        </thead>

        <tbody>

          <?php while($row = $res->fetch_assoc()): ?>

          <tr>
            <td><?= htmlspecialchars($row['nama']) ?></td>

            <td class="mono font-bold">
              <?= number_format($row['rata_nilai'], 2) ?>
            </td>
          </tr>

          <?php endwhile; ?>

        </tbody>

      </table>
    </div>

    <?php $stmt->close(); ?>

  </div>
</div>
<?php endif; ?>

<script>
function toggle(id) {
    const el = document.getElementById(id);
    el.style.display = el.style.display === 'none' ? 'block' : 'none';
}
</script>
<?php require_once '../includes/footer.php'; ?>