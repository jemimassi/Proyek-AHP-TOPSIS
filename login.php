<?php
require_once 'includes/config.php';

if (isLoggedIn()) {
    redirect(APP_URL . '/' . $_SESSION['role'] . '/dashboard.php');
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = clean($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $role     = clean($_POST['role'] ?? 'admin');

    if ($username && $password) {
        $db   = getDB();
        $stmt = $db->prepare("SELECT * FROM users WHERE username=? AND role=? AND aktif=1");
        $stmt->bind_param('ss', $username, $role);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username']= $user['username'];
            $_SESSION['nama']    = $user['nama'];
            $_SESSION['role']    = $user['role'];
            redirect(APP_URL . '/' . $user['role'] . '/dashboard.php');
        } else {
            $error = 'Username, password, atau role tidak sesuai.';
        }
    } else {
        $error = 'Harap isi semua kolom.';
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Login — <?= APP_NAME ?></title>
<link rel="stylesheet" href="<?= APP_URL ?>/css/style.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
</head>
<body>
<div class="login-page">
  <div class="login-box">
    <div class="login-header">
      <div class="login-icon">📊</div>
      <h2>SPK AHP-TOPSIS</h2>
      <p>Sistem Pendukung Keputusan Seleksi Karyawan</p>
    </div>

    <?php if ($error): ?>
    <div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i> <?= $error ?></div>
    <?php endif; ?>

    <form method="POST">
      <div class="form-group">
        <label>Login sebagai</label>
        <div class="role-tabs">
          <button type="button" class="role-tab <?= ($_POST['role']??'admin')==='admin' ? 'active':'' ?>" onclick="setRole('admin')">
            <i class="fas fa-shield-alt"></i><br>Admin
          </button>
          <button type="button" class="role-tab <?= ($_POST['role']??'')==='responden' ? 'active':'' ?>" onclick="setRole('responden')">
            <i class="fas fa-user-tie"></i><br>Responden
          </button>
          <button type="button" class="role-tab <?= ($_POST['role']??'')==='karyawan' ? 'active':'' ?>" onclick="setRole('karyawan')">
            <i class="fas fa-user"></i><br>Karyawan
          </button>
        </div>
        <input type="hidden" name="role" id="roleInput" value="<?= htmlspecialchars($_POST['role'] ?? 'admin') ?>">
      </div>

      <div class="form-group">
        <label><i class="fas fa-user" style="margin-right:6px;color:var(--gray-400)"></i>Username</label>
        <input type="text" name="username" value="<?= htmlspecialchars($_POST['username'] ?? '') ?>" placeholder="Masukkan username" required autofocus>
      </div>
      <div class="form-group">
        <label><i class="fas fa-lock" style="margin-right:6px;color:var(--gray-400)"></i>Password</label>
        <div style="position:relative">
          <input type="password" name="password" id="pwdInput" placeholder="Masukkan password" required>
          <button type="button" onclick="togglePwd()" style="position:absolute;right:12px;top:50%;transform:translateY(-50%);background:none;border:none;cursor:pointer;color:var(--gray-400)">
            <i class="fas fa-eye" id="eyeIcon"></i>
          </button>
        </div>
      </div>

      <button type="submit" class="btn btn-primary w-full btn-lg" style="justify-content:center;margin-top:8px">
        <i class="fas fa-sign-in-alt"></i> Masuk
      </button>
    </form>

    <div style="margin-top:24px;padding:14px;background:var(--gray-50);border-radius:10px;border:1px solid var(--gray-200)">
      <p class="text-xs text-muted" style="font-weight:600;margin-bottom:6px">Akun Demo (password: <code>password</code>)</p>
      <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:6px">
        <div class="text-xs text-muted"><strong>Admin</strong><br>admin</div>
        <div class="text-xs text-muted"><strong>Responden</strong><br>responden1</div>
        <div class="text-xs text-muted"><strong>Karyawan</strong><br>karyawan1</div>
      </div>
    </div>
  </div>
</div>
<script>
function setRole(r) {
    document.getElementById('roleInput').value = r;
    document.querySelectorAll('.role-tab').forEach(t => t.classList.remove('active'));
    event.currentTarget.classList.add('active');
}
function togglePwd() {
    const p = document.getElementById('pwdInput');
    const e = document.getElementById('eyeIcon');
    if (p.type==='password') { p.type='text'; e.className='fas fa-eye-slash'; }
    else { p.type='password'; e.className='fas fa-eye'; }
}
</script>
</body>
</html>