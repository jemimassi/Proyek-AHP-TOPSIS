<?php
// includes/header.php
// Dipanggil di semua halaman setelah memverifikasi login
// Menerima: $pageTitle, $activePage

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/functions.php';

if (!isLoggedIn()) {
    redirect(APP_URL . '/login.php');
}

$role     = $_SESSION['role'];
$userName = $_SESSION['nama'];
$userId   = $_SESSION['user_id'];
$initial  = strtoupper(mb_substr($userName, 0, 1));
$alert    = getAlert();
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= $pageTitle ?? 'Dashboard' ?> — <?= APP_NAME ?></title>
<link rel="stylesheet" href="<?= APP_URL ?>/css/style.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
</head>
<body>
<div class="layout">

<!-- SIDEBAR -->
<aside class="sidebar" id="sidebar">
  <div class="sidebar-brand">
    <a href="<?= APP_URL ?>/<?= $role ?>/dashboard.php" class="brand-logo">
      <div class="brand-icon">📊</div>
      <div class="brand-text">
        <strong><?= APP_NAME ?></strong>
        <span>Seleksi Karyawan</span>
      </div>
    </a>
  </div>

  <div class="sidebar-user">
    <div class="user-avatar"><?= $initial ?></div>
    <div class="user-info">
      <strong><?= htmlspecialchars($userName) ?></strong>
      <span><?= $role ?></span>
    </div>
  </div>

  <nav class="sidebar-nav">
    <?php if ($role === 'admin'): ?>
    <div class="nav-section-title">Menu Utama</div>
    <a href="<?= APP_URL ?>/admin/dashboard.php" class="nav-link <?= ($activePage==='dashboard') ? 'active' : '' ?>">
      <span class="icon"><i class="fas fa-home"></i></span> Dashboard
    </a>
    <div class="nav-section-title">Master Data</div>
    <a href="<?= APP_URL ?>/admin/kriteria.php" class="nav-link <?= ($activePage==='kriteria') ? 'active' : '' ?>">
      <span class="icon"><i class="fas fa-list-check"></i></span> Kriteria
    </a>
    <a href="<?= APP_URL ?>/admin/alternatif.php" class="nav-link <?= ($activePage==='alternatif') ? 'active' : '' ?>">
      <span class="icon"><i class="fas fa-users"></i></span> Calon Karyawan
    </a>
    <a href="<?= APP_URL ?>/admin/users.php" class="nav-link <?= ($activePage==='users') ? 'active' : '' ?>">
      <span class="icon"><i class="fas fa-user-cog"></i></span> Manajemen User
    </a>
    <a href="<?= APP_URL ?>/admin/periode.php" class="nav-link <?= ($activePage==='periode') ? 'active' : '' ?>">
      <span class="icon"><i class="fas fa-calendar-alt"></i></span> Periode
    </a>
    <div class="nav-section-title">Perhitungan</div>
    <a href="<?= APP_URL ?>/admin/kuesioner_status.php" class="nav-link <?= ($activePage==='kuesioner_status') ? 'active' : '' ?>">
      <span class="icon"><i class="fas fa-poll"></i></span> Status Kuesioner
    </a>
    <a href="<?= APP_URL ?>/admin/hitung_ahp.php" class="nav-link <?= ($activePage==='hitung_ahp') ? 'active' : '' ?>">
      <span class="icon"><i class="fas fa-calculator"></i></span> Hitung AHP
    </a>
    <a href="<?= APP_URL ?>/admin/hitung_topsis.php" class="nav-link <?= ($activePage==='hitung_topsis') ? 'active' : '' ?>">
      <span class="icon"><i class="fas fa-chart-bar"></i></span> Hitung TOPSIS
    </a>
    <a href="<?= APP_URL ?>/admin/laporan.php" class="nav-link <?= ($activePage==='laporan') ? 'active' : '' ?>">
      <span class="icon"><i class="fas fa-file-alt"></i></span> Laporan Hasil
    </a>

    <?php elseif ($role === 'responden'): ?>
    <div class="nav-section-title">Menu</div>
    <a href="<?= APP_URL ?>/responden/dashboard.php" class="nav-link <?= ($activePage==='dashboard') ? 'active' : '' ?>">
      <span class="icon"><i class="fas fa-home"></i></span> Dashboard
    </a>
    <a href="<?= APP_URL ?>/responden/kuesioner_kriteria.php" class="nav-link <?= ($activePage==='kuesioner_kriteria') ? 'active' : '' ?>">
      <span class="icon"><i class="fas fa-balance-scale"></i></span> Kuesioner Kriteria
    </a>
    <a href="<?= APP_URL ?>/responden/penilaian_alternatif.php" class="nav-link <?= ($activePage==='penilaian_alternatif') ? 'active' : '' ?>">
      <span class="icon"><i class="fas fa-users-rectangle"></i></span> Penilaian Alternatif
    </a>
    <a href="<?= APP_URL ?>/responden/hasil_saya.php" class="nav-link <?= ($activePage==='hasil_saya') ? 'active' : '' ?>">
      <span class="icon"><i class="fas fa-chart-pie"></i></span> Hasil Saya
    </a>

    <?php elseif ($role === 'karyawan'): ?>
    <div class="nav-section-title">Menu</div>
    <a href="<?= APP_URL ?>/karyawan/dashboard.php" class="nav-link <?= ($activePage==='dashboard') ? 'active' : '' ?>">
      <span class="icon"><i class="fas fa-home"></i></span> Dashboard
    </a>
    <a href="<?= APP_URL ?>/karyawan/profil.php" class="nav-link <?= ($activePage==='profil') ? 'active' : '' ?>">
      <span class="icon"><i class="fas fa-id-card"></i></span> Profil Saya
    </a>
    <a href="<?= APP_URL ?>/karyawan/hasil.php" class="nav-link <?= ($activePage==='hasil') ? 'active' : '' ?>">
      <span class="icon"><i class="fas fa-trophy"></i></span> Hasil Seleksi
    </a>
    <?php endif; ?>
  </nav>

  <div class="sidebar-footer">
    <a href="<?= APP_URL ?>/logout.php" class="logout-btn">
      <i class="fas fa-sign-out-alt"></i> Keluar
    </a>
  </div>
</aside>

<!-- MAIN -->
<main class="main">
<header class="topbar">
  <button class="btn btn-ghost btn-sm" onclick="document.getElementById('sidebar').classList.toggle('open')" style="display:none" id="menuBtn">
    <i class="fas fa-bars"></i>
  </button>
  <div class="topbar-title">
    <h1><?= $pageTitle ?? 'Dashboard' ?></h1>
    <p><?= APP_NAME ?> &mdash; <?= date('d F Y') ?></p>
  </div>
  <div class="topbar-actions">
    <span class="badge-role <?= $role ?>"><?= $role ?></span>
  </div>
</header>

<div class="content">
<?php if ($alert): ?>
<div class="alert alert-<?= $alert['type'] ?>">
  <i class="fas fa-<?= $alert['type']==='success' ? 'check-circle' : ($alert['type']==='danger' ? 'times-circle' : 'info-circle') ?>"></i>
  <?= htmlspecialchars($alert['message']) ?>
</div>
<?php endif; ?>