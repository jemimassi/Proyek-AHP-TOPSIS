<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';
if (!isLoggedIn() || !hasRole('admin')) redirect(APP_URL . '/login.php');

$db      = getDB();
$periode = getPeriodeAktif();
$pid     = $periode['id'] ?? 0;
$kriteria   = getKriteriaAktif();
$responden  = getAllResponden();
$alternatif = getAlternatifAktif();

$pageTitle  = 'Status Kuesioner';
$activePage = 'kuesioner_status';
require_once '../includes/header.php';
?>

<?php if (!$periode): ?>
<div class="alert alert-warning"><i class="fas fa-exclamation-triangle"></i> Belum ada periode aktif. <a href="<?= APP_URL ?>/admin/periode.php">Buat periode aktif</a>.</div>
<?php else: ?>

<div class="alert alert-info"><i class="fas fa-info-circle"></i> Periode aktif: <strong><?= htmlspecialchars($periode['nama']) ?></strong></div>

<!-- Step 1: Status Kuesioner AHP Kriteria -->
<div class="card mb-4">
  <div class="card-header">
    <div>
      <div class="card-title"><i class="fas fa-balance-scale" style="margin-right:8px;color:var(--primary)"></i>Step 1 — Kuesioner AHP Perbandingan Kriteria</div>
      <div class="card-subtitle">Responden membandingkan kepentingan antar <?= count($kriteria) ?> kriteria menggunakan skala Saaty</div>
    </div>
  </div>
  <div class="card-body" style="padding:0">
    <div class="table-wrap">
      <table>
        <thead><tr>
          <th>Responden</th><th>Status Pengisian</th><th>Pasang Terisi</th>
          <th>λ maks</th><th>CI</th><th>RI</th><th>CR</th><th>Konsistensi</th>
        </tr></thead>
        <tbody>
        <?php
        $n = count($kriteria);
        $totalPairs = $n * ($n-1) / 2;
        $totalKonsisten = 0;
        foreach ($responden as $r):
            $sudah  = sudahIsiKuesionerKriteria($pid, $r['id']);
            $matrix = $sudah ? getMatriksKriteria($pid, $r['id']) : null;
            $result = $matrix ? hitungAHP($matrix) : null;
            if ($result && $result['konsisten']) $totalKonsisten++;
        ?>
        <tr>
          <td><strong><?= htmlspecialchars($r['nama']) ?></strong><br><span class="text-xs text-muted mono"><?= $r['username'] ?></span></td>
          <td><?= $sudah ? '<span class="badge badge-success"><i class="fas fa-check"></i> Sudah</span>' : '<span class="badge badge-danger"><i class="fas fa-times"></i> Belum</span>' ?></td>
          <td class="text-center">
            <?php
            if ($sudah):
              $cnt = $db->query("SELECT COUNT(*) FROM kuesioner_kriteria WHERE periode_id=$pid AND responden_id={$r['id']}")->fetch_row()[0];
              echo "$cnt / $totalPairs";
            else:
              echo '-';
            endif;
            ?>
          </td>
          <td class="mono"><?= $result ? number_format($result['lambda'],4) : '-' ?></td>
          <td class="mono"><?= $result ? number_format($result['CI'],4) : '-' ?></td>
          <td class="mono"><?= $result ? number_format($result['RI'],4) : '-' ?></td>
          <td class="mono <?= $result ? ($result['CR']<=0.1?'text-success':'text-danger') : '' ?>">
            <?= $result ? number_format($result['CR'],4) : '-' ?>
          </td>
          <td>
            <?php
            if ($result):
              echo $result['konsisten']
                ? '<span class="badge badge-success">✓ CR ≤ 0.1</span>'
                : '<span class="badge badge-danger">✗ CR &gt; 0.1</span>';
            else:
              echo '<span class="badge badge-gray">-</span>';
            endif;
            ?>
          </td>
        </tr>
        <?php endforeach; ?>
        </tbody>
        <tfoot>
          <tr style="background:var(--primary-pale)">
            <td colspan="7" style="padding:10px 16px;font-weight:700;color:var(--primary)">Jumlah Responden Konsisten</td>
            <td><span class="badge badge-<?= $totalKonsisten>=3?'success':'warning' ?>" style="font-size:.82rem"><?= $totalKonsisten ?>/<?= count($responden) ?> Konsisten</span></td>
          </tr>
        </tfoot>
      </table>
    </div>
  </div>
</div>

<!-- Step 2: Status Penilaian Alternatif -->
<div class="card">
  <div class="card-header">
    <div>
      <div class="card-title"><i class="fas fa-star" style="margin-right:8px;color:var(--accent)"></i>Step 2 — Penilaian Langsung Calon Karyawan (Skala 1–5)</div>
      <div class="card-subtitle">Setiap responden memberi nilai 1–5 untuk setiap alternatif pada setiap kriteria. Total: <?= count($alternatif) * count($kriteria) ?> penilaian per responden</div>
    </div>
  </div>
  <div class="card-body" style="padding:0">
    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th>Responden</th>
            <th class="text-center">Progress</th>
            <?php foreach ($alternatif as $a): ?>
            <th class="text-center" style="font-size:.72rem"><?= htmlspecialchars($a['kode']) ?></th>
            <?php endforeach; ?>
            <th class="text-center">Status</th>
          </tr>
        </thead>
        <tbody>
        <?php
        $nA = count($alternatif);
        $nK = count($kriteria);
        $totalLengkap = 0;
        foreach ($responden as $r):
            $prog = getProgressPenilaian($pid, $r['id']);
            $lengkap = $prog['isi'] >= $prog['total'] && $prog['total'] > 0;
            if ($lengkap) $totalLengkap++;
        ?>
        <tr>
          <td><strong><?= htmlspecialchars($r['nama']) ?></strong><br><span class="text-xs text-muted mono"><?= $r['username'] ?></span></td>
          <td class="text-center" style="width:150px">
            <div class="progress-bar-wrap" style="width:120px;margin:0 auto">
              <div class="progress-bar success" style="width:<?= $prog['total']>0?round($prog['isi']/$prog['total']*100):0 ?>%"></div>
            </div>
            <div class="text-xs text-muted mt-1"><?= $prog['isi'] ?>/<?= $prog['total'] ?></div>
          </td>
          <?php foreach ($alternatif as $a):
              // Cek berapa kriteria yang sudah diisi untuk alternatif ini
              $stmt = $db->prepare("SELECT COUNT(*) FROM penilaian_alternatif WHERE periode_id=? AND responden_id=? AND alternatif_id=?");
              $stmt->bind_param('iii', $pid, $r['id'], $a['id']); $stmt->execute();
              $cAlt = $stmt->get_result()->fetch_row()[0]; $stmt->close();
          ?>
          <td class="text-center">
            <?php if ($cAlt >= $nK): ?>
              <span style="color:var(--success);font-size:1.1rem" title="Lengkap (<?=$cAlt?>/<?=$nK?>)">✓</span>
            <?php elseif ($cAlt > 0): ?>
              <span style="color:var(--warning);font-size:.78rem" title="Sebagian (<?=$cAlt?>/<?=$nK?>)"><?=$cAlt?>/<?=$nK?></span>
            <?php else: ?>
              <span style="color:var(--gray-300);font-size:1rem">○</span>
            <?php endif; ?>
          </td>
          <?php endforeach; ?>
          <td class="text-center">
            <?= $lengkap ? '<span class="badge badge-success">✓ Lengkap</span>' : '<span class="badge badge-warning">Belum Lengkap</span>' ?>
          </td>
        </tr>
        <?php endforeach; ?>
        </tbody>
        <tfoot>
          <tr style="background:var(--primary-pale)">
            <td colspan="2" style="padding:10px 16px;font-weight:700;color:var(--primary)">Total Responden Lengkap</td>
            <td colspan="<?= $nA+1 ?>"><span class="badge badge-<?= $totalLengkap>=3?'success':'warning' ?>" style="font-size:.82rem"><?= $totalLengkap ?>/<?= count($responden) ?> Responden</span></td>
          </tr>
        </tfoot>
      </table>
    </div>
  </div>
</div>

<!-- Pratinjau Rata-rata Penilaian -->
<?php
$adaData = (int)$db->query("SELECT COUNT(*) FROM penilaian_alternatif WHERE periode_id=$pid")->fetch_row()[0];
if ($adaData > 0):
    $stmt = $db->prepare("
    SELECT
        a.nama,
        AVG(pa.nilai) AS rata_nilai
    FROM penilaian_alternatif pa
    JOIN alternatif a
        ON a.id = pa.alternatif_id
    WHERE pa.periode_id = ?
    GROUP BY pa.alternatif_id
    ORDER BY rata_nilai DESC
");

$stmt->bind_param("i", $pid);
$stmt->execute();
$res = $stmt->get_result();
?>
<div class="card mt-4">
  <div class="card-header">
    <div>
      <div class="card-title">
        <i class="fas fa-table" style="margin-right:8px;color:var(--primary)"></i>
        Rata-rata Penilaian Seluruh Responden
      </div>
      <div class="card-subtitle">
        Rata-rata seluruh kriteria untuk masing-masing alternatif
      </div>
    </div>
  </div>

  <div class="card-body" style="padding:0">

    <div class="table-wrap">
      <table>

        <thead>
          <tr>
            <th>Peringkat</th>
            <th>Nama Alternatif</th>
            <th>Rata-rata Nilai</th>
          </tr>
        </thead>

        <tbody>

        <?php
        $rank = 1;
        while($row = $res->fetch_assoc()):
        ?>

        <tr>

          <td><?= $rank++ ?></td>

          <td>
            <?= htmlspecialchars($row['nama']) ?>
          </td>

          <td class="mono font-bold">
            <?= number_format($row['rata_nilai'], 2) ?>
          </td>

        </tr>

        <?php endwhile; ?>

        </tbody>

      </table>
    </div>

  </div>
</div>
<?php endif; ?>

<?php endif; ?>
<?php require_once '../includes/footer.php'; ?>