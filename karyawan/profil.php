<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';
if (!isLoggedIn() || !hasRole('karyawan')) redirect(APP_URL . '/login.php');

$db  = getDB();
$uid = $_SESSION['user_id'];

// Ambil data alternatif milik user ini
$stmt = $db->prepare("SELECT * FROM alternatif WHERE user_id=? AND status='aktif' LIMIT 1");
$stmt->bind_param('i', $uid); $stmt->execute();
$myAlt = $stmt->get_result()->fetch_assoc(); $stmt->close();

// Ambil data user
$stmt = $db->prepare("SELECT * FROM users WHERE id=?");
$stmt->bind_param('i', $uid); $stmt->execute();
$myUser = $stmt->get_result()->fetch_assoc(); $stmt->close();

// Update password
$pwdMsg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ubah_password'])) {
    $oldPwd = $_POST['old_password'] ?? '';
    $newPwd = $_POST['new_password'] ?? '';
    $conPwd = $_POST['confirm_password'] ?? '';
    if (!password_verify($oldPwd, $myUser['password'])) {
        $pwdMsg = 'danger|Password lama tidak sesuai.';
    } elseif (strlen($newPwd) < 6) {
        $pwdMsg = 'danger|Password baru minimal 6 karakter.';
    } elseif ($newPwd !== $conPwd) {
        $pwdMsg = 'danger|Konfirmasi password tidak cocok.';
    } else {
        $hash = password_hash($newPwd, PASSWORD_DEFAULT);
        $stmt = $db->prepare("UPDATE users SET password=? WHERE id=?");
        $stmt->bind_param('si', $hash, $uid); $stmt->execute(); $stmt->close();
        $pwdMsg = 'success|Password berhasil diubah!';
    }
}

$pageTitle  = 'Profil Saya';
$activePage = 'profil';
require_once '../includes/header.php';
?>

<?php if ($pwdMsg): [$type,$msg] = explode('|',$pwdMsg,2); ?>
<div class="alert alert-<?= $type ?>"><i class="fas fa-<?= $type==='success'?'check-circle':'times-circle' ?>"></i> <?= $msg ?></div>
<?php endif; ?>

<div class="grid-2" style="gap:20px">
  <!-- Data Profil -->
  <div class="card">
    <div class="card-header">
      <div class="card-title"><i class="fas fa-id-card" style="margin-right:8px;color:var(--primary)"></i>Data Calon Karyawan</div>
    </div>
    <div class="card-body">
      <?php if ($myAlt): ?>
      <!-- Avatar -->
      <div style="text-align:center;padding:16px 0 24px">
        <div style="width:80px;height:80px;border-radius:50%;background:var(--primary);display:flex;align-items:center;justify-content:center;font-size:2rem;font-weight:800;color:#fff;margin:0 auto 12px">
          <?= strtoupper(mb_substr($myAlt['nama'],0,1)) ?>
        </div>
        <div class="font-bold" style="font-size:1.1rem"><?= htmlspecialchars($myAlt['nama']) ?></div>
        <span class="badge badge-info mt-1"><?= htmlspecialchars($myAlt['kode']) ?></span>
      </div>
      <!-- Detail -->
      <?php
      $fields = [
        ['fa-graduation-cap','Pendidikan Terakhir', $myAlt['pendidikan'] ?: '-'],
        ['fa-book-open','Jurusan', $myAlt['jurusan'] ?: '-'],
        ['fa-university','Universitas', $myAlt['universitas'] ?: '-'],
        ['fa-star','IPK', $myAlt['ipk'] ? number_format($myAlt['ipk'],2) : '-'],
        ['fa-briefcase','Pengalaman Kerja', $myAlt['pengalaman_tahun'].' tahun'],
        ['fa-envelope','Email', $myAlt['email'] ?: '-'],
        ['fa-phone','Telepon', $myAlt['telepon'] ?: '-'],
      ];
      foreach ($fields as [$icon,$label,$val]): ?>
      <div class="flex gap-3 items-center" style="padding:10px 0;border-bottom:1px solid var(--gray-100)">
        <i class="fas <?= $icon ?>" style="width:18px;color:var(--primary);opacity:.7;font-size:.9rem;flex-shrink:0"></i>
        <div style="flex:1">
          <div class="text-xs text-muted"><?= $label ?></div>
          <div class="font-bold text-sm"><?= htmlspecialchars($val) ?></div>
        </div>
      </div>
      <?php endforeach; ?>
      <?php else: ?>
      <div class="alert alert-warning">
        <i class="fas fa-exclamation-triangle"></i>
        Data profil Anda belum terhubung ke sistem sebagai calon karyawan. Hubungi admin untuk menghubungkan akun Anda.
      </div>
      <?php endif; ?>
    </div>
  </div>

  <div style="display:flex;flex-direction:column;gap:20px">
    <!-- Info Akun -->
    <div class="card">
      <div class="card-header">
        <div class="card-title"><i class="fas fa-user-cog" style="margin-right:8px;color:var(--primary)"></i>Informasi Akun</div>
      </div>
      <div class="card-body">
        <?php
        $aFields = [
          ['fa-user','Username', $myUser['username']],
          ['fa-signature','Nama', $myUser['nama']],
          ['fa-envelope','Email', $myUser['email'] ?: '-'],
          ['fa-shield-alt','Role', ucfirst($myUser['role'])],
          ['fa-calendar-plus','Terdaftar', date('d F Y', strtotime($myUser['created_at']))],
        ];
        foreach ($aFields as [$icon,$label,$val]): ?>
        <div class="flex gap-3 items-center" style="padding:9px 0;border-bottom:1px solid var(--gray-100)">
          <i class="fas <?= $icon ?>" style="width:18px;color:var(--gray-400);font-size:.85rem;flex-shrink:0"></i>
          <div style="flex:1">
            <div class="text-xs text-muted"><?= $label ?></div>
            <div class="font-bold text-sm"><?= htmlspecialchars($val) ?></div>
          </div>
        </div>
        <?php endforeach; ?>
      </div>
    </div>

    <!-- Ubah Password -->
    <div class="card">
      <div class="card-header">
        <div class="card-title"><i class="fas fa-key" style="margin-right:8px;color:var(--primary)"></i>Ubah Password</div>
      </div>
      <div class="card-body">
        <form method="POST">
          <div class="form-group">
            <label>Password Lama</label>
            <input type="password" name="old_password" required placeholder="Masukkan password lama">
          </div>
          <div class="form-group">
            <label>Password Baru</label>
            <input type="password" name="new_password" required placeholder="Minimal 6 karakter">
          </div>
          <div class="form-group">
            <label>Konfirmasi Password Baru</label>
            <input type="password" name="confirm_password" required placeholder="Ulangi password baru">
          </div>
          <button type="submit" name="ubah_password" class="btn btn-primary w-full" style="justify-content:center">
            <i class="fas fa-save"></i> Simpan Password Baru
          </button>
        </form>
      </div>
    </div>
  </div>
</div>

<?php require_once '../includes/footer.php'; ?>