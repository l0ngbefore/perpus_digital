<?php
session_start();
if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit;
}
include 'koneksi.php';
$username_aktif = $_SESSION['user'];
$id_buku = intval($_GET['id'] ?? 0);

// Prepared Statement Ambil Buku
$stmt_buku = mysqli_prepare($conn, "SELECT judul, penulis, kategori, isi_buku FROM buku WHERE id = ?");
mysqli_stmt_bind_param($stmt_buku, "i", $id_buku);
mysqli_stmt_execute($stmt_buku);
$res_buku = mysqli_stmt_get_result($stmt_buku);
$buku = mysqli_fetch_assoc($res_buku);
mysqli_stmt_close($stmt_buku);

if (!$buku) {
    echo "<script>alert('Buku tidak ditemukan!'); window.location='index.php';</script>";
    exit;
}

$judul_buku = $buku['judul'];

// Prepared Statement Cek Peminjaman Aktif (Mencegah SQL Injection & Akses Ilegal)
$stmt_cek = mysqli_prepare($conn, "SELECT id FROM riwayat_pinjam WHERE username = ? AND judul_buku = ? AND tenggat_kembali >= NOW()");
mysqli_stmt_bind_param($stmt_cek, "ss", $username_aktif, $judul_buku);
mysqli_stmt_execute($stmt_cek);
$res_cek = mysqli_stmt_get_result($stmt_cek);

if (mysqli_num_rows($res_cek) === 0) {
    echo "<script>alert('Akses ditolak! Masa peminjaman telah habis atau Anda belum meminjam buku ini.'); window.location='buku_dipinjam.php';</script>";
    exit;
}
mysqli_stmt_close($stmt_cek);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Membaca: <?= htmlspecialchars($buku['judul'], ENT_QUOTES, 'UTF-8'); ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700&family=Merriweather:wght@400;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --bg-page: #fbf9f5; --surface: #ffffff; --primary: #2d231e; --accent: #b45309;
            --text-main: #1c1917; --text-muted: #78716c; --border: #e7e5e4; --radius-lg: 16px; --radius-sm: 8px;
        }
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: 'Plus Jakarta Sans', sans-serif; }
        body { background: var(--bg-page); color: var(--text-main); min-height: 100vh; display: flex; flex-direction: column; }
        
        .reader-header { background: rgba(251, 249, 245, 0.9); backdrop-filter: blur(12px); padding: 16px 40px; display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid var(--border); position: sticky; top: 0; z-index: 10; }
        .reader-header h2 { font-family: 'Merriweather', serif; font-size: 15px; font-weight: 700; color: var(--primary); }
        .btn-back { background: var(--surface); color: var(--text-main); border: 1px solid var(--border); padding: 7px 14px; border-radius: var(--radius-sm); text-decoration: none; font-size: 12px; font-weight: 600; transition: 0.2s; }
        .btn-back:hover { background: #f5f3ef; }
        
        .reader-container { max-width: 800px; margin: 40px auto; background: var(--surface); padding: 50px; border-radius: var(--radius-lg); border: 1px solid var(--border); box-shadow: 0 4px 12px rgba(0,0,0,0.02); line-height: 1.9; font-size: 15px; }
        .reader-container h1 { font-family: 'Merriweather', serif; font-size: 24px; font-weight: 700; margin-bottom: 8px; color: var(--primary); }
        .reader-container h4 { color: var(--text-muted); font-weight: 400; font-size: 13px; margin-bottom: 30px; border-bottom: 1px solid var(--border); padding-bottom: 15px; }
        .content-teks { text-align: justify; white-space: pre-line; color: #292524; }
    </style>
</head>
<body>

<div class="reader-header">
    <div style="display: flex; align-items: center; gap: 15px;">
        <a href="buku_dipinjam.php" class="btn-back"><i class="fa-solid fa-arrow-left"></i> Kembali</a>
        <h2>E-Reader Digital</h2>
    </div>
    <span style="font-size: 12px; color: #047857; font-weight: 600;"><i class="fa-solid fa-circle-check"></i> Akses Terverifikasi</span>
</div>

<div class="reader-container">
    <h1><?= htmlspecialchars($buku['judul'], ENT_QUOTES, 'UTF-8'); ?></h1>
    <h4>Penulis: <?= htmlspecialchars($buku['penulis'], ENT_QUOTES, 'UTF-8'); ?> | Kategori: <?= htmlspecialchars($buku['kategori'], ENT_QUOTES, 'UTF-8'); ?></h4>
    
    <div class="content-teks">
        <?php 
        if (!empty($buku['isi_buku'])) {
            echo htmlspecialchars($buku['isi_buku'], ENT_QUOTES, 'UTF-8');
        } else {
            echo "Bab 1: Pendahuluan\n\nSelamat membaca buku digital ini secara online melalui sistem perpustakaan digital interaktif.\n\nLorem ipsum dolor sit amet, consectetur adipiscing elit. Sed do eiusmod tempor incididunt ut labore et dolore magna aliqua.";
        }
        ?>
    </div>
</div>
</body>
</html>