<?php
session_start();
include 'koneksi.php';

if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit;
}

$username_lama = $_SESSION['user'];
$nama_baru = mysqli_real_escape_string($conn, $_POST['nama_lengkap']); // Sesuaikan dengan name di form Anda

// Cek apakah ada file foto yang di-upload
if (isset($_FILES['foto_profil']) && $_FILES['foto_profil']['error'] === UPLOAD_ERR_OK) {
    $file_tmp = $_FILES['foto_profil']['tmp_name'];
    $nama_file = $_FILES['foto_profil']['name'];
    $ekstensi = strtolower(pathinfo($nama_file, PATHINFO_EXTENSION));
    
    // Validasi ekstensi gambar
    $ekstensi_valid = ['jpg', 'jpeg', 'png', 'webp'];
    if (in_array($ekstensi, $ekstensi_valid)) {
        // Buat nama file uniks supaya tidak bentrok
        $nama_file_baru = uniqid('foto_') . '.' . $ekstensi;
        $direktori_tujuan = 'uploads/' . $nama_file_baru; // Pastikan folder 'uploads/' sudah ada di project Anda

        if (move_uploaded_file($file_tmp, $direktori_tujuan)) {
            // Ambil foto lama untuk dihapus jika perlu (opsional)
            $q_lama = mysqli_query($conn, "SELECT foto FROM users WHERE username='$username_lama'");
            $d_lama = mysqli_fetch_assoc($q_lama);
            if (!empty($d_lama['foto']) && file_exists($d_lama['foto']) && $d_lama['foto'] != 'uploads/default.png') {
                unlink($d_lama['foto']);
            }

            // Update database termasuk foto baru
            $query = "UPDATE users SET nama_lengkap='$nama_baru', foto='$direktori_tujuan' WHERE username='$username_lama'";
        } else {
            echo "<script>alert('Gagal mengunggah gambar!'); window.location='profil.php';</script>";
            exit;
        }
    } else {
        echo "<script>alert('Format file tidak valid! Gunakan JPG, JPEG, atau PNG.'); window.location='profil.php';</script>";
        exit;
    }
} else {
    // Jika tidak ganti foto, hanya update nama
    $query = "UPDATE users SET nama_lengkap='$nama_baru' WHERE username='$username_lama'";
}

if (mysqli_query($conn, $query)) {
    $_SESSION['nama'] = $nama_baru;
    if (isset($direktori_tujuan)) {
        $_SESSION['foto'] = $direktori_tujuan;
    }
    echo "<script>alert('Profil berhasil diperbarui!'); window.location='index.php';</script>";
} else {
    echo "<script>alert('Gagal memperbarui database.'); window.location='profil.php';</script>";
}
?>