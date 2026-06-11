<?php
// =============================================
// CONFIG DATABASE
// Sesuaikan dengan pengaturan lokal Anda
// =============================================

define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'ahp_topsis_db');
define('DB_CHARSET', 'utf8mb4');

define('APP_NAME', 'SPK AHP-TOPSIS');
define('APP_URL', 'http://localhost/Aplikasi-SPK-AHP-TOPSIS');
define('APP_VERSION', '1.0.0');

// Koneksi database (singleton)
function getDB() {
    static $conn = null;
    if ($conn === null) {
        $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
        $conn->set_charset(DB_CHARSET);
        if ($conn->connect_error) {
            die('<div style="padding:20px;background:#fee;color:#c00;font-family:monospace;">
                <strong>Koneksi Database Gagal:</strong> ' . $conn->connect_error . '<br>
                Pastikan XAMPP/WAMP berjalan dan database <code>' . DB_NAME . '</code> sudah dibuat.
            </div>');
        }
    }
    return $conn;
}

// Session start
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Helper: cek login
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

// Helper: cek role
function hasRole($role) {
    return isset($_SESSION['role']) && $_SESSION['role'] === $role;
}

// Helper: redirect
function redirect($url) {
    header("Location: $url");
    exit;
}

// Helper: sanitize input
function clean($data) {
    return htmlspecialchars(strip_tags(trim($data)));
}

// Helper: alert session
function setAlert($type, $message) {
    $_SESSION['alert'] = ['type' => $type, 'message' => $message];
}

function getAlert() {
    if (isset($_SESSION['alert'])) {
        $alert = $_SESSION['alert'];
        unset($_SESSION['alert']);
        return $alert;
    }
    return null;
}

// Skala Saaty
function getSaaty() {
    return [
        '1/9' => 1/9, '1/8' => 1/8, '1/7' => 1/7, '1/6' => 1/6,
        '1/5' => 1/5, '1/4' => 1/4, '1/3' => 1/3, '1/2' => 1/2,
        '1'   => 1,
        '2'   => 2, '3' => 3, '4' => 4, '5' => 5,
        '6'   => 6, '7' => 7, '8' => 8, '9' => 9,
    ];
}

// Random Index untuk uji konsistensi AHP
function getRI($n) {
    $ri = [0=>0, 1=>0, 2=>0, 3=>0.58, 4=>0.90, 5=>1.12,
           6=>1.24, 7=>1.32, 8=>1.41, 9=>1.45, 10=>1.49,
           11=>1.51, 12=>1.48, 13=>1.56, 14=>1.57, 15=>1.59];
    return $ri[$n] ?? 1.59;
}