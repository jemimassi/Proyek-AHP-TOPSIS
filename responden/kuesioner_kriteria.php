<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';
if (!isLoggedIn() || !hasRole('responden')) redirect(APP_URL . '/login.php');

$db      = getDB();
$uid     = $_SESSION['user_id'];
$periode = getPeriodeAktif();
$pid     = $periode['id'] ?? 0;
$kriteria= getKriteriaAktif();
$n       = count($kriteria);

if (!$periode) {
    setAlert('warning', 'Belum ada periode aktif.');
    redirect(APP_URL . '/responden/dashboard.php');
}

// Skala Saaty yang tersedia
$saaty = [
    '1/9'=>round(1/9,6),'1/8'=>round(1/8,6),'1/7'=>round(1/7,6),'1/6'=>round(1/6,6),
    '1/5'=>0.2,'1/4'=>0.25,'1/3'=>round(1/3,6),'1/2'=>0.5,
    '1'=>1,'2'=>2,'3'=>3,'4'=>4,'5'=>5,'6'=>6,'7'=>7,'8'=>8,'9'=>9
];

// Simpan kuesioner
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $db->begin_transaction();
    try {
        // Hapus isian lama
        $stmt = $db->prepare("DELETE FROM kuesioner_kriteria WHERE periode_id=? AND responden_id=?");
        $stmt->bind_param('ii', $pid, $uid); $stmt->execute(); $stmt->close();

        // Simpan baru
        $stmt = $db->prepare("INSERT INTO kuesioner_kriteria (periode_id,responden_id,kriteria_i,kriteria_j,nilai) VALUES (?,?,?,?,?)");
        for ($i = 0; $i < $n; $i++) {
            for ($j = $i+1; $j < $n; $j++) {
                $key = "pair_{$kriteria[$i]['id']}_{$kriteria[$j]['id']}";
                $val = (float)($_POST[$key] ?? 1);
                $stmt->bind_param('iiiid', $pid,$uid,$kriteria[$i]['id'],$kriteria[$j]['id'],$val);
                $stmt->execute();
            }
        }
        $stmt->close();
        $db->commit();
        setAlert('success', 'Kuesioner kriteria berhasil disimpan!');
        redirect(APP_URL . '/responden/kuesioner_kriteria.php');
    } catch (Exception $e) {
        $db->rollback();
        setAlert('danger', 'Gagal menyimpan: ' . $e->getMessage());
    }
}

// Ambil nilai existing
$existing = [];
$res = $db->query("SELECT kriteria_i, kriteria_j, nilai FROM kuesioner_kriteria WHERE periode_id=$pid AND responden_id=$uid");
while ($row = $res->fetch_assoc())
    $existing[$row['kriteria_i']][$row['kriteria_j']] = $row['nilai'];

// Hitung CR jika sudah ada isian
$crResult = null;
if (!empty($existing)) {
    $matrix = getMatriksKriteria($pid, $uid);
    $crResult = hitungAHP($matrix);
}

$pageTitle  = 'Kuesioner Perbandingan Kriteria';
$activePage = 'kuesioner_kriteria';
require_once '../includes/header.php';
?>

<div class="alert alert-info"><i class="fas fa-info-circle"></i> Periode: <strong><?= htmlspecialchars($periode['nama']) ?></strong> | Bandingkan setiap pasang kriteria menggunakan skala Saaty 1/9 hingga 9.</div>

<?php if ($crResult): ?>
<div class="alert alert-<?= $crResult['konsisten'] ? 'success' : 'danger' ?>">
  <i class="fas fa-<?= $crResult['konsisten'] ? 'check-circle' : 'exclamation-triangle' ?>"></i>
  <div>
    <strong><?= $crResult['konsisten'] ? 'Data Konsisten' : 'Data Tidak Konsisten' ?></strong> —
    CR = <span class="mono"><?= number_format($crResult['CR'],4) ?></span>
    (<?= $crResult['konsisten'] ? 'CR ≤ 0.1, data valid' : 'CR > 0.1, harap periksa kembali penilaian Anda' ?>)
  </div>
</div>
<?php endif; ?>

<!-- Legenda Skala -->
<div class="card mb-4">
  <div class="card-header"><div class="card-title">Panduan Skala Perbandingan Saaty</div></div>
  <div class="card-body">
    <div class="saaty-legend">
      <div class="saaty-item"><span class="saaty-val">1/9</span> Mutlak kurang penting</div>
      <div class="saaty-item"><span class="saaty-val">1/7</span> Sangat kurang penting</div>
      <div class="saaty-item"><span class="saaty-val">1/5</span> Kurang penting</div>
      <div class="saaty-item"><span class="saaty-val">1/3</span> Sedikit kurang penting</div>
      <div class="saaty-item"><span class="saaty-val">1</span> Sama penting</div>
      <div class="saaty-item"><span class="saaty-val">3</span> Sedikit lebih penting</div>
      <div class="saaty-item"><span class="saaty-val">5</span> Lebih penting</div>
      <div class="saaty-item"><span class="saaty-val">7</span> Sangat lebih penting</div>
      <div class="saaty-item"><span class="saaty-val">9</span> Mutlak lebih penting</div>
    </div>
    <p class="text-xs text-muted">* Nilai di kiri (baris) dibandingkan dengan nilai di atas (kolom). Misalnya nilai <strong>3</strong> berarti baris sedikit lebih penting dari kolom.</p>
  </div>
</div>

<!-- Form Kuesioner -->
<div class="card">
  <div class="card-header">
    <div class="card-title"><i class="fas fa-table" style="margin-right:8px"></i>Matriks Perbandingan Berpasangan Kriteria</div>
  </div>
  <div class="card-body">
    <form method="POST" id="formKriteria">
      <div class="table-wrap">
        <table class="matrix-table" id="matriksTable">
          <thead>
            <tr>
              <th class="header-cell" style="min-width:140px">Kriteria \ Kriteria</th>
              <?php foreach ($kriteria as $k): ?>
              <th class="header-cell" style="min-width:110px"><?= htmlspecialchars($k['kode']) ?><br><span style="font-weight:400;font-size:.68rem"><?= htmlspecialchars($k['nama']) ?></span></th>
              <?php endforeach; ?>
            </tr>
          </thead>
          <tbody>
          <?php foreach ($kriteria as $i => $ki): ?>
          <tr>
            <td class="header-cell"><strong><?= htmlspecialchars($ki['kode']) ?></strong><br><span style="font-size:.7rem;opacity:.7"><?= htmlspecialchars($ki['nama']) ?></span></td>
            <?php foreach ($kriteria as $j => $kj):
              if ($i === $j): ?>
                <td class="diagonal text-center">1</td>
              <?php elseif ($i < $j):
                $key = "pair_{$ki['id']}_{$kj['id']}";
                $existVal = $existing[$ki['id']][$kj['id']] ?? 1;
                // Cari label terdekat
                $selLabel = '1';
                foreach ($saaty as $lbl => $sval) {
                    if (abs($sval - $existVal) < 0.001) { $selLabel = $lbl; break; }
                }
              ?>
                <td class="text-center">
                  <select name="<?= $key ?>" class="saaty-select" onchange="updateMirror(this, '<?= $ki['id'] ?>','<?= $kj['id'] ?>')">
                    <?php foreach ($saaty as $lbl => $sval): ?>
                    <option value="<?= $sval ?>" <?= $selLabel===$lbl ? 'selected':'' ?>><?= $lbl ?></option>
                    <?php endforeach; ?>
                  </select>
                </td>
              <?php else:
                // Mirror
                $mirrorVal = $existing[$kj['id']][$ki['id']] ?? 1;
                $displayMirror = $mirrorVal != 0 ? '1/' . (int)round(1/$mirrorVal) : '-';
                if ($mirrorVal == 1) $displayMirror = '1';
                if ($mirrorVal == 0.5) $displayMirror = '1/2';
              ?>
                <td class="text-center text-muted diagonal" id="mirror_<?= $kj['id'] ?>_<?= $ki['id'] ?>">
                  <small class="mono" id="mirrorVal_<?= $kj['id'] ?>_<?= $ki['id'] ?>"><?= number_format(1/($mirrorVal ?: 1),4) ?></small>
                </td>
              <?php endif; ?>
            <?php endforeach; ?>
          </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>

      <div class="flex gap-3 mt-4" style="justify-content:flex-end">
        <a href="<?= APP_URL ?>/responden/dashboard.php" class="btn btn-ghost">Batal</a>
        <button type="submit" class="btn btn-primary btn-lg">
          <i class="fas fa-save"></i> Simpan Kuesioner
        </button>
      </div>
    </form>
  </div>
</div>

<!-- Tampilkan bobot sementara jika sudah ada -->
<?php if ($crResult): ?>
<div class="card mt-4">
  <div class="card-header"><div class="card-title">Bobot Kriteria Anda (Sementara)</div></div>
  <div class="card-body" style="padding:0">
    <div class="table-wrap">
      <table>
        <thead><tr><th>Kriteria</th><th>Bobot</th><th>Visualisasi</th></tr></thead>
        <tbody>
        <?php foreach ($kriteria as $i => $k): ?>
        <tr>
          <td><?= htmlspecialchars($k['kode']) ?> — <?= htmlspecialchars($k['nama']) ?></td>
          <td class="mono font-bold"><?= number_format($crResult['weights'][$i],4) ?></td>
          <td style="width:150px"><div class="progress-bar-wrap"><div class="progress-bar" style="width:<?= round($crResult['weights'][$i]*100) ?>%"></div></div></td>
        </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
<?php endif; ?>

<script>
const saaty = <?= json_encode($saaty) ?>;

function updateMirror(sel, kiId, kjId) {
    const val = parseFloat(sel.value);
    const mirrorCell = document.getElementById('mirrorVal_' + kjId + '_' + kiId);
    if (mirrorCell) {
        mirrorCell.textContent = (1/val).toFixed(4);
    }
}
</script>
<?php require_once '../includes/footer.php'; ?>