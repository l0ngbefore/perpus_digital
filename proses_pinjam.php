<?php
session_start();
if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit;
}
include 'koneksi.php';
include 'logger.php';

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['sudah_bayar'])) {
    $id_buku = intval($_POST['id_buku'] ?? 0);
    $username = $_SESSION['user'];

    mysqli_autocommit($conn, false);

    $stmt_buku = mysqli_prepare($conn, "SELECT judul, stok FROM buku WHERE id = ? FOR UPDATE");
    mysqli_stmt_bind_param($stmt_buku, "i", $id_buku);
    mysqli_stmt_execute($stmt_buku);
    $res_buku = mysqli_stmt_get_result($stmt_buku);
    $data_buku = mysqli_fetch_assoc($res_buku);

    if ($data_buku && $data_buku['stok'] > 0) {
        $judul_buku = $data_buku['judul'];
        $tenggat = date('Y-m-d H:i:s', strtotime('+7 days'));

        $stmt_update = mysqli_prepare($conn, "UPDATE buku SET stok = stok - 1 WHERE id = ?");
        mysqli_stmt_bind_param($stmt_update, "i", $id_buku);
        mysqli_stmt_execute($stmt_update);

        $stmt_insert = mysqli_prepare($conn, "INSERT INTO riwayat_pinjam (username, judul_buku, tenggat_kembali) VALUES (?, ?, ?)");
        mysqli_stmt_bind_param($stmt_insert, "sss", $username, $judul_buku, $tenggat);
        mysqli_stmt_execute($stmt_insert);

        // Catat aktivitas peminjaman buku
        catat_log($conn, $username, "Meminjam buku: " . $judul_buku);

        mysqli_commit($conn);

        echo "<script>alert('Pembayaran berhasil dikonfirmasi! Buku kini dapat dibaca.'); window.location='buku_dipinjam.php';</script>";
        exit;
    } else {
        mysqli_rollback($conn);
        echo "<script>alert('Stok buku habis!'); window.location='index.php';</script>";
        exit;
    }
} else {
    header("Location: index.php");
    exit;
}
?>