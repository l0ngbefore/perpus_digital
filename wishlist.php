<?php
session_start();
if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit;
}
include 'koneksi.php';
$username_aktif = $_SESSION['user'];

$stmt = mysqli_prepare($conn, "SELECT buku.* FROM wishlist JOIN buku ON wishlist.id_buku = buku.id WHERE wishlist.username = ?");
mysqli_stmt_bind_param($stmt, "s", $username_aktif);
mysqli_stmt_execute($stmt);
$query = mysqli_stmt_get_result($stmt);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Wishlist Buku - Sofyan's Library</title>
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

        .container { max-width: 1240px; margin: 40px auto; padding: 0 20px; }
        .card-wrap { background: var(--surface); padding: 30px; border-radius: var(--radius-lg); border: 1px solid var(--border); box-shadow: 0 4px 12px rgba(0,0,0,0.02); }
        .card-wrap h2 { font-family: 'Merriweather', serif; font-size: 18px; font-weight: 700; margin-bottom: 24px; padding-bottom: 12px; border-bottom: 1px solid var(--border); color: var(--primary); }
        
        .grid-buku { display: grid; grid-template-columns: repeat(auto-fill, minmax(210px, 1fr)); gap: 24px; }
        .card-buku { background: var(--surface); border-radius: var(--radius-lg); border: 1px solid var(--border); overflow: hidden; display: flex; flex-direction: column; justify-content: space-between; transition: 0.2s; }
        .card-buku:hover { transform: translateY(-4px); box-shadow: 0 12px 25px -10px rgba(0,0,0,0.08); }
        .card-buku img { width: 100%; height: 240px; object-fit: cover; }
        .card-body { padding: 16px; }
        .card-body h3 { font-family: 'Merriweather', serif; font-size: 14px; font-weight: 700; margin-bottom: 6px; color: var(--primary); }
        .card-body p { font-size: 12px; color: var(--text-muted); margin-bottom: 10px; }
        .badge { background: #f5f3ef; color: var(--accent); padding: 3px 10px; font-size: 10px; font-weight: 700; border-radius: 20px; display: inline-block; }
        .card-footer { padding: 14px 16px; background: #fafaf9; border-top: 1px solid var(--border); display: flex; justify-content: space-between; align-items: center; }
        .stok { font-size: 11px; color: var(--text-muted); }
        .btn-action { background: var(--primary); color: white; padding: 7px 14px; border-radius: var(--radius-sm); font-size: 12px; font-weight: 600; text-decoration: none; transition: 0.2s; }
        .btn-action:hover { background: var(--accent); }
        .empty-state { text-align: center; padding: 50px; color: var(--text-muted); font-size: 13px; grid-column: 1 / -1; }
    </style>
</head>
<body>

<header>
    <a href="index.php" class="nav-brand"><i class="fa-solid fa-book-open-reader"></i> Sofyan's Library</a>
    <div class="nav-links">
        <a href="index.php">Eksplorasi</a>
        <a href="buku_dipinjam.php">Koleksi Saya</a>
        <a href="wishlist.php" class="active">Wishlist</a>
        <a href="riwayat.php">Riwayat</a>
    </div>
</header>

<div class="container">
    <div class="card-wrap">
        <h2><i class="fa-solid fa-heart" style="color: #dc2626;"></i> Daftar Buku Favorit (Wishlist)</h2>
        <div class="grid-buku">
            <?php if (mysqli_num_rows($query) > 0): ?>
                <?php while($row = mysqli_fetch_assoc($query)): ?>
                    <div class="card-buku">
                        <div>
                            <img src="<?= htmlspecialchars($row['gambar'], ENT_QUOTES, 'UTF-8'); ?>" alt="Sampul Buku">
                            <div class="card-body">
                                <h3><?= htmlspecialchars($row['judul'], ENT_QUOTES, 'UTF-8'); ?></h3>
                                <p><?= htmlspecialchars($row['penulis'], ENT_QUOTES, 'UTF-8'); ?></p>
                                <span class="badge"><?= htmlspecialchars($row['kategori'], ENT_QUOTES, 'UTF-8'); ?></span>
                            </div>
                        </div>
                        <div class="card-footer">
                            <span class="stok">Stok: <b><?= (int)$row['stok']; ?></b></span>
                            <a href="index.php" class="btn-action">Cari di Beranda</a>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="empty-state">Belum ada buku di dalam wishlist Anda. Klik ikon hati pada buku di beranda untuk menambahkannya!</div>
            <?php endif; ?>
        </div>
    </div>
</div>
</body>
</html>