<?php
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['user'])) {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
    exit;
}
include 'koneksi.php';
include 'logger.php';

$username = $_SESSION['user'];
$id_buku = intval($_GET['id'] ?? 0);

if ($id_buku <= 0) {
    echo json_encode(['status' => 'error', 'message' => 'Invalid ID']);
    exit;
}

// Ambil judul buku untuk log
$stmt_b = mysqli_prepare($conn, "SELECT judul FROM buku WHERE id = ?");
mysqli_stmt_bind_param($stmt_b, "i", $id_buku);
mysqli_stmt_execute($stmt_b);
$res_b = mysqli_stmt_get_result($stmt_b);
$buku_data = mysqli_fetch_assoc($res_b);
$judul_buku_val = $buku_data['judul'] ?? 'Buku ID #' . $id_buku;
mysqli_stmt_close($stmt_b);

$stmt_cek = mysqli_prepare($conn, "SELECT id FROM wishlist WHERE username = ? AND id_buku = ?");
mysqli_stmt_bind_param($stmt_cek, "si", $username, $id_buku);
mysqli_stmt_execute($stmt_cek);
$res_cek = mysqli_stmt_get_result($stmt_cek);

if (mysqli_num_rows($res_cek) > 0) {
    $stmt_del = mysqli_prepare($conn, "DELETE FROM wishlist WHERE username = ? AND id_buku = ?");
    mysqli_stmt_bind_param($stmt_del, "si", $username, $id_buku);
    mysqli_stmt_execute($stmt_del);
    mysqli_stmt_close($stmt_del);

    catat_log($conn, $username, "Menghapus buku dari wishlist: " . $judul_buku_val);
    echo json_encode(['status' => 'removed']);
} else {
    $stmt_ins = mysqli_prepare($conn, "INSERT INTO wishlist (username, id_buku) VALUES (?, ?)");
    mysqli_stmt_bind_param($stmt_ins, "si", $username, $id_buku);
    mysqli_stmt_execute($stmt_ins);
    mysqli_stmt_close($stmt_ins);

    catat_log($conn, $username, "Menambahkan buku ke wishlist: " . $judul_buku_val);
    echo json_encode(['status' => 'added']);
}
mysqli_stmt_close($stmt_cek);
?>