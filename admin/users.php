<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';
if (!isLoggedIn() || !hasRole('admin')) redirect(APP_URL . '/login.php');

$db = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'tambah') {
        $uname = clean($_POST['username']);
        $nama  = clean($_POST['nama']);
        $email = clean($_POST['email']);
        $role  = clean($_POST['role']);
        $pwd   = password_hash($_POST['password'], PASSWORD_DEFAULT);
        $stmt  = $db->prepare("INSERT INTO users (username,password,nama,role,email) VALUES (?,?,?,?,?)");
        $stmt->bind_param('sssss',$uname,$pwd,$nama,$role,$email);
        if ($stmt->execute()) setAlert('success', "User $nama berhasil ditambahkan.");
        else setAlert('danger', 'Username sudah digunakan atau terjadi error.');
        $stmt->close();
    } elseif ($action === 'reset_pwd') {
        $id  = (int)$_POST['id'];
        $pwd = password_hash('password', PASSWORD_DEFAULT);
        $stmt= $db->prepare("UPDATE users SET password=? WHERE id=?");
        $stmt->bind_param('si',$pwd,$id);
        if ($stmt->execute()) setAlert('success', 'Password direset ke "password".');
        $stmt->close();
    } elseif ($action === 'toggle_aktif') {
        $id   = (int)$_POST['id'];
        $stmt = $db->prepare("UPDATE users SET aktif = 1-aktif WHERE id=? AND id != ?");
        $stmt->bind_param('ii', $id, $_SESSION['user_id']);
        if ($stmt->execute()) setAlert('success', 'Status user diubah.');
        $stmt->close();
    }
    redirect(APP_URL . '/admin/users.php');
}

$users      = $db->query("SELECT * FROM users ORDER BY role, nama ASC")->fetch_all(MYSQLI_ASSOC);
$pageTitle  = 'Manajemen User';
$activePage = 'users';
require_once '../includes/header.php';
?>

<div class="card">
  <div class="card-header">
    <div><div class="card-title">Daftar User Sistem</div></div>
    <button class="btn btn-primary btn-sm" onclick="showModal('modalTambah')"><i class="fas fa-plus"></i> Tambah User</button>
  </div>
  <div class="card-body" style="padding:0">
    <div class="table-wrap">
      <table>
        <thead><tr><th>#</th><th>Username</th><th>Nama</th><th>Role</th><th>Email</th><th>Status</th><th>Aksi</th></tr></thead>
        <tbody>
        <?php foreach ($users as $i => $u): ?>
        <tr>
          <td><?= $i+1 ?></td>
          <td class="mono"><?= htmlspecialchars($u['username']) ?></td>
          <td><strong><?= htmlspecialchars($u['nama']) ?></strong></td>
          <td><span class="badge-role <?= $u['role'] ?>" style="display:inline-block"><?= $u['role'] ?></span></td>
          <td class="text-sm text-muted"><?= htmlspecialchars($u['email'] ?: '-') ?></td>
          <td><?= $u['aktif'] ? '<span class="badge badge-success">Aktif</span>' : '<span class="badge badge-danger">Nonaktif</span>' ?></td>
          <td>
            <div class="flex gap-2">
              <form method="POST" style="display:inline">
                <input type="hidden" name="action" value="reset_pwd">
                <input type="hidden" name="id" value="<?= $u['id'] ?>">
                <button class="btn btn-ghost btn-sm" title="Reset Password"><i class="fas fa-key"></i></button>
              </form>
              <?php if ($u['id'] != $_SESSION['user_id']): ?>
              <form method="POST" style="display:inline">
                <input type="hidden" name="action" value="toggle_aktif">
                <input type="hidden" name="id" value="<?= $u['id'] ?>">
                <button class="btn btn-ghost btn-sm" title="<?= $u['aktif'] ? 'Nonaktifkan' : 'Aktifkan' ?>">
                  <i class="fas fa-<?= $u['aktif'] ? 'ban' : 'check' ?>"></i>
                </button>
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

<div class="alert alert-info mt-4"><i class="fas fa-info-circle"></i> Password default semua akun baru adalah <strong>"password"</strong>. Gunakan tombol <i class="fas fa-key"></i> untuk mereset password ke default.</div>

<!-- Modal Tambah -->
<div id="modalTambah" class="modal-overlay" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.5);z-index:200;align-items:center;justify-content:center">
  <div class="card" style="width:460px;max-width:95vw">
    <div class="card-header">
      <div class="card-title">Tambah User Baru</div>
      <button onclick="hideModal('modalTambah')" class="btn btn-ghost btn-sm"><i class="fas fa-times"></i></button>
    </div>
    <div class="card-body">
      <form method="POST">
        <input type="hidden" name="action" value="tambah">
        <div class="grid-2">
          <div class="form-group"><label>Username *</label><input type="text" name="username" required></div>
          <div class="form-group"><label>Role *</label>
            <select name="role">
              <option value="responden">Responden</option>
              <option value="karyawan">Karyawan</option>
              <option value="admin">Admin</option>
            </select>
          </div>
        </div>
        <div class="form-group"><label>Nama Lengkap *</label><input type="text" name="nama" required></div>
        <div class="form-group"><label>Email</label><input type="email" name="email"></div>
        <div class="form-group"><label>Password *</label><input type="password" name="password" value="password" required></div>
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