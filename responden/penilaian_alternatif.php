<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';
if (!isLoggedIn() || !hasRole('responden')) redirect(APP_URL . '/login.php');

$db         = getDB();
$uid        = $_SESSION['user_id'];
$periode    = getPeriodeAktif();
$pid        = $periode['id'] ?? 0;
$kriteria   = getKriteriaAktif();
$alternatif = getAlternatifAktif();
$nK         = count($kriteria);
$nA         = count($alternatif);

if (!$periode) {
    setAlert('warning', 'Belum ada periode aktif.');
    redirect(APP_URL . '/responden/dashboard.php');
}

// Simpan penilaian
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $db->begin_transaction();
    try {
        // Hapus penilaian lama
        $stmt = $db->prepare("DELETE FROM penilaian_alternatif WHERE periode_id=? AND responden_id=?");
        $stmt->bind_param('ii', $pid, $uid); $stmt->execute(); $stmt->close();

        $stmt = $db->prepare("INSERT INTO penilaian_alternatif (periode_id,responden_id,alternatif_id,kriteria_id,nilai) VALUES (?,?,?,?,?)");
        $valid = true;
        foreach ($alternatif as $a) {
            foreach ($kriteria as $k) {
                $key = "nilai_{$a['id']}_{$k['id']}";
                $val = (int)($_POST[$key] ?? 0);
                if ($val < 1 || $val > 5) { $valid = false; break 2; }
                $stmt->bind_param('iiiii', $pid, $uid, $a['id'], $k['id'], $val);
                $stmt->execute();
            }
        }
        $stmt->close();
        if (!$valid) throw new Exception("Semua nilai harus diisi dengan skala 1-5.");
        $db->commit();
        setAlert('success', 'Penilaian alternatif berhasil disimpan!');
        redirect(APP_URL . '/responden/penilaian_alternatif.php');
    } catch (Exception $e) {
        $db->rollback();
        setAlert('danger', 'Gagal: ' . $e->getMessage());
    }
}

// Ambil nilai yang sudah ada
$existing = [];
$res = $db->query("SELECT alternatif_id, kriteria_id, nilai FROM penilaian_alternatif WHERE periode_id=$pid AND responden_id=$uid");
while ($row = $res->fetch_assoc())
    $existing[$row['alternatif_id']][$row['kriteria_id']] = $row['nilai'];

$progress = getProgressPenilaian($pid, $uid);

$pageTitle  = 'Penilaian Calon Karyawan';
$activePage = 'penilaian_alternatif';
require_once '../includes/header.php';
?>

<div class="alert alert-info">
  <i class="fas fa-info-circle"></i>
  <div>Berikan nilai <strong>1 sampai 5</strong> untuk setiap calon karyawan pada setiap kriteria.
  <br><span class="text-xs">1 = Sangat Kurang &nbsp;|&nbsp; 2 = Kurang &nbsp;|&nbsp; 3 = Cukup &nbsp;|&nbsp; 4 = Baik &nbsp;|&nbsp; 5 = Sangat Baik</span></div>
</div>

<!-- Progress -->
<?php if ($progress['isi'] > 0): ?>
<div class="card mb-4">
  <div class="card-body" style="padding:14px 20px">
    <div class="flex items-center justify-between mb-2">
      <span class="text-sm font-bold">Progress Pengisian: <?= $progress['isi'] ?>/<?= $progress['total'] ?> sel</span>
      <?php if ($progress['isi'] >= $progress['total']): ?>
        <span class="badge badge-success">✓ Lengkap</span>
      <?php else: ?>
        <span class="badge badge-warning">Belum Lengkap</span>
      <?php endif; ?>
    </div>
    <div class="progress-bar-wrap">
      <div class="progress-bar success" style="width:<?= $progress['total']>0 ? round($progress['isi']/$progress['total']*100) : 0 ?>%"></div>
    </div>
  </div>
</div>
<?php endif; ?>

<!-- Keterangan Skala -->
<div class="card mb-4">
  <div class="card-header"><div class="card-title">Keterangan Skala Penilaian (1–5)</div></div>
  <div class="card-body" style="padding:0">
    <div class="table-wrap">
      <table>
        <thead><tr><th>Nilai</th><th>Keterangan</th><th>Deskripsi</th></tr></thead>
        <tbody>
          <tr><td class="text-center"><span style="background:#fee2e2;color:#b91c1c;padding:3px 10px;border-radius:20px;font-weight:700">1</span></td><td>Sangat Kurang</td><td>Tidak memenuhi persyaratan sama sekali</td></tr>
          <tr><td class="text-center"><span style="background:#fef3c7;color:#b45309;padding:3px 10px;border-radius:20px;font-weight:700">2</span></td><td>Kurang</td><td>Memenuhi sebagian kecil persyaratan</td></tr>
          <tr><td class="text-center"><span style="background:#e0f2fe;color:#0369a1;padding:3px 10px;border-radius:20px;font-weight:700">3</span></td><td>Cukup</td><td>Memenuhi persyaratan dasar</td></tr>
          <tr><td class="text-center"><span style="background:#e6f5ee;color:#1a7a4a;padding:3px 10px;border-radius:20px;font-weight:700">4</span></td><td>Baik</td><td>Memenuhi persyaratan dengan baik</td></tr>
          <tr><td class="text-center"><span style="background:#1a3c5e;color:#fff;padding:3px 10px;border-radius:20px;font-weight:700">5</span></td><td>Sangat Baik</td><td>Melampaui persyaratan yang ditetapkan</td></tr>
        </tbody>
      </table>
    </div>
  </div>
</div>

<!-- Form Penilaian -->
<div class="card">
  <div class="card-header">
    <div>
      <div class="card-title"><i class="fas fa-star" style="margin-right:8px;color:var(--accent)"></i>Form Penilaian Calon Karyawan</div>
      <div class="card-subtitle"><?= $nA ?> alternatif × <?= $nK ?> kriteria = <?= $nA*$nK ?> penilaian</div>
    </div>
  </div>
  <div class="card-body">
    <form method="POST" id="formPenilaian">
      <div class="table-wrap">
        <table id="tblPenilaian">
          <thead>
            <tr>
              <th style="min-width:160px">Calon Karyawan</th>
              <?php foreach ($kriteria as $k): ?>
              <th class="text-center" style="min-width:110px">
                <span style="color:var(--primary);font-weight:700"><?= htmlspecialchars($k['kode']) ?></span><br>
                <span style="font-size:.68rem;font-weight:400;color:var(--gray-500)"><?= htmlspecialchars($k['nama']) ?></span>
              </th>
              <?php endforeach; ?>
              <th class="text-center">Rata-rata</th>
            </tr>
          </thead>
          <tbody>
          <?php foreach ($alternatif as $a): ?>
          <tr>
            <td>
              <strong><?= htmlspecialchars($a['nama']) ?></strong><br>
              <span class="text-xs text-muted"><?= htmlspecialchars($a['kode']) ?> | <?= htmlspecialchars($a['pendidikan']??'') ?> | IPK <?= $a['ipk']?number_format($a['ipk'],2):'-' ?></span>
            </td>
            <?php foreach ($kriteria as $k):
              $val = $existing[$a['id']][$k['id']] ?? 3;
            ?>
            <td class="text-center" style="padding:8px">
              <div class="score-btns" style="display:flex;justify-content:center;gap:3px">
                <?php for ($s = 1; $s <= 5; $s++): ?>
                <label style="cursor:pointer">
                  <input type="radio" name="nilai_<?= $a['id'] ?>_<?= $k['id'] ?>"
                         value="<?= $s ?>"
                         <?= $val == $s ? 'checked' : '' ?>
                         class="score-radio"
                         onchange="updateAvg(<?= $a['id'] ?>)"
                         style="display:none">
                  <span class="score-btn score-<?= $s ?>" data-alt="<?= $a['id'] ?>" data-val="<?= $s ?>"
                        style="display:inline-flex;width:28px;height:28px;border-radius:50%;align-items:center;justify-content:center;font-size:.78rem;font-weight:700;border:2px solid transparent;transition:all .15s;cursor:pointer;
                               <?= $val == $s ? 'background:'.getScoreColor($s).';color:#fff;border-color:'.getScoreColor($s) : 'background:var(--gray-100);color:var(--gray-500)' ?>">
                    <?= $s ?>
                  </span>
                </label>
                <?php endfor; ?>
              </div>
            </td>
            <?php endforeach; ?>
            <td class="text-center">
              <span id="avg_<?= $a['id'] ?>" class="mono font-bold" style="font-size:.9rem">
                <?php
                if (!empty($existing[$a['id']])) {
                    $total = array_sum($existing[$a['id']]);
                    echo number_format($total / count($existing[$a['id']]), 2);
                } else {
                    echo '—';
                }
                ?>
              </span>
            </td>
          </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>

      <div class="flex gap-3 mt-4" style="justify-content:flex-end">
        <a href="<?= APP_URL ?>/responden/dashboard.php" class="btn btn-ghost">Batal</a>
        <button type="submit" class="btn btn-primary btn-lg" id="btnSubmit">
          <i class="fas fa-save"></i> Simpan Penilaian
        </button>
      </div>
    </form>
  </div>
</div>

<?php
function getScoreColor($s) {
    return ['','#b91c1c','#b45309','#0369a1','#1a7a4a','#1a3c5e'][$s];
}
?>

<style>
.score-radio:checked + .score-btn { transform: scale(1.15); box-shadow: 0 2px 8px rgba(0,0,0,.2); }
</style>

<script>
const nK = <?= $nK ?>;
const kriteriaIds = <?= json_encode(array_column($kriteria,'id')) ?>;
const altIds = <?= json_encode(array_column($alternatif,'id')) ?>;
const scoreColors = {'1':'#b91c1c','2':'#b45309','3':'#0369a1','4':'#1a7a4a','5':'#1a3c5e'};

// Styling pada klik
document.querySelectorAll('.score-btn').forEach(btn => {
    btn.addEventListener('click', function() {
        const altId = this.dataset.alt;
        const val   = this.dataset.val;
        // Reset semua tombol alternatif ini pada kriteria yang sama
        const row   = this.closest('tr');
        const cell  = this.closest('td');
        cell.querySelectorAll('.score-btn').forEach(b => {
            b.style.background = 'var(--gray-100)';
            b.style.color = 'var(--gray-500)';
            b.style.borderColor = 'transparent';
        });
        this.style.background   = scoreColors[val];
        this.style.color        = '#fff';
        this.style.borderColor  = scoreColors[val];
        updateAvg(parseInt(altId));
    });
});

function updateAvg(altId) {
    let sum = 0, count = 0;
    kriteriaIds.forEach(kId => {
        const radio = document.querySelector(`input[name="nilai_${altId}_${kId}"]:checked`);
        if (radio) { sum += parseInt(radio.value); count++; }
    });
    const avgEl = document.getElementById('avg_' + altId);
    if (avgEl) avgEl.textContent = count > 0 ? (sum/count).toFixed(2) : '—';
}

// Validasi sebelum submit
document.getElementById('formPenilaian').addEventListener('submit', function(e) {
    let missing = [];
    altIds.forEach(aId => {
        kriteriaIds.forEach(kId => {
            const radio = document.querySelector(`input[name="nilai_${aId}_${kId}"]:checked`);
            if (!radio) missing.push(`nilai_${aId}_${kId}`);
        });
    });
    if (missing.length > 0) {
        e.preventDefault();
        alert(`Masih ada ${missing.length} sel yang belum diisi. Pastikan semua nilai sudah dipilih.`);
        // Highlight sel kosong
        missing.forEach(name => {
            const cell = document.querySelector(`input[name="${name}"]`)?.closest('td');
            if (cell) cell.style.background = 'var(--danger-bg)';
        });
    }
});
</script>

<?php require_once '../includes/footer.php'; ?>