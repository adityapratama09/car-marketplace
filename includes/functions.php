<?php
session_start();

// Cek apakah user sudah login
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

// Cek role user
function checkRole($role) {
    return isset($_SESSION['role']) && $_SESSION['role'] === $role;
}

// Redirect jika belum login
function requireLogin() {
    if (!isLoggedIn()) {
        header("Location: /car-marketplace/auth/login.php");
        exit();
    }
}

// Redirect jika bukan admin
function requireAdmin() {
    requireLogin();
    if (!checkRole('admin')) {
        header("Location: /car-marketplace/index.php");
        exit();
    }
}

// Format rupiah
function formatRupiah($angka) {
    return 'Rp ' . number_format($angka, 0, ',', '.');
}

// Generate kode unik
function generateKode($prefix) {
    return $prefix . date('Ymd') . rand(1000, 9999);
}

// Sanitize input
function sanitize($data) {
    global $conn;
    return mysqli_real_escape_string($conn, htmlspecialchars(trim($data)));
}

// Flash message
function setFlash($type, $message) {
    $_SESSION['flash'] = [
        'type' => $type,
        'message' => $message
    ];
}

function getFlash() {
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}
