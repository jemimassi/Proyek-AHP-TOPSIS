<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';
if (!isLoggedIn() || !hasRole('admin')) redirect(APP_URL . '/login.php');

$db = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'tambah') {
        $kode  = clean($_POST['kode']);
        $nama  = clean($_POST['nama']);
        $email = clean($_POST['email']);
        $telp  = clean($_POST['telepon']);
        $pend  = clean($_POST['pendidikan']);
        $jur   = clean($_POST['jurusan']);
        $univ  = clean($_POST['universitas']);
        $ipk   = (float)$_POST['ipk'];
        $exp   = (int)$_POST['pengalaman_tahun'];
        $stmt  = $db->prepare("INSERT INTO alternatif (kode,nama,email,telepon,pendidikan,jurusan,universitas,ipk,pengalaman_tahun) VALUES (?,?,?,?,?,?,?,?,?)");
        $stmt->bind_param('sssssssdi', $kode,$nama,$email,$telp,$pend,$jur,$univ,$ipk,$exp);
        if ($stmt->execute()) setAlert('success', "Karyawan $nama berhasil ditambahkan.");
        else setAlert('danger', 'Gagal: ' . $db->error);
        $stmt->close();
    } elseif ($action === 'edit') {
        $id   = (int)$_POST['id'];
        $nama = clean($_POST['nama']);
        $email= clean($_POST['email']);
        $telp = clean($_POST['telepon']);
        $pend = clean($_POST['pendidikan']);
        $jur  = clean($_POST['jurusan']);
        $univ = clean($_POST['universitas']);
        $ipk  = (float)$_POST['ipk'];
        $exp  = (int)$_POST['pengalaman_tahun'];
        $stmt = $db->prepare("UPDATE alternatif SET nama=?,email=?,telepon=?,pendidikan=?,jurusan=?,universitas=?,ipk=?,pengalaman_tahun=? WHERE id=?");
        $stmt->bind_param('ssssssdii',$nama,$email,$telp,$pend,$jur,$univ,$ipk,$exp,$id);
        if ($stmt->execute()) setAlert('success', 'Data diperbarui.');
        $stmt->close();
    } elseif ($action === 'hapus') {
        $id   = (int)$_POST['id'];
        $stmt = $db->prepare("UPDATE alternatif SET status='tidak_aktif' WHERE id=?");
        $stmt->bind_param('i', $id);
        if ($stmt->execute()) setAlert('success', 'Karyawan dinonaktifkan.');
        $stmt->close();
    }
    redirect(APP_URL . '/admin/alternatif.php');
}

$alternatif = $db->query("SELECT * FROM alternatif WHERE status='aktif' ORDER BY kode ASC")->fetch_all(MYSQLI_ASSOC);
$pageTitle  = 'Calon Karyawan';
$activePage = 'alternatif';
require_once '../includes/header.php';
?>

<div class="card">
  <div class="card-header">
    <div><div class="card-title">Daftar Calon Karyawan</div>
    <div class="card-subtitle">Total: <?= count($alternatif) ?> calon karyawan aktif</div></div>
    <button class="btn btn-primary btn-sm" onclick="showModal('modalTambah')">
      <i class="fas fa-plus"></i> Tambah Karyawan
    </button>
  </div>
  <div class="card-body" style="padding:0">
    <div class="table-wrap">
      <table>
        <thead><tr>
          <th>#</th><th>Kode</th><th>Nama</th><th>Pendidikan</th><th>IPK</th><th>Pengalaman</th><th>Kontak</th><th>Aksi</th>
        </tr></thead>
        <tbody>
        <?php foreach ($alternatif as $i => $a): ?>
        <tr>
          <td><?= $i+1 ?></td>
          <td><span class="badge badge-info"><?= htmlspecialchars($a['kode']) ?></span></td>
          <td>
            <strong><?= htmlspecialchars($a['nama']) ?></strong><br>
            <span class="text-xs text-muted"><?= htmlspecialchars($a['jurusan'] ?: '') ?></span>
          </td>
          <td><?= htmlspecialchars($a['pendidikan'] ?: '-') ?><br>
            <span class="text-xs text-muted"><?= htmlspecialchars($a['universitas'] ?: '') ?></span>
          </td>
          <td class="mono"><?= $a['ipk'] ? number_format($a['ipk'],2) : '-' ?></td>
          <td><?= $a['pengalaman_tahun'] ?> tahun</td>
          <td class="text-xs text-muted"><?= htmlspecialchars($a['email'] ?: '-') ?></td>
          <td>
            <div class="flex gap-2">
              <button class="btn btn-ghost btn-sm" onclick='editAlt(<?= json_encode($a) ?>)'><i class="fas fa-pencil"></i></button>
              <form method="POST" style="display:inline" onsubmit="return confirm('Nonaktifkan karyawan ini?')">
                <input type="hidden" name="action" value="hapus">
                <input type="hidden" name="id" value="<?= $a['id'] ?>">
                <button class="btn btn-danger btn-sm"><i class="fas fa-trash"></i></button>
              </form>
            </div>
          </td>
        </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<!-- Modal Tambah -->
<div id="modalTambah" class="modal-overlay" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.5);z-index:200;align-items:center;justify-content:center">
  <div class="card" style="width:560px;max-width:95vw;max-height:90vh;overflow-y:auto">
    <div class="card-header">
      <div class="card-title">Tambah Calon Karyawan</div>
      <button onclick="hideModal('modalTambah')" class="btn btn-ghost btn-sm"><i class="fas fa-times"></i></button>
    </div>
    <div class="card-body">
      <form method="POST">
        <input type="hidden" name="action" value="tambah">
        <div class="grid-2">
          <div class="form-group"><label>Kode *</label><input type="text" name="kode" placeholder="ALT008" required></div>
          <div class="form-group"><label>Nama Lengkap *</label><input type="text" name="nama" required></div>
        </div>
        <div class="grid-2">
          <div class="form-group"><label>Email</label><input type="email" name="email"></div>
          <div class="form-group"><label>Telepon</label><input type="text" name="telepon"></div>
        </div>
        <div class="grid-2">
          <div class="form-group"><label>Pendidikan</label>
            <select name="pendidikan">
              <option value="">-- Pilih --</option>
              <option>SMA/SMK</option><option>D3</option><option>S1</option><option>S2</option><option>S3</option>
            </select>
          </div>
          <div class="form-group"><label>IPK</label><input type="number" name="ipk" step="0.01" min="0" max="4"></div>
        </div>
        <div class="grid-2">
          <div class="form-group"><label>Jurusan</label><input type="text" name="jurusan"></div>
          <div class="form-group"><label>Universitas</label><input type="text" name="universitas"></div>
        </div>
        <div class="form-group"><label>Pengalaman Kerja (tahun)</label><input type="number" name="pengalaman_tahun" value="0" min="0"></div>
        <div class="flex gap-2" style="justify-content:flex-end">
          <button type="button" onclick="hideModal('modalTambah')" class="btn btn-ghost">Batal</button>
          <button type="submit" class="btn btn-primary">Simpan</button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- Modal Edit -->
<div id="modalEdit" class="modal-overlay" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.5);z-index:200;align-items:center;justify-content:center">
  <div class="card" style="width:560px;max-width:95vw;max-height:90vh;overflow-y:auto">
    <div class="card-header">
      <div class="card-title">Edit Calon Karyawan</div>
      <button onclick="hideModal('modalEdit')" class="btn btn-ghost btn-sm"><i class="fas fa-times"></i></button>
    </div>
    <div class="card-body">
      <form method="POST" id="formEdit">
        <input type="hidden" name="action" value="edit">
        <input type="hidden" name="id" id="eId">
        <div class="grid-2">
          <div class="form-group"><label>Nama *</label><input type="text" name="nama" id="eNama" required></div>
          <div class="form-group"><label>Email</label><input type="email" name="email" id="eEmail"></div>
        </div>
        <div class="grid-2">
          <div class="form-group"><label>Telepon</label><input type="text" name="telepon" id="eTelp"></div>
          <div class="form-group"><label>Pendidikan</label>
            <select name="pendidikan" id="ePend">
              <option value="">--</option><option>SMA/SMK</option><option>D3</option><option>S1</option><option>S2</option><option>S3</option>
            </select>
          </div>
        </div>
        <div class="grid-2">
          <div class="form-group"><label>Jurusan</label><input type="text" name="jurusan" id="eJur"></div>
          <div class="form-group"><label>Universitas</label><input type="text" name="universitas" id="eUniv"></div>
        </div>
        <div class="grid-2">
          <div class="form-group"><label>IPK</label><input type="number" name="ipk" id="eIpk" step="0.01"></div>
          <div class="form-group"><label>Pengalaman (tahun)</label><input type="number" name="pengalaman_tahun" id="eExp" min="0"></div>
        </div>
        <div class="flex gap-2" style="justify-content:flex-end">
          <button type="button" onclick="hideModal('modalEdit')" class="btn btn-ghost">Batal</button>
          <button type="submit" class="btn btn-primary">Simpan</button>
        </div>
      </form>
    </div>
  </div>
</div>
<script>
function showModal(id) { document.getElementById(id).style.display='flex'; }
function hideModal(id) { document.getElementById(id).style.display='none'; }
function editAlt(d) {
    document.getElementById('eId').value=d.id; document.getElementById('eNama').value=d.nama;
    document.getElementById('eEmail').value=d.email||''; document.getElementById('eTelp').value=d.telepon||'';
    document.getElementById('ePend').value=d.pendidikan||''; document.getElementById('eJur').value=d.jurusan||'';
    document.getElementById('eUniv').value=d.universitas||''; document.getElementById('eIpk').value=d.ipk||0;
    document.getElementById('eExp').value=d.pengalaman_tahun||0;
    showModal('modalEdit');
}
window.addEventListener('click', e => { if (e.target.classList.contains('modal-overlay')) document.querySelectorAll('.modal-overlay').forEach(m=>m.style.display='none'); });
</script>
<?php require_once '../includes/footer.php'; ?>