<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (!isset($_SESSION['user']) || !in_array($_SESSION['role'] ?? '', ['admin', 'super_admin'])) {
    echo "<script>alert('Akses ditolak! Anda bukan admin.'); window.location='index.php';</script>";
    exit;
}
?>