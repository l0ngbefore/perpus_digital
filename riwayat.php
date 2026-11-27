<?php
session_start();
if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit;
}
include 'koneksi.php';
$username_aktif = $_SESSION['user'];

$stmt = mysqli_prepare($conn, "SELECT * FROM riwayat_pinjam WHERE username = ? ORDER BY tanggal_pinjam DESC");
mysqli_stmt_bind_param($stmt, "s", $username_aktif);
mysqli_stmt_execute($stmt);
$query_riwayat = mysqli_stmt_get_result($stmt);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Riwayat Pinjam - Sofyan's Library</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700&family=Merriweather:wght@400;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --bg-page: #fbf9f5; --surface: #ffffff; --primary: #2d231e; --accent: #b45309;
            --text-main: #1c1917; --text-muted: #78716c; --border: #e7e5e4; --radius-lg: 16px; --radius-sm: 8px;
        }
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: 'Plus Jakarta Sans', sans-serif; }
        body { background: var(--bg-page); color: var(--text-main); min-height: 100vh; }
        
        header { 
            background: rgba(251, 249, 245, 0.9); backdrop-filter: blur(12px);
            position: sticky; top: 0; z-index: 100; padding: 16px 6%; display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid var(--border);
        }
        .nav-brand { font-family: 'Merriweather', serif; font-weight: 700; font-size: 20px; color: var(--primary); text-decoration: none; display: flex; align-items: center; gap: 10px; }
        .nav-brand i { color: var(--accent); }
        .nav-links { display: flex; gap: 24px; align-items: center; }
        .nav-links a { color: var(--text-muted); text-decoration: none; font-size: 13px; font-weight: 600; text-transform: uppercase; letter-spacing: 0.5px; transition: 0.2s; }
        .nav-links a:hover, .nav-links a.active { color: var(--accent); }

        .container { max-width: 1000px; margin: 40px auto; padding: 0 20px; }
        .card-table { background: var(--surface); padding: 30px; border-radius: var(--radius-lg); border: 1px solid var(--border); box-shadow: 0 4px 12px rgba(0,0,0,0.02); }
        .card-table h2 { font-family: 'Merriweather', serif; font-size: 18px; font-weight: 700; margin-bottom: 24px; padding-bottom: 12px; border-bottom: 1px solid var(--border); color: var(--primary); }
        
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 14px 16px; text-align: left; font-size: 13px; border-bottom: 1px solid var(--border); }
        th { background: #fafaf9; color: var(--primary); font-family: 'Merriweather', serif; font-weight: 700; }
        .badge-status { padding: 4px 10px; border-radius: 20px; font-size: 11px; font-weight: 700; display: inline-block; text-transform: uppercase; }
        .status-aktif { background: #ecfdf5; color: #047857; }
        .status-terlambat { background: #fef2f2; color: #dc2626; }
        .empty-state { text-align: center; padding: 40px; color: var(--text-muted); font-size: 13px; }
    </style>
</head>
<body>

<header>
    <a href="index.php" class="nav-brand"><i class="fa-solid fa-book-open-reader"></i> Sofyan's Library</a>
    <div class="nav-links">
        <a href="index.php">Eksplorasi</a>
        <a href="buku_dipinjam.php">Koleksi Saya</a>
        <a href="wishlist.php">Wishlist</a>
        <a href="riwayat.php" class="active">Riwayat</a>
    </div>
</header>

<div class="container">
    <div class="card-table">
        <h2><i class="fa-solid fa-clock-rotate-left" style="color: var(--accent);"></i> Riwayat & Tenggat Peminjaman Buku</h2>
        <table>
            <thead>
                <tr>
                    <th>No</th>
                    <th>Judul Buku</th>
                    <th>Tanggal Pinjam</th>
                    <th>Tenggat Pengembalian</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php if (mysqli_num_rows($query_riwayat) > 0): ?>
                    <?php $no = 1; while($r = mysqli_fetch_assoc($query_riwayat)): ?>
                        <?php 
                            $sekarang = date('Y-m-d H:i:s');
                            $terlambat = ($sekarang > $r['tenggat_kembali']);
                        ?>
                        <tr>
                            <td><?= $no++; ?></td>
                            <td><b><?= htmlspecialchars($r['judul_buku'], ENT_QUOTES, 'UTF-8'); ?></b></td>
                            <td><?= htmlspecialchars($r['tanggal_pinjam'], ENT_QUOTES, 'UTF-8'); ?></td>
                            <td><?= htmlspecialchars($r['tenggat_kembali'], ENT_QUOTES, 'UTF-8'); ?></td>
                            <td>
                                <?php if ($terlambat): ?>
                                    <span class="badge-status status-terlambat">Habis</span>
                                <?php else: ?>
                                    <span class="badge-status status-aktif">Aktif</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr><td colspan="5" class="empty-state">Belum ada riwayat peminjaman buku.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
</body>
</html>