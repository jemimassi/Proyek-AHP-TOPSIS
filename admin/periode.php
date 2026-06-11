<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';
if (!isLoggedIn() || !hasRole('admin')) redirect(APP_URL . '/login.php');
$db = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'tambah') {
        $nama = clean($_POST['nama']); $ket = clean($_POST['keterangan']);
        $stmt = $db->prepare("INSERT INTO periode (nama,keterangan,status) VALUES (?,?,'draft')");
        $stmt->bind_param('ss',$nama,$ket);
        if ($stmt->execute()) setAlert('success','Periode ditambahkan.');
        $stmt->close();
    } elseif ($action === 'aktifkan') {
        $id = (int)$_POST['id'];
        $db->query("UPDATE periode SET status='selesai' WHERE status='aktif'");
        $stmt = $db->prepare("UPDATE periode SET status='aktif' WHERE id=?");
        $stmt->bind_param('i',$id); $stmt->execute(); $stmt->close();
        setAlert('success','Periode diaktifkan.');
    } elseif ($action === 'selesaikan') {
        $id = (int)$_POST['id'];
        $stmt = $db->prepare("UPDATE periode SET status='selesai' WHERE id=?");
        $stmt->bind_param('i',$id); $stmt->execute(); $stmt->close();
        setAlert('success','Periode diselesaikan.');
    }
    redirect(APP_URL . '/admin/periode.php');
}

$periodes   = $db->query("SELECT * FROM periode ORDER BY id DESC")->fetch_all(MYSQLI_ASSOC);
$pageTitle  = 'Manajemen Periode';
$activePage = 'periode';
require_once '../includes/header.php';
?>
<div class="flex gap-3 mb-4" style="justify-content:flex-end">
  <button class="btn btn-primary" onclick="showModal('modalTambah')"><i class="fas fa-plus"></i> Periode Baru</button>
</div>
<div class="card">
  <div class="card-header"><div class="card-title">Daftar Periode Seleksi</div></div>
  <div class="card-body" style="padding:0">
    <div class="table-wrap">
      <table>
        <thead><tr><th>#</th><th>Nama Periode</th><th>Keterangan</th><th>Status</th><th>Dibuat</th><th>Aksi</th></tr></thead>
        <tbody>
        <?php foreach ($periodes as $i => $p): ?>
        <tr>
          <td><?= $i+1 ?></td>
          <td><strong><?= htmlspecialchars($p['nama']) ?></strong></td>
          <td class="text-sm text-muted"><?= htmlspecialchars($p['keterangan'] ?: '-') ?></td>
          <td><?php
            if ($p['status']==='aktif') echo '<span class="badge badge-success"><i class="fas fa-circle" style="font-size:.5rem"></i> Aktif</span>';
            elseif ($p['status']==='selesai') echo '<span class="badge badge-gray">Selesai</span>';
            else echo '<span class="badge badge-warning">Draft</span>';
          ?></td>
          <td class="text-sm text-muted"><?= date('d/m/Y', strtotime($p['created_at'])) ?></td>
          <td>
            <div class="flex gap-2">
              <?php if ($p['status'] !== 'aktif'): ?>
              <form method="POST" style="display:inline">
                <input type="hidden" name="action" value="aktifkan">
                <input type="hidden" name="id" value="<?= $p['id'] ?>">
                <button class="btn btn-success btn-sm"><i class="fas fa-play"></i> Aktifkan</button>
              </form>
              <?php endif; ?>
              <?php if ($p['status'] === 'aktif'): ?>
              <form method="POST" style="display:inline" onsubmit="return confirm('Selesaikan periode ini?')">
                <input type="hidden" name="action" value="selesaikan">
                <input type="hidden" name="id" value="<?= $p['id'] ?>">
                <button class="btn btn-ghost btn-sm"><i class="fas fa-flag-checkered"></i> Selesaikan</button>
              </form>
              <?php endif; ?>
            </div>
          </td>
        </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
<div id="modalTambah" class="modal-overlay" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.5);z-index:200;align-items:center;justify-content:center">
  <div class="card" style="width:440px;max-width:95vw">
    <div class="card-header"><div class="card-title">Tambah Periode</div><button onclick="hideModal('modalTambah')" class="btn btn-ghost btn-sm"><i class="fas fa-times"></i></button></div>
    <div class="card-body">
      <form method="POST">
        <input type="hidden" name="action" value="tambah">
        <div class="form-group"><label>Nama Periode *</label><input type="text" name="nama" placeholder="Rekrutmen 2025" required></div>
        <div class="form-group"><label>Keterangan</label><textarea name="keterangan" placeholder="Deskripsi periode..."></textarea></div>
        <div class="flex gap-2" style="justify-content:flex-end">
          <button type="button" onclick="hideModal('modalTambah')" class="btn btn-ghost">Batal</button>
          <button type="submit" class="btn btn-primary">Simpan</button>
        </div>
      </form>
    </div>
  </div>
</div>
<script>
function showModal(id){document.getElementById(id).style.display='flex';}
function hideModal(id){document.getElementById(id).style.display='none';}
window.addEventListener('click',e=>{if(e.target.classList.contains('modal-overlay'))document.querySelectorAll('.modal-overlay').forEach(m=>m.style.display='none');});
</script>
<?php require_once '../includes/footer.php'; ?>