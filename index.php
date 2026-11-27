<?php
session_start();
include 'koneksi.php';

$is_logged_in = isset($_SESSION['user']);$username_aktif = $is_logged_in ? $_SESSION['user'] : '';

if ($is_logged_in) {
    $stmt_user = mysqli_prepare($conn, "SELECT nama_lengkap, foto, role FROM users WHERE username = ?");
    mysqli_stmt_bind_param($stmt_user, "s", $username_aktif);
    mysqli_stmt_execute($stmt_user);
    $res_user = mysqli_stmt_get_result($stmt_user);
    if ($data_user = mysqli_fetch_assoc($res_user)) {
        $_SESSION['nama'] =$data_user['nama_lengkap'];
        $_SESSION['foto'] =$data_user['foto'];
        $_SESSION['role'] =$data_user['role'];
    }
    mysqli_stmt_close($stmt_user);
}

$q_kategori = mysqli_query($conn, "SELECT DISTINCT kategori FROM buku");

$search = trim($_GET['cari'] ?? '');
$kategori_pilih = trim($_GET['kategori'] ?? '');

// Diperbarui dengan ORDER BY id DESC agar buku terbaru tampil di urutan teratas
if (!empty($search) && !empty($kategori_pilih)) {$sql = "SELECT * FROM buku WHERE (judul LIKE ? OR penulis LIKE ?) AND kategori = ? ORDER BY id DESC LIMIT 12";
    $stmt_buku = mysqli_prepare($conn,$sql);
    $param_search = "\%$search%";
    mysqli_stmt_bind_param($stmt_buku, "sss", $param_search, $param_search,$kategori_pilih);
} elseif (!empty($search)) {$sql = "SELECT * FROM buku WHERE (judul LIKE ? OR penulis LIKE ?) ORDER BY id DESC LIMIT 12";
    $stmt_buku = mysqli_prepare($conn,$sql);
    $param_search = "\%$search%";
    mysqli_stmt_bind_param($stmt_buku, "ss", $param_search,$param_search);
} elseif (!empty($kategori_pilih)) {$sql = "SELECT * FROM buku WHERE kategori = ? ORDER BY id DESC LIMIT 12";
    $stmt_buku = mysqli_prepare($conn,$sql);
    mysqli_stmt_bind_param($stmt_buku, "s", $kategori_pilih);
} else {
    $sql = "SELECT * FROM buku ORDER BY id DESC LIMIT 12";
    $stmt_buku = mysqli_prepare($conn,$sql);
}

mysqli_stmt_execute($stmt_buku);
$query = mysqli_stmt_get_result($stmt_buku);

$wishlist_ids = [];
if ($is_logged_in) {
    $stmt_fav = mysqli_prepare($conn, "SELECT id_buku FROM wishlist WHERE username = ?");
    mysqli_stmt_bind_param($stmt_fav, "s", $username_aktif);
    mysqli_stmt_execute($stmt_fav);
    $res_fav = mysqli_stmt_get_result($stmt_fav);
    while ($f = mysqli_fetch_assoc($res_fav)) {
        $wishlist_ids[] =$f['id_buku'];
    }
    mysqli_stmt_close($stmt_fav);
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sofyan's Library - Editorial Space</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700&family=Merriweather:ital,wght@0,400;0,700;1,400&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --bg-page: #fbf9f5;
            --surface: #ffffff;
            --primary: #2d231e;
            --accent: #b45309;
            --accent-hover: #92400e;
            --text-main: #1c1917;
            --text-muted: #78716c;
            --border: #e7e5e4;
            --radius-lg: 16px;
            --radius-sm: 8px;
        }

        * { box-sizing: border-box; margin: 0; padding: 0; font-family: 'Plus Jakarta Sans', sans-serif; }
        body { background: var(--bg-page); color: var(--text-main); min-height: 100vh; }

        header { 
            background: rgba(251, 249, 245, 0.9); backdrop-filter: blur(12px);
            position: sticky; top: 0; z-index: 100;
            padding: 16px 6%; display: flex; justify-content: space-between; align-items: center;
            border-bottom: 1px solid var(--border);
        }
        .nav-brand { 
            font-family: 'Merriweather', serif; font-weight: 700; font-size: 20px; 
            color: var(--primary); text-decoration: none; display: flex; align-items: center; gap: 10px; 
        }
        .nav-brand i { color: var(--accent); }
        
        .nav-links { display: flex; gap: 24px; align-items: center; }
        .nav-links a { color: var(--text-muted); text-decoration: none; font-size: 13px; font-weight: 600; text-transform: uppercase; letter-spacing: 0.5px; transition: 0.2s; }
        .nav-links a:hover, .nav-links a.active { color: var(--accent); }

        .profile-dropdown { position: relative; display: inline-block; }
        .profile-btn {
            display: flex; align-items: center; gap: 10px; cursor: pointer;
            background: var(--surface); padding: 4px 14px 4px 4px; border-radius: 40px;
            border: 1px solid var(--border); transition: 0.2s;
        }
        .profile-btn img { width: 34px; height: 34px; border-radius: 50%; object-fit: cover; }
        .profile-btn span { font-size: 13px; font-weight: 600; color: var(--primary); }

        .dropdown-menu {
            display: none; position: absolute; right: 0; top: 48px;
            background: var(--surface); width: 210px; box-shadow: 0 15px 30px -5px rgba(0,0,0,0.08);
            border-radius: var(--radius-sm); border: 1px solid var(--border); overflow: hidden; z-index: 101;
        }
        .dropdown-menu.show { display: block; }
        .dropdown-menu a {
            display: flex; align-items: center; gap: 10px; padding: 11px 18px;
            color: var(--text-main); text-decoration: none; font-size: 13px; font-weight: 500; transition: 0.2s;
        }
        .dropdown-menu a:hover { background: #f5f3ef; color: var(--accent); }
        .dropdown-menu a.logout { color: #dc2626; border-top: 1px solid var(--border); }

        .btn-login {
            background: var(--primary); color: white; padding: 9px 20px; border-radius: 30px;
            text-decoration: none; font-size: 13px; font-weight: 600; transition: 0.2s;
        }
        .btn-login:hover { background: var(--accent); }

        .hero-banner {
            max-width: 1240px; margin: 30px auto 0; padding: 0 20px;
        }
        .hero-card {
            background: linear-gradient(135deg, #2d231e 0%, #44352e 100%);
            color: #fbf9f5; border-radius: var(--radius-lg); padding: 40px 50px;
            display: flex; justify-content: space-between; align-items: center;
            box-shadow: 0 20px 40px -15px rgba(45, 35, 30, 0.3);
            position: relative; overflow: hidden;
        }
        .hero-card::after {
            content: '\f02d'; font-family: 'Font Awesome 6 Free'; font-weight: 900;
            position: absolute; right: -20px; bottom: -40px; font-size: 180px; color: rgba(255,255,255,0.03);
            pointer-events: none;
        }
        .hero-text h1 { font-family: 'Merriweather', serif; font-size: 28px; margin-bottom: 10px; font-weight: 700; }
        .hero-text p { font-size: 14px; color: #d6d3d1; max-width: 550px; line-height: 1.6; }

        .container { max-width: 1240px; margin: 30px auto 50px; padding: 0 20px; display: flex; gap: 35px; }

        .sidebar { width: 260px; background: var(--surface); padding: 24px; border-radius: var(--radius-lg); border: 1px solid var(--border); height: fit-content; }
        .sidebar h3 { font-family: 'Merriweather', serif; font-size: 15px; font-weight: 700; margin-bottom: 16px; color: var(--primary); }
        .kategori-list { list-style: none; display: flex; flex-direction: column; gap: 6px; }
        .kategori-list a {
            display: block; padding: 9px 14px; color: var(--text-muted); text-decoration: none;
            border-radius: var(--radius-sm); font-size: 13px; font-weight: 500; transition: 0.2s;
        }
        .kategori-list a:hover, .kategori-list a.active-kat { background: #f5f3ef; color: var(--accent); font-weight: 600; }

        .main-content { flex: 1; }
        .search-box { display: flex; gap: 12px; margin-bottom: 30px; }
        .search-box input {
            flex: 1; padding: 12px 20px; border: 1px solid var(--border); border-radius: 30px;
            outline: none; font-size: 14px; background: var(--surface); transition: 0.2s; color: var(--text-main);
        }
        .search-box input:focus { border-color: var(--accent); box-shadow: 0 0 0 3px rgba(180, 83, 9, 0.1); }
        .search-box button {
            background: var(--accent); color: white; border: none; padding: 0 24px;
            border-radius: 30px; cursor: pointer; transition: 0.2s; font-weight: 600;
        }
        .search-box button:hover { background: var(--accent-hover); }

        .grid-buku { display: grid; grid-template-columns: repeat(auto-fill, minmax(210px, 1fr)); gap: 24px; }
        .card-buku {
            background: var(--surface); border-radius: var(--radius-lg); border: 1px solid var(--border);
            overflow: hidden; display: flex; flex-direction: column; justify-content: space-between;
            transition: all 0.3s ease; position: relative; box-shadow: 0 4px 12px rgba(0,0,0,0.02);
        }
        .card-buku:hover { transform: translateY(-6px); box-shadow: 0 16px 30px -10px rgba(0,0,0,0.08); border-color: #d6d3d1; }
        
        .btn-wishlist {
            position: absolute; top: 12px; right: 12px; background: rgba(255,255,255,0.9);
            border: none; width: 34px; height: 34px; border-radius: 50%; display: flex;
            align-items: center; justify-content: center; cursor: pointer; z-index: 5;
            box-shadow: 0 4px 10px rgba(0,0,0,0.1); transition: 0.2s;
        }
        .btn-wishlist:hover { transform: scale(1.1); }
        .btn-wishlist i { color: #a8a29e; font-size: 15px; }
        .btn-wishlist.active i { color: #dc2626; }

        .card-buku img { width: 100%; height: 240px; object-fit: cover; }
        .card-body { padding: 16px; }
        .card-body h3 { font-family: 'Merriweather', serif; font-size: 14px; font-weight: 700; margin-bottom: 6px; color: var(--primary); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .card-body p { font-size: 12px; color: var(--text-muted); margin-bottom: 10px; }
        .badge { background: #f5f3ef; color: var(--accent); padding: 3px 10px; font-size: 10px; font-weight: 700; border-radius: 20px; display: inline-block; text-transform: uppercase; letter-spacing: 0.5px; }

        .card-footer { padding: 14px 16px; background: #fafaf9; border-top: 1px solid var(--border); display: flex; justify-content: space-between; align-items: center; }
        .price-info span { font-size: 11px; color: var(--text-muted); display: block; }
        .price-info b { font-size: 13px; color: #047857; font-weight: 700; }
        
        .btn-action {
            background: var(--primary); color: white; border: none; padding: 7px 14px;
            border-radius: var(--radius-sm); font-size: 12px; font-weight: 600; cursor: pointer; text-decoration: none; transition: 0.2s;
        }
        .btn-action:hover { background: var(--accent); }
        .btn-action.habis { background: #d6d3d1; color: #78716c; pointer-events: none; }

        .modal { display: none; position: fixed; inset: 0; background: rgba(28, 25, 23, 0.6); backdrop-filter: blur(6px); z-index: 200; justify-content: center; align-items: center; }
        .modal-content { background: var(--surface); padding: 35px; border-radius: var(--radius-lg); width: 420px; box-shadow: 0 25px 50px -12px rgba(0,0,0,0.25); text-align: center; border: 1px solid var(--border); }
        .modal-content h3 { font-family: 'Merriweather', serif; font-size: 18px; margin-bottom: 12px; color: var(--primary); }
        .modal-content p { font-size: 13px; color: var(--text-muted); margin-bottom: 20px; line-height: 1.6; }
        .modal-content input { width: 100%; padding: 12px 16px; border: 1px solid var(--border); border-radius: var(--radius-sm); margin-bottom: 20px; outline: none; font-size: 14px; background: #fbf9f5; }
        .modal-content input:focus { border-color: var(--accent); box-shadow: 0 0 0 3px rgba(180, 83, 9, 0.1); }
        .modal-btns { display: flex; gap: 10px; }
        .modal-btns button { flex: 1; padding: 11px; border: none; border-radius: var(--radius-sm); font-weight: 600; cursor: pointer; font-size: 13px; transition: 0.2s; }
        .btn-cancel { background: #e7e5e4; color: var(--text-main); }
        .btn-cancel:hover { background: #d6d3d1; }
        .btn-confirm { background: var(--accent); color: white; }
        .btn-confirm:hover { background: var(--accent-hover); }
    </style>
</head>
<body>

<header>
    <a href="index.php" class="nav-brand"><i class="fa-solid fa-book-open-reader"></i> Sofyan's Library</a>
    <div class="nav-links">
        <a href="index.php" class="active">Eksplorasi</a>
        <?php if ($is_logged_in): ?>
            <a href="buku_dipinjam.php">Koleksi Saya</a>
            <a href="wishlist.php">Wishlist</a>
            <a href="riwayat.php">Riwayat</a>
        <?php endif; ?>
    </div>

    <div>
        <?php if ($is_logged_in): ?>
            <div class="profile-dropdown">
                <div class="profile-btn" onclick="toggleDropdown(event)">
                    <img src="<?= htmlspecialchars($_SESSION['foto'] ?? 'uploads/default.png', ENT_QUOTES, 'UTF-8'); ?>" alt="Profil">
                    <span><?= htmlspecialchars($_SESSION['nama'] ?? '', ENT_QUOTES, 'UTF-8'); ?></span>
                    <i class="fa-solid fa-chevron-down" style="font-size: 10px; color: var(--text-muted);"></i>
                </div>
                <div id="profileDropdown" class="dropdown-menu">
                    <?php if (isset($_SESSION['role']) && in_array($_SESSION['role'], ['admin', 'super_admin'])): ?>
                        <a href="admin_dashboard.php" style="color: var(--accent);"><i class="fa-solid fa-gauge"></i> Panel Admin</a>
                    <?php endif; ?>
                    <a href="profil.php"><i class="fa-solid fa-user-pen"></i> Edit Profil</a>
                    <a href="ubah_password.php"><i class="fa-solid fa-key"></i> Ubah Password</a>
                    <a href="login.php?logout=true" class="logout"><i class="fa-solid fa-right-from-bracket"></i> Keluar</a>
                </div>
            </div>
        <?php else: ?>
            <a href="login.php" class="btn-login">Masuk / Daftar</a>
        <?php endif; ?>
    </div>
</header>

<div class="hero-banner">
    <div class="hero-card">
        <div class="hero-text">
            <h1>Jelajahi Dunia Lewat Literasi Pilihan</h1>
            <p>Temukan buku-buku berkualitas tinggi untuk memperluas wawasan Anda. Pinjam dengan mudah, aman, dan cepat secara digital.</p>
        </div>
    </div>
</div>

<div class="container">
    <div class="sidebar">
        <h3>Kategori Literasi</h3>
        <ul class="kategori-list">
            <li><a href="index.php" class="<?= empty($kategori_pilih) ? 'active-kat' : ''; ?>">Semua Kategori</a></li>
            <?php while($kat = mysqli_fetch_assoc($q_kategori)): ?>
                <li>
                    <a href="index.php?kategori=<?= urlencode($kat['kategori']); ?>" class="<?= $kategori_pilih ==$kat['kategori'] ? 'active-kat' : ''; ?>">
                        <?= htmlspecialchars($kat['kategori'], ENT_QUOTES, 'UTF-8'); ?>
                    </a>
                </li>
            <?php endwhile; ?>
        </ul>
    </div>

    <div class="main-content">
        <div class="search-box">
            <form action="" method="GET" style="display: flex; width: 100%; gap: 12px;">
                <?php if(!empty($kategori_pilih)): ?><input type="hidden" name="kategori" value="<?= htmlspecialchars($kategori_pilih, ENT_QUOTES, 'UTF-8'); ?>"><?php endif; ?>
                <input type="text" name="cari" placeholder="Cari berdasarkan judul atau penulis buku..." value="<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8'); ?>">
                <button type="submit"><i class="fa-solid fa-search"></i> Cari</button>
            </form>
        </div>

        <div class="grid-buku">
            <?php if (mysqli_num_rows($query) > 0): ?>
                <?php while($row = mysqli_fetch_assoc($query)): ?>
                    <?php $is_fav = in_array($row['id'],$wishlist_ids); ?>
                    <div class="card-buku">
                        <?php if ($is_logged_in): ?>
                            <button class="btn-wishlist <?= $is_fav ? 'active' : ''; ?>" onclick="toggleWishlist(<?= (int)$row['id']; ?>, this)" title="Wishlist">
                                <i class="fa-solid fa-heart"></i>
                            </button>
                        <?php endif; ?>
                        <div>
                            <img src="<?= htmlspecialchars($row['gambar'], ENT_QUOTES, 'UTF-8'); ?>" alt="Sampul" loading="lazy">
                            <div class="card-body">
                                <h3><?= htmlspecialchars($row['judul'], ENT_QUOTES, 'UTF-8'); ?></h3>
                                <p><?= htmlspecialchars($row['penulis'], ENT_QUOTES, 'UTF-8'); ?></p>
                                <span class="badge"><?= htmlspecialchars($row['kategori'], ENT_QUOTES, 'UTF-8'); ?></span>
                            </div>
                        </div>
                        <div class="card-footer">
                            <div class="price-info">
                                <span>Stok: <?= (int)$row['stok']; ?></span>
                                <b>Rp <?= number_format($row['harga'], 0, ',', '.'); ?></b>
                            </div>
                            <?php if ($is_logged_in): ?>
                                <?php if ($row['stok'] > 0): ?>
                                    <button class="btn-action" onclick="bukaModalPinjam(<?= (int)$row['id']; ?>, '<?= htmlspecialchars(addslashes($row['judul']), ENT_QUOTES, 'UTF-8'); ?>', <?= (int)$row['harga']; ?>)">Pinjam</button>
                                <?php else: ?>
                                    <span class="btn-action habis">Habis</span>
                                <?php endif; ?>
                            <?php else: ?>
                                <a href="login.php" class="btn-action">Masuk</a>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div style="grid-column: 1/-1; text-align: center; padding: 60px; color: var(--text-muted);">
                    <i class="fa-solid fa-book-tanakh" style="font-size: 40px; margin-bottom: 12px; opacity: 0.4;"></i>
                    <p>Maaf, buku yang Anda cari tidak ditemukan.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php if ($is_logged_in): ?>
<div id="modalPinjam" class="modal">
    <div class="modal-content">
        <h3>Konfirmasi Peminjaman</h3>
        <p id="teksKonfirmasi">Masukkan password akun Anda untuk melanjutkan proses peminjaman buku.</p>
        <form action="pembayaran.php" method="POST">
            <input type="hidden" name="id_buku" id="idBukuInput">
            <input type="password" name="password_konfirmasi" placeholder="Password Akun Anda" required>
            <div class="modal-btns">
                <button type="button" class="btn-cancel" onclick="tutupModalPinjam()">Batal</button>
                <button type="submit" class="btn-confirm">Lanjut Bayar</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<script>
    function toggleDropdown(event) {
        event.stopPropagation();
        document.getElementById("profileDropdown").classList.toggle("show");
    }
    window.onclick = function() {
        var dropdown = document.getElementById("profileDropdown");
        if(dropdown) dropdown.classList.remove('show');
    }
    function bukaModalPinjam(id, judul, harga) {
        document.getElementById('idBukuInput').value = id;
        document.getElementById('teksKonfirmasi').innerHTML = `Anda akan meminjam buku <b>"${judul}"</b>.<br>Biaya Sewa: <b>Rp ${harga.toLocaleString('id-ID')}</b><br><br>Konfirmasi dengan memasukkan password:`;
        document.getElementById('modalPinjam').style.display = 'flex';
    }
    function tutupModalPinjam() {
        document.getElementById('modalPinjam').style.display = 'none';
    }
    function toggleWishlist(idBuku, btn) {
        fetch('proses_wishlist.php?id=' + idBuku)
        .then(res => res.json())
        .then(data => {
            if(data.status === 'added') btn.classList.add('active');
            else if(data.status === 'removed') btn.classList.remove('active');
        });
    }
</script>
</body>
</html>