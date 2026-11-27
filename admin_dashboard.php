<?php
session_start();
include 'admin_auth.php';
include 'koneksi.php';
include 'logger.php';

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Fungsi untuk memverifikasi token saat form dikirim (POST)
function verifikasi_csrf() {
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        die("Peringatan Keamanan: Invalid CSRF Token Terdeteksi!");
    }
}

$pesan = "";
$tipe = "";
$is_super_admin = (isset($_SESSION['role']) && $_SESSION['role'] === 'super_admin');

// Logika Tambah Buku dengan Upload File Sampul
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['tambah_buku'])) {
    verifikasi_csrf();
    $judul = trim($_POST['judul'] ?? '');
    $penulis = trim($_POST['penulis'] ?? '');
    $kategori = trim($_POST['kategori'] ?? '');
    $harga = intval($_POST['harga'] ?? 0);
    $stok = intval($_POST['stok'] ?? 0);
    $isi_buku = trim($_POST['isi_buku'] ?? '');

    if (isset($_FILES['gambar_sampul']) && $_FILES['gambar_sampul']['error'] === UPLOAD_ERR_OK) {
        $file_tmp = $_FILES['gambar_sampul']['tmp_name'];
        $nama_file = $_FILES['gambar_sampul']['name'];
        $ukuran_file = $_FILES['gambar_sampul']['size'];
        $ekstensi = strtolower(pathinfo($nama_file, PATHINFO_EXTENSION));

        if ($ukuran_file > 2 * 1024 * 1024) {
            $pesan = "Ukuran file sampul terlalu besar! Maksimal 2MB.";
            $tipe = "danger";
        } else {
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mime_type = finfo_file($finfo, $file_tmp);
            finfo_close($finfo);

            $mime_valid = ['image/jpeg', 'image/png', 'image/webp'];
            $ekstensi_valid = ['jpg', 'jpeg', 'png', 'webp'];

            if (in_array($ekstensi, $ekstensi_valid) && in_array($mime_type, $mime_valid)) {
                if (!is_dir('uploads')) {
                    mkdir('uploads', 0755, true);
                }

                $nama_file_baru = 'buku_' . bin2hex(random_bytes(12)) . '.' . $ekstensi;
                $direktori_tujuan = 'uploads/' . $nama_file_baru;

                if (move_uploaded_file($file_tmp, $direktori_tujuan)) {
                    $stmt = mysqli_prepare($conn, "INSERT INTO buku (judul, penulis, kategori, harga, stok, gambar, isi_buku) VALUES (?, ?, ?, ?, ?, ?, ?)");
                    mysqli_stmt_bind_param($stmt, "sssiiss", $judul, $penulis, $kategori, $harga, $stok, $direktori_tujuan, $isi_buku);
                    
                    if (mysqli_stmt_execute($stmt)) {
                        $pesan = "Buku berhasil ditambahkan dengan sampul baru!";
                        $tipe = "success";
                        catat_log($conn, $_SESSION['user'], "Menambahkan buku baru: " . $judul);
                    } else {
                        $pesan = "Gagal menyimpan ke database.";
                        $tipe = "danger";
                    }
                    mysqli_stmt_close($stmt);
                } else {
                    $pesan = "Gagal mengunggah file sampul buku.";
                    $tipe = "danger";
                }
            } else {
                $pesan = "Format file tidak valid! Gunakan JPG, PNG, atau WEBP asli.";
                $tipe = "danger";
            }
        }
    } else {
        $pesan = "Silakan pilih file gambar sampul buku!";
        $tipe = "danger";
    }
}

// Logika Validasi & Generate Token oleh Super Admin (Berlaku 5 Menit)
if ($is_super_admin && $_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['validasi_dan_generate_token'])) {
    verifikasi_csrf();
    $req_id = intval($_POST['req_id'] ?? 0);
    $target_username = trim($_POST['target_username'] ?? '');

    if ($req_id > 0 && !empty($target_username)) {
        $token_reset = 'TOK-' . strtoupper(bin2hex(random_bytes(3))); 
        $expiry_time = date('Y-m-d H:i:s', strtotime('+5 minutes')); // Masa aktif 5 menit
        
        // Simpan token beserta batas waktu kedaluwarsanya ke tabel users
        $stmt_token = mysqli_prepare($conn, "UPDATE users SET reset_token = ?, token_expiry = ? WHERE username = ?");
        mysqli_stmt_bind_param($stmt_token, "sss", $token_reset, $expiry_time, $target_username);
        mysqli_stmt_execute($stmt_token);
        mysqli_stmt_close($stmt_token);

        // Hapus tiket dari password_requests
        $stmt_del = mysqli_prepare($conn, "DELETE FROM password_requests WHERE id = ?");
        mysqli_stmt_bind_param($stmt_del, "i", $req_id);
        mysqli_stmt_execute($stmt_del);
        mysqli_stmt_close($stmt_del);

        $pesan = "Permintaan user '$target_username' divalidasi! Token pemulihan yang digenerate: <b>$token_reset</b> (Aktif selama 5 menit).";
        $tipe = "success";
        catat_log($conn, $_SESSION['user'], "Memvalidasi permohonan reset sandi user: " . $target_username);
    }
}

// Logika Hapus Buku
if (isset($_GET['hapus'])) {
    $id_hapus = intval($_GET['hapus']);
    
    $stmt_get_img = mysqli_prepare($conn, "SELECT judul, gambar FROM buku WHERE id = ?");
    mysqli_stmt_bind_param($stmt_get_img, "i", $id_hapus);
    mysqli_stmt_execute($stmt_get_img);
    $res_img = mysqli_stmt_get_result($stmt_get_img);
    if ($row_img = mysqli_fetch_assoc($res_img)) {
        if (!empty($row_img['gambar']) && file_exists($row_img['gambar']) && strpos($row_img['gambar'], 'uploads/') !== false) {
            unlink($row_img['gambar']);
        }
        catat_log($conn, $_SESSION['user'], "Menghapus buku: " . $row_img['judul']);
    }
    mysqli_stmt_close($stmt_get_img);

    $stmt = mysqli_prepare($conn, "DELETE FROM buku WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "i", $id_hapus);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
    header("Location: admin_dashboard.php");
    exit;
}

$query_buku = mysqli_query($conn, "SELECT * FROM buku ORDER BY id DESC");
$query_logs = $is_super_admin ? mysqli_query($conn, "SELECT * FROM activity_logs ORDER BY waktu DESC LIMIT 50") : null;
$query_requests = $is_super_admin ? mysqli_query($conn, "SELECT * FROM password_requests ORDER BY waktu_minta DESC") : null;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel Administratif - Sofyan's Library</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700&family=Merriweather:wght@400;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --bg-page: #fbf9f5; --surface: #ffffff; --primary: #2d231e; --accent: #b45309;
            --text-main: #1c1917; --text-muted: #78716c; --border: #e7e5e4; --radius-lg: 16px; --radius-sm: 8px;
        }
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: 'Plus Jakarta Sans', sans-serif; }
        body { background: var(--bg-page); color: var(--text-main); min-height: 100vh; }
        header { background: rgba(251, 249, 245, 0.9); backdrop-filter: blur(12px); position: sticky; top: 0; z-index: 100; padding: 16px 6%; display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid var(--border); }
        .nav-brand { font-family: 'Merriweather', serif; font-weight: 700; font-size: 20px; color: var(--primary); text-decoration: none; display: flex; align-items: center; gap: 10px; }
        .nav-brand i { color: var(--accent); }
        .container { max-width: 1200px; margin: 30px auto; padding: 0 20px; }
        .card { background: var(--surface); padding: 30px; border-radius: var(--radius-lg); border: 1px solid var(--border); margin-bottom: 30px; box-shadow: 0 4px 12px rgba(0,0,0,0.02); }
        .card h2 { font-family: 'Merriweather', serif; font-size: 18px; font-weight: 700; margin-bottom: 20px; color: var(--primary); border-bottom: 1px solid var(--border); padding-bottom: 10px; }
        .form-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 16px; margin-bottom: 16px; }
        .form-group label { display: block; font-size: 12px; font-weight: 700; color: var(--primary); margin-bottom: 6px; text-transform: uppercase; }
        .form-group input, .form-group textarea, .form-group select { width: 100%; padding: 10px 14px; border: 1px solid var(--border); border-radius: var(--radius-sm); font-size: 13px; background: #fbf9f5; outline: none; }
        .btn-submit { background: var(--accent); color: white; border: none; padding: 10px 20px; border-radius: var(--radius-sm); font-weight: 600; cursor: pointer; transition: 0.2s; }
        .btn-submit:hover { background: #92400e; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { padding: 12px 14px; text-align: left; font-size: 13px; border-bottom: 1px solid var(--border); }
        th { background: #fafaf9; font-family: 'Merriweather', serif; font-weight: 700; color: var(--primary); }
        .btn-del { background: #dc2626; color: white; padding: 6px 10px; border-radius: 6px; text-decoration: none; font-size: 11px; font-weight: 600; }
        .btn-del:hover { background: #b91c1c; }
        .alert-success { background: #ecfdf5; color: #047857; padding: 10px; border-radius: 8px; margin-bottom: 15px; font-size: 13px; line-height: 1.5; }
        .alert-danger { background: #fef2f2; color: #dc2626; padding: 10px; border-radius: 8px; margin-bottom: 15px; font-size: 13px; }
        .log-time { font-size: 11px; color: var(--text-muted); }
    </style>
</head>
<body>

<header>
    <a href="admin_dashboard.php" class="nav-brand"><i class="fa-solid fa-shield-halved"></i> 
        <?= $is_super_admin ? "Super Admin Panel" : "Admin Panel"; ?> - Sofyan's Library
    </a>
    <div style="display: flex; gap: 20px; align-items: center;">
        <a href="index.php" style="color: var(--text-muted); text-decoration: none; font-weight: 600; font-size: 13px;"><i class="fa-solid fa-house"></i> Beranda</a>
        <a href="login.php?logout=true" style="color: #dc2626; text-decoration: none; font-weight: 600; font-size: 13px;"><i class="fa-solid fa-right-from-bracket"></i> Keluar</a>
    </div>
</header>

<div class="container">
    <?php if(!empty($pesan)): ?>
        <div class="alert-<?= $tipe; ?>"><?= $pesan; ?></div>
    <?php endif; ?>

    <!-- KHUSUS SUPER ADMIN: Validasi Permintaan Lupa Kata Sandi -->
    <?php if ($is_super_admin): ?>
    <div class="card">
        <h2><i class="fa-solid fa-user-shield" style="color: var(--accent);"></i> Validasi Permintaan Lupa Kata Sandi</h2>
        <p style="font-size: 12px; color: var(--text-muted); margin-bottom: 16px;">Tinjau permintaan pengguna di bawah ini. Jika valid, klik "Validasi & Buat Token" agar user mendapatkan token pemulihan sandi (berlaku 5 menit).</p>
        <table>
            <thead>
                <tr>
                    <th>No</th>
                    <th>Username</th>
                    <th>Detail Pengajuan (Email)</th>
                    <th>Waktu Minta</th>
                    <th>Aksi Validasi</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($query_requests && mysqli_num_rows($query_requests) > 0): ?>
                    <?php $no_req = 1; while($req = mysqli_fetch_assoc($query_requests)): ?>
                    <tr>
                        <td><?= $no_req++; ?></td>
                        <td><b><?= htmlspecialchars($req['username'], ENT_QUOTES, 'UTF-8'); ?></b></td>
                        <td><?= htmlspecialchars($req['alasan'], ENT_QUOTES, 'UTF-8'); ?></td>
                        <td class="log-time"><?= htmlspecialchars($req['waktu_minta'], ENT_QUOTES, 'UTF-8'); ?></td>
                        <td>
                            <form action="" method="POST" onsubmit="return confirm('Yakin ingin memvalidasi dan menghasilkan token untuk user ini?')">
                                <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token']; ?>">
                                <input type="hidden" name="req_id" value="<?= $req['id']; ?>">
                                <input type="hidden" name="target_username" value="<?= htmlspecialchars($req['username'], ENT_QUOTES, 'UTF-8'); ?>">
                                <button type="submit" name="validasi_dan_generate_token" class="btn-submit" style="padding: 6px 12px; font-size: 11px;">Validasi & Buat Token</button>
                            </form>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr><td colspan="5" style="text-align: center; padding: 25px; color: var(--text-muted);">Tidak ada permohonan reset kata sandi tertunda.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <!-- KHUSUS SUPER ADMIN: Log Aktivitas User -->
    <div class="card">
        <h2><i class="fa-solid fa-clock-rotate-left" style="color: var(--accent);"></i> Log Aktivitas Pengguna (Khusus Super Admin)</h2>
        <table>
            <thead>
                <tr>
                    <th>No</th>
                    <th>Username</th>
                    <th>Aktivitas</th>
                    <th>Waktu / Jam</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($query_logs && mysqli_num_rows($query_logs) > 0): ?>
                    <?php $no_log = 1; while($log = mysqli_fetch_assoc($query_logs)): ?>
                    <tr>
                        <td><?= $no_log++; ?></td>
                        <td><b><?= htmlspecialchars($log['username'], ENT_QUOTES, 'UTF-8'); ?></b></td>
                        <td><?= htmlspecialchars($log['aktivitas'], ENT_QUOTES, 'UTF-8'); ?></td>
                        <td class="log-time"><i class="fa-regular fa-clock"></i> <?= htmlspecialchars($log['waktu'], ENT_QUOTES, 'UTF-8'); ?></td>
                    </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr><td colspan="4" style="text-align: center; padding: 30px; color: var(--text-muted);">Belum ada log aktivitas tercatat.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>

    <!-- Bagian Tambah Buku (Admin & Super Admin) -->
    <div class="card">
        <h2><i class="fa-solid fa-plus-circle" style="color: var(--accent);"></i> Tambah Buku Baru</h2>
        <form action="" method="POST" enctype="multipart/form-data">
            <div class="form-grid">
                <div class="form-group"><label>Judul Buku</label><input type="text" name="judul" required></div>
                <div class="form-group"><label>Penulis</label><input type="text" name="penulis" required></div>
                <div class="form-group"><label>Kategori</label><input type="text" name="kategori" required></div>
                <div class="form-group"><label>Harga Sewa (Rp)</label><input type="number" name="harga" required></div>
                <div class="form-group"><label>Stok</label><input type="number" name="stok" required></div>
                <div class="form-group">
                    <label>File Sampul Buku (JPG/PNG/WEBP, Maks 2MB)</label>
                    <input type="file" name="gambar_sampul" accept="image/jpeg, image/png, image/webp" style="padding: 7px;" required>
                    <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token']; ?>">
                </div>
            </div>
            <div class="form-group" style="margin-bottom: 16px;">
                <label>Isi Teks Buku (E-Reader)</label>
                <textarea name="isi_buku" rows="4" placeholder="Tulis bab atau isi teks buku di sini..." required></textarea>
            </div>
            <button type="submit" name="tambah_buku" class="btn-submit">Simpan Buku</button>
        </form>
    </div>

    <!-- Bagian Daftar Buku (Admin & Super Admin) -->
    <div class="card">
        <h2><i class="fa-solid fa-book" style="color: var(--accent);"></i> Daftar Koleksi Buku Sistem</h2>
        <table>
            <thead>
                <tr>
                    <th>No</th>
                    <th>Sampul</th>
                    <th>Judul</th>
                    <th>Penulis</th>
                    <th>Kategori</th>
                    <th>Harga</th>
                    <th>Stok</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php $no = 1; while($b = mysqli_fetch_assoc($query_buku)): ?>
                <tr>
                    <td><?= $no++; ?></td>
                    <td><img src="<?= htmlspecialchars($b['gambar'], ENT_QUOTES, 'UTF-8'); ?>" alt="Sampul" style="width: 36px; height: 50px; object-fit: cover; border-radius: 4px; border: 1px solid var(--border);"></td>
                    <td><b><?= htmlspecialchars($b['judul'], ENT_QUOTES, 'UTF-8'); ?></b></td>
                    <td><?= htmlspecialchars($b['penulis'], ENT_QUOTES, 'UTF-8'); ?></td>
                    <td><?= htmlspecialchars($b['kategori'], ENT_QUOTES, 'UTF-8'); ?></td>
                    <td>Rp <?= number_format($b['harga'], 0, ',', '.'); ?></td>
                    <td><?= (int)$b['stok']; ?></td>
                    <td><a href="admin_dashboard.php?hapus=<?= (int)$b['id']; ?>" class="btn-del" onclick="return confirm('Yakin ingin menghapus buku ini?')">Hapus</a></td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>
</body>
</html>