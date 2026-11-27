<?php
session_start();
if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit;
}
include 'koneksi.php';
$username_aktif = $_SESSION['user'];

$stmt = mysqli_prepare($conn, "
    SELECT r.*, b.gambar, b.id as id_buku_asli 
    FROM riwayat_pinjam r 
    JOIN buku b ON r.judul_buku = b.judul 
    WHERE r.username = ? 
    ORDER BY r.tanggal_pinjam DESC
");
mysqli_stmt_bind_param($stmt, "s", $username_aktif);
mysqli_stmt_execute($stmt);
$query_pinjam = mysqli_stmt_get_result($stmt);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Koleksi Saya - Sofyan's Library</title>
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
        .card-section { background: var(--surface); padding: 30px; border-radius: var(--radius-lg); border: 1px solid var(--border); box-shadow: 0 4px 12px rgba(0,0,0,0.02); }
        .card-section h2 { font-family: 'Merriweather', serif; font-size: 18px; font-weight: 700; margin-bottom: 24px; padding-bottom: 12px; border-bottom: 1px solid var(--border); color: var(--primary); }
        
        .grid-buku-pinjam { display: grid; grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); gap: 20px; }
        .card-pinjam-item { background: var(--surface); border: 1px solid var(--border); border-radius: var(--radius-lg); overflow: hidden; display: flex; flex-direction: column; justify-content: space-between; transition: 0.2s; }
        .card-pinjam-item:hover { border-color: #d6d3d1; }
        .card-pinjam-body { padding: 16px; display: flex; gap: 16px; align-items: center; }
        .card-pinjam-body img { width: 75px; height: 105px; object-fit: cover; border-radius: var(--radius-sm); border: 1px solid var(--border); }
        .info-detail h4 { font-family: 'Merriweather', serif; font-size: 13px; font-weight: 700; color: var(--primary); margin-bottom: 6px; }
        .info-detail p { font-size: 11px; color: var(--text-muted); margin-bottom: 3px; }
        
        .card-pinjam-footer { padding: 12px 16px; background: #fafaf9; border-top: 1px solid var(--border); display: flex; justify-content: space-between; align-items: center; }
        .btn-baca { background: var(--accent); color: white; padding: 7px 14px; border-radius: var(--radius-sm); text-decoration: none; font-size: 12px; font-weight: 600; transition: 0.2s; }
        .btn-baca:hover { background: #92400e; }
        .btn-baca.disabled { background: #e7e5e4; color: #a8a29e; pointer-events: none; }

        .status-badge { font-size: 10px; padding: 3px 8px; border-radius: 20px; font-weight: 700; display: inline-block; margin-top: 6px; text-transform: uppercase; }
        .status-aktif { background: #ecfdf5; color: #047857; }
        .status-habis { background: #fef2f2; color: #dc2626; }
        .empty-state { text-align: center; padding: 50px; color: var(--text-muted); font-size: 13px; grid-column: 1/-1; }
    </style>
</head>
<body>

<header>
    <a href="index.php" class="nav-brand"><i class="fa-solid fa-book-open-reader"></i> Sofyan's Library</a>
    <div class="nav-links">
        <a href="index.php">Eksplorasi</a>
        <a href="buku_dipinjam.php" class="active">Koleksi Saya</a>
        <a href="wishlist.php">Wishlist</a>
        <a href="riwayat.php">Riwayat</a>
    </div>
</header>

<div class="container">
    <div class="card-section">
        <h2><i class="fa-solid fa-book-reader" style="color: var(--accent);"></i> Buku yang Sedang Dipinjam & Dibaca</h2>
        <div class="grid-buku-pinjam">
            <?php if (mysqli_num_rows($query_pinjam) > 0): ?>
                <?php while($row = mysqli_fetch_assoc($query_pinjam)): ?>
                    <?php 
                        $sekarang = date('Y-m-d H:i:s');
                        $terlambat = ($sekarang > $row['tenggat_kembali']);
                    ?>
                    <div class="card-pinjam-item">
                        <div class="card-pinjam-body">
                            <img src="<?= htmlspecialchars($row['gambar'], ENT_QUOTES, 'UTF-8'); ?>" alt="Sampul">
                            <div class="info-detail">
                                <h4><?= htmlspecialchars($row['judul_buku'], ENT_QUOTES, 'UTF-8'); ?></h4>
                                <p><b>Pinjam:</b> <?= htmlspecialchars($row['tanggal_pinjam'], ENT_QUOTES, 'UTF-8'); ?></p>
                                <p><b>Tenggat:</b> <?= htmlspecialchars($row['tenggat_kembali'], ENT_QUOTES, 'UTF-8'); ?></p>
                                <?php if ($terlambat): ?>
                                    <span class="status-badge status-habis">Masa Peminjaman Habis</span>
                                <?php else: ?>
                                    <span class="status-badge status-aktif">Aktif</span>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="card-pinjam-footer">
                            <span style="font-size: 11px; color: var(--text-muted);">Akses E-Reader:</span>
                            <?php if (!$terlambat): ?>
                                <a href="baca_buku.php?id=<?= (int)$row['id_buku_asli']; ?>" class="btn-baca">Baca Buku</a>
                            <?php else: ?>
                                <a href="#" class="btn-baca disabled">Ditutup</a>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="empty-state">Anda belum meminjam buku apapun saat ini.</div>
            <?php endif; ?>
        </div>
    </div>
</div>
</body>
</html>