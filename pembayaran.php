<?php
session_start();
if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit;
}
include 'koneksi.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $id_buku = intval($_POST['id_buku'] ?? 0);
    $password_konfirmasi = $_POST['password_konfirmasi'] ?? '';
    $username = $_SESSION['user'];

    // Verifikasi Password User
    $stmt_user = mysqli_prepare($conn, "SELECT password FROM users WHERE username = ?");
    mysqli_stmt_bind_param($stmt_user, "s", $username);
    mysqli_stmt_execute($stmt_user);
    $res_user = mysqli_stmt_get_result($stmt_user);
    $data_user = mysqli_fetch_assoc($res_user);
    mysqli_stmt_close($stmt_user);

    if (!$data_user || !password_verify($password_konfirmasi, $data_user['password'])) {
        echo "<script>alert('Password salah! Peminjaman dibatalkan.'); window.location='index.php';</script>";
        exit;
    }

    // Ambil Data Buku
    $stmt_buku = mysqli_prepare($conn, "SELECT id, judul, penulis, harga, stok FROM buku WHERE id = ?");
    mysqli_stmt_bind_param($stmt_buku, "i", $id_buku);
    mysqli_stmt_execute($stmt_buku);
    $res_buku = mysqli_stmt_get_result($stmt_buku);
    $data_buku = mysqli_fetch_assoc($res_buku);
    mysqli_stmt_close($stmt_buku);

    if (!$data_buku || $data_buku['stok'] <= 0) {
        echo "<script>alert('Stok buku habis!'); window.location='index.php';</script>";
        exit;
    }

    // PENCEGAHAN PEMINJAMAN GANDA: Cek apakah user sedang meminjam buku ini & masih aktif
    $stmt_cek_aktif = mysqli_prepare($conn, "SELECT id FROM riwayat_pinjam WHERE username = ? AND judul_buku = ? AND tenggat_kembali >= NOW()");
    mysqli_stmt_bind_param($stmt_cek_aktif, "ss", $username, $data_buku['judul']);
    mysqli_stmt_execute($stmt_cek_aktif);
    $res_cek_aktif = mysqli_stmt_get_result($stmt_cek_aktif);

    if (mysqli_num_rows($res_cek_aktif) > 0) {
        echo "<script>alert('Anda sedang meminjam buku ini! Selesaikan peminjaman saat ini terlebih dahulu.'); window.location='buku_dipinjam.php';</script>";
        exit;
    }
    mysqli_stmt_close($stmt_cek_aktif);

} else {
    header("Location: index.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pembayaran QRIS - Sofyan's Library</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700&family=Merriweather:wght@400;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --bg-page: #fbf9f5; --surface: #ffffff; --primary: #2d231e; --accent: #b45309;
            --text-main: #1c1917; --text-muted: #78716c; --border: #e7e5e4; --radius-lg: 16px; --radius-sm: 8px;
        }
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: 'Plus Jakarta Sans', sans-serif; }
        body { background: var(--bg-page); color: var(--text-main); min-height: 100vh; display: flex; justify-content: center; align-items: center; padding: 20px; }
        
        .pay-card { background: var(--surface); width: 100%; max-width: 420px; padding: 35px; border-radius: var(--radius-lg); border: 1px solid var(--border); box-shadow: 0 15px 30px -10px rgba(0,0,0,0.08); text-align: center; }
        .pay-card h2 { font-family: 'Merriweather', serif; font-size: 18px; font-weight: 700; margin-bottom: 20px; border-bottom: 1px solid var(--border); padding-bottom: 12px; color: var(--primary); }
        .info-tagihan { background: #fafaf9; padding: 14px; border-radius: var(--radius-sm); margin-bottom: 20px; text-align: left; border: 1px solid var(--border); }
        .info-tagihan p { font-size: 12px; color: var(--text-muted); margin-bottom: 4px; }
        .info-tagihan p b { color: var(--primary); }
        .qris-box { background: white; padding: 14px; border-radius: var(--radius-sm); display: inline-block; border: 1px solid var(--border); margin-bottom: 20px; }
        .qris-box img { width: 180px; height: 180px; object-fit: contain; }
        .total-harga { font-size: 20px; font-weight: 700; color: #047857; margin-bottom: 20px; }
        .btn-selesai { width: 100%; background: #047857; color: white; border: none; padding: 12px; border-radius: var(--radius-sm); font-weight: 600; cursor: pointer; font-size: 14px; transition: 0.2s; }
        .btn-selesai:hover { background: #065f46; }
        .btn-batal { display: block; margin-top: 12px; color: #dc2626; text-decoration: none; font-size: 12px; font-weight: 600; }
    </style>
</head>
<body>

<div class="pay-card">
    <h2><i class="fa-solid fa-qrcode" style="color: var(--accent);"></i> Pembayaran QRIS DANA</h2>
    
    <div class="info-tagihan">
        <p><b>Judul Buku:</b> <?= htmlspecialchars($data_buku['judul'], ENT_QUOTES, 'UTF-8'); ?></p>
        <p><b>Penulis:</b> <?= htmlspecialchars($data_buku['penulis'], ENT_QUOTES, 'UTF-8'); ?></p>
        <p><b>Durasi Pinjam:</b> 1 Minggu</p>
    </div>

    <p style="font-size: 12px; color: var(--text-muted); margin-bottom: 4px;">Total Biaya Sewa:</p>
    <div class="total-harga">Rp <?= number_format($data_buku['harga'], 0, ',', '.'); ?></div>

    <div class="qris-box">
        <img src="https://api.qrserver.com/v1/create-qr-code/?size=180x180&data=DANA-ACCOUNT-SOFYAN-LIBRARY-PAYMENT" alt="QRIS DANA">
        <p style="font-size: 10px; color: var(--text-muted); margin-top: 6px;">Scan dengan aplikasi DANA / m-Banking</p>
    </div>

    <form action="proses_pinjam.php" method="POST">
        <input type="hidden" name="id_buku" value="<?= (int)$data_buku['id']; ?>">
        <input type="hidden" name="sudah_bayar" value="true">
        <button type="submit" class="btn-selesai"><i class="fa-solid fa-circle-check"></i> Saya Sudah Membayar</button>
    </form>
    
    <a href="index.php" class="btn-batal">Batalkan Peminjaman</a>
</div>
</body>
</html>