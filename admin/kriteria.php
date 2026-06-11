<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';
if (!isLoggedIn() || !hasRole('admin')) redirect(APP_URL . '/login.php');

$db = getDB();

// Handle actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'tambah') {
        $kode  = clean($_POST['kode']);
        $nama  = clean($_POST['nama']);
        $jenis = clean($_POST['jenis']);
        $desk  = clean($_POST['deskripsi']);
        $urutan= (int)$_POST['urutan'];
        $stmt  = $db->prepare("INSERT INTO kriteria (kode,nama,jenis,deskripsi,urutan) VALUES (?,?,?,?,?)");
        $stmt->bind_param('ssssi', $kode, $nama, $jenis, $desk, $urutan);
        if ($stmt->execute()) setAlert('success', 'Kriteria berhasil ditambahkan.');
        else setAlert('danger', 'Gagal menambahkan kriteria: ' . $db->error);
        $stmt->close();

    } elseif ($action === 'edit') {
        $id    = (int)$_POST['id'];
        $nama  = clean($_POST['nama']);
        $jenis = clean($_POST['jenis']);
        $desk  = clean($_POST['deskripsi']);
        $urutan= (int)$_POST['urutan'];
        $stmt  = $db->prepare("UPDATE kriteria SET nama=?,jenis=?,deskripsi=?,urutan=? WHERE id=?");
        $stmt->bind_param('sssii', $nama, $jenis, $desk, $urutan, $id);
        if ($stmt->execute()) setAlert('success', 'Kriteria berhasil diperbarui.');
        else setAlert('danger', 'Gagal memperbarui.');
        $stmt->close();

    } elseif ($action === 'hapus') {
        $id   = (int)$_POST['id'];
        $stmt = $db->prepare("UPDATE kriteria SET aktif=0 WHERE id=?");
        $stmt->bind_param('i', $id);
        if ($stmt->execute()) setAlert('success', 'Kriteria dihapus.');
        $stmt->close();
    }
    redirect(APP_URL . '/admin/kriteria.php');
}

$kriteria   = $db->query("SELECT * FROM kriteria WHERE aktif=1 ORDER BY urutan ASC")->fetch_all(MYSQLI_ASSOC);
$pageTitle  = 'Manajemen Kriteria';
$activePage = 'kriteria';
require_once '../includes/header.php';
?>

<div class="card">
  <div class="card-header">
    <div><div class="card-title">Daftar Kriteria Penilaian</div>
    <div class="card-subtitle">Kelola kriteria yang digunakan dalam AHP-TOPSIS</div></div>
    <button class="btn btn-primary btn-sm" onclick="showModal('modalTambah')">
      <i class="fas fa-plus"></i> Tambah Kriteria
    </button>
  </div>
  <div class="card-body" style="padding:0">
    <div class="table-wrap">
      <table>
        <thead><tr>
          <th>#</th><th>Kode</th><th>Nama Kriteria</th><th>Jenis</th><th>Urutan</th><th>Keterangan</th><th>Aksi</th>
        </tr></thead>
        <tbody>
        <?php foreach ($kriteria as $i => $k): ?>
        <tr>
          <td><?= $i+1 ?></td>
          <td><span class="badge badge-info"><?= htmlspecialchars($k['kode']) ?></span></td>
          <td><strong><?= htmlspecialchars($k['nama']) ?></strong></td>
          <td><?= $k['jenis']==='benefit' ? '<span class="badge badge-success">Benefit ↑</span>' : '<span class="badge badge-warning">Cost ↓</span>' ?></td>
          <td class="text-center"><?= $k['urutan'] ?></td>
          <td class="text-sm text-muted"><?= htmlspecialchars($k['deskripsi'] ?: '-') ?></td>
          <td>
            <div class="flex gap-2">
              <button class="btn btn-ghost btn-sm" onclick='editKriteria(<?= json_encode($k) ?>)'>
                <i class="fas fa-pencil"></i>
              </button>
              <form method="POST" style="display:inline" onsubmit="return confirm('Hapus kriteria ini?')">
                <input type="hidden" name="action" value="hapus">
                <input type="hidden" name="id" value="<?= $k['id'] ?>">
                <button type="submit" class="btn btn-danger btn-sm"><i class="fas fa-trash"></i></button>
              </form>
            </div>
          </td>
        </tr>
        <?php endforeach; ?>
        <?php if (empty($kriteria)): ?>
        <tr><td colspan="7" class="text-center text-muted" style="padding:32px">Belum ada kriteria. Tambahkan kriteria terlebih dahulu.</td></tr>
        <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<!-- Info Skala Saaty -->
<div class="card mt-4">
  <div class="card-header"><div class="card-title">Skala Perbandingan Saaty</div></div>
  <div class="card-body" style="padding:0">
    <div class="table-wrap">
      <table>
        <thead><tr><th>Nilai</th><th>Definisi</th><th>Penjelasan</th></tr></thead>
        <tbody>
          <tr><td class="text-center mono">1</td><td>Sama penting</td><td>Kedua elemen sama pentingnya</td></tr>
          <tr><td class="text-center mono">3</td><td>Sedikit lebih penting</td><td>Satu elemen sedikit lebih penting dari yang lain</td></tr>
          <tr><td class="text-center mono">5</td><td>Lebih penting</td><td>Satu elemen lebih penting dari yang lain</td></tr>
          <tr><td class="text-center mono">7</td><td>Sangat lebih penting</td><td>Satu elemen jelas sangat lebih penting</td></tr>
          <tr><td class="text-center mono">9</td><td>Mutlak lebih penting</td><td>Satu elemen mutlak lebih penting dari yang lain</td></tr>
          <tr><td class="text-center mono">2,4,6,8</td><td>Nilai tengah</td><td>Nilai kompromi antara dua penilaian berturutan</td></tr>
        </tbody>
      </table>
    </div>
  </div>
</div>

<!-- Modal Tambah -->
<div id="modalTambah" class="modal-overlay" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.5);z-index:200;align-items:center;justify-content:center">
  <div class="card" style="width:460px;max-width:95vw;max-height:90vh;overflow-y:auto">
    <div class="card-header">
      <div class="card-title">Tambah Kriteria Baru</div>
      <button onclick="hideModal('modalTambah')" class="btn btn-ghost btn-sm"><i class="fas fa-times"></i></button>
    </div>
    <div class="card-body">
      <form method="POST">
        <input type="hidden" name="action" value="tambah">
        <div class="grid-2">
          <div class="form-group">
            <label>Kode Kriteria *</label>
            <input type="text" name="kode" placeholder="C1" required>
          </div>
          <div class="form-group">
            <label>Urutan</label>
            <input type="number" name="urutan" value="<?= count($kriteria)+1 ?>" min="1">
          </div>
        </div>
        <div class="form-group">
          <label>Nama Kriteria *</label>
          <input type="text" name="nama" placeholder="Pendidikan Terakhir" required>
        </div>
        <div class="form-group">
          <label>Jenis</label>
          <select name="jenis">
            <option value="benefit">Benefit (semakin besar semakin baik)</option>
            <option value="cost">Cost (semakin kecil semakin baik)</option>
          </select>
        </div>
        <div class="form-group">
          <label>Keterangan</label>
          <textarea name="deskripsi" placeholder="Deskripsi kriteria..."></textarea>
        </div>
        <div class="flex gap-2 justify-between" style="justify-content:flex-end">
          <button type="button" onclick="hideModal('modalTambah')" class="btn btn-ghost">Batal</button>
          <button type="submit" class="btn btn-primary">Simpan Kriteria</button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- Modal Edit -->
<div id="modalEdit" class="modal-overlay" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.5);z-index:200;align-items:center;justify-content:center">
  <div class="card" style="width:460px;max-width:95vw;max-height:90vh;overflow-y:auto">
    <div class="card-header">
      <div class="card-title">Edit Kriteria</div>
      <button onclick="hideModal('modalEdit')" class="btn btn-ghost btn-sm"><i class="fas fa-times"></i></button>
    </div>
    <div class="card-body">
      <form method="POST" id="formEdit">
        <input type="hidden" name="action" value="edit">
        <input type="hidden" name="id" id="editId">
        <div class="grid-2">
          <div class="form-group">
            <label>Kode Kriteria</label>
            <input type="text" id="editKode" disabled style="background:var(--gray-100)">
          </div>
          <div class="form-group">
            <label>Urutan</label>
            <input type="number" name="urutan" id="editUrutan" min="1">
          </div>
        </div>
        <div class="form-group">
          <label>Nama Kriteria *</label>
          <input type="text" name="nama" id="editNama" required>
        </div>
        <div class="form-group">
          <label>Jenis</label>
          <select name="jenis" id="editJenis">
            <option value="benefit">Benefit</option>
            <option value="cost">Cost</option>
          </select>
        </div>
        <div class="form-group">
          <label>Keterangan</label>
          <textarea name="deskripsi" id="editDeskripsi"></textarea>
        </div>
        <div class="flex gap-2" style="justify-content:flex-end">
          <button type="button" onclick="hideModal('modalEdit')" class="btn btn-ghost">Batal</button>
          <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
function showModal(id) { document.getElementById(id).style.display='flex'; }
function hideModal(id) { document.getElementById(id).style.display='none'; }
function editKriteria(data) {
    document.getElementById('editId').value      = data.id;
    document.getElementById('editKode').value    = data.kode;
    document.getElementById('editNama').value    = data.nama;
    document.getElementById('editJenis').value   = data.jenis;
    document.getElementById('editUrutan').value  = data.urutan;
    document.getElementById('editDeskripsi').value = data.deskripsi || '';
    showModal('modalEdit');
}
window.addEventListener('click', e => {
    if (e.target.classList.contains('modal-overlay')) {
        document.querySelectorAll('.modal-overlay').forEach(m => m.style.display='none');
    }
});
</script>
<?php require_once '../includes/footer.php'; ?>