<?php
session_start();
if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit;
}
include 'koneksi.php';

$username_aktif = $_SESSION['user'];

$pesan = "";
$tipe = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $nama_baru = trim($_POST['nama_lengkap'] ?? '');
    
    if (isset($_FILES['foto_profil']) && $_FILES['foto_profil']['error'] === UPLOAD_ERR_OK) {
        $file_tmp = $_FILES['foto_profil']['tmp_name'];
        $nama_file = $_FILES['foto_profil']['name'];
        $ukuran_file = $_FILES['foto_profil']['size'];
        $ekstensi = strtolower(pathinfo($nama_file, PATHINFO_EXTENSION));
        
        // 1. Validasi Ukuran Maksimal 2MB
        if ($ukuran_file > 2 * 1024 * 1024) {
            $pesan = "Ukuran file terlalu besar! Maksimal 2MB."; $tipe = "danger";
        } else {
            // 2. Validasi Ekstensi & MIME Type Asli File (Mencegah File PHP Malisius)
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mime_type = finfo_file($finfo, $file_tmp);
            finfo_close($finfo);

            $mime_valid = ['image/jpeg', 'image/png', 'image/webp'];
            $ekstensi_valid = ['jpg', 'jpeg', 'png', 'webp'];

            if (in_array($ekstensi, $ekstensi_valid) && in_array($mime_type, $mime_valid)) {
                if (!is_dir('uploads')) { mkdir('uploads', 0755, true); }
                
                // Nama file acak yang aman
                $nama_file_baru = bin2hex(random_bytes(16)) . '.' . $ekstensi;
                $direktori_tujuan = 'uploads/' . $nama_file_baru;

                if (move_uploaded_file($file_tmp, $direktori_tujuan)) {
                    $stmt_up = mysqli_prepare($conn, "UPDATE users SET nama_lengkap = ?, foto = ? WHERE username = ?");
                    mysqli_stmt_bind_param($stmt_up, "sss", $nama_baru, $direktori_tujuan, $username_aktif);
                    $success_db = mysqli_stmt_execute($stmt_up);
                    mysqli_stmt_close($stmt_up);
                } else {
                    $pesan = "Gagal mengunggah file foto!"; $tipe = "danger";
                }
            } else {
                $pesan = "Format file tidak valid! Gunakan JPG, PNG, atau WEBP asli."; $tipe = "danger";
            }
        }
    } else {
        $stmt_up = mysqli_prepare($conn, "UPDATE users SET nama_lengkap = ? WHERE username = ?");
        mysqli_stmt_bind_param($stmt_up, "ss", $nama_baru, $username_aktif);
        $success_db = mysqli_stmt_execute($stmt_up);
        mysqli_stmt_close($stmt_up);
    }

    if (empty($pesan)) {
        if (isset($success_db) && $success_db) {
            $_SESSION['nama'] = $nama_baru;
            if (isset($direktori_tujuan)) { $_SESSION['foto'] = $direktori_tujuan; }
            $pesan = "Profil berhasil diperbarui!"; $tipe = "success";
        } else {
            $pesan = "Gagal memperbarui database."; $tipe = "danger";
        }
    }
}

// Ambil Data Pengguna Terkini
$stmt_get = mysqli_prepare($conn, "SELECT nama_lengkap, username, foto FROM users WHERE username = ?");
mysqli_stmt_bind_param($stmt_get, "s", $username_aktif);
mysqli_stmt_execute($stmt_get);
$res_user = mysqli_stmt_get_result($stmt_get);
$data_user = mysqli_fetch_assoc($res_user);
mysqli_stmt_close($stmt_get);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Profil - Sofyan's Library</title>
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
        .nav-links a { color: var(--text-muted); text-decoration: none; font-size: 13px; font-weight: 600; text-transform: uppercase; letter-spacing: 0.5px; transition: 0.2s; }
        .nav-links a:hover { color: var(--accent); }

        .container { max-width: 480px; margin: 40px auto; padding: 0 20px; }
        .card { background: var(--surface); padding: 35px; border-radius: var(--radius-lg); border: 1px solid var(--border); box-shadow: 0 4px 12px rgba(0,0,0,0.02); }
        .card h2 { font-family: 'Merriweather', serif; font-size: 18px; font-weight: 700; margin-bottom: 24px; padding-bottom: 12px; border-bottom: 1px solid var(--border); color: var(--primary); }
        
        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; font-size: 12px; font-weight: 700; color: var(--primary); margin-bottom: 8px; text-transform: uppercase; letter-spacing: 0.5px; }
        .form-group input { width: 100%; padding: 12px 16px; border: 1px solid var(--border); border-radius: var(--radius-sm); font-size: 14px; outline: none; background: #fbf9f5; transition: 0.2s; }
        .form-group input:focus { border-color: var(--accent); box-shadow: 0 0 0 3px rgba(180, 83, 9, 0.1); }
        
        .preview-foto { display: flex; align-items: center; gap: 16px; margin-bottom: 8px; }
        .preview-foto img { width: 64px; height: 64px; border-radius: 50%; object-fit: cover; border: 2px solid var(--accent); }

        .btn-simpan { width: 100%; padding: 12px; background: var(--accent); color: white; border: none; border-radius: var(--radius-sm); font-weight: 600; cursor: pointer; transition: 0.2s; font-size: 14px; }
        .btn-simpan:hover { background: #92400e; }

        .alert-success { background: #ecfdf5; color: #047857; padding: 12px; font-size: 13px; border-radius: var(--radius-sm); margin-bottom: 20px; }
        .alert-danger { background: #fef2f2; color: #dc2626; padding: 12px; font-size: 13px; border-radius: var(--radius-sm); margin-bottom: 20px; }
    </style>
</head>
<body>

<header>
    <a href="index.php" class="nav-brand"><i class="fa-solid fa-book-open-reader"></i> Sofyan's Library</a>
    <div class="nav-links"><a href="index.php">Kembali ke Beranda</a></div>
</header>

<div class="container">
    <div class="card">
        <h2><i class="fa-solid fa-user-pen" style="color: var(--accent);"></i> Edit Profil Pengguna</h2>
        
        <?php if(!empty($pesan)): ?>
            <div class="alert-<?= $tipe; ?>"><?= htmlspecialchars($pesan, ENT_QUOTES, 'UTF-8'); ?></div>
        <?php endif; ?>

        <form action="" method="POST" enctype="multipart/form-data">
            <div class="form-group">
                <label>Foto Saat Ini</label>
                <div class="preview-foto">
                    <img src="<?= htmlspecialchars($data_user['foto'] ?? 'uploads/default.png', ENT_QUOTES, 'UTF-8'); ?>" alt="Foto Profil">
                    <span style="font-size: 12px; color: var(--text-muted);">Pilih file baru jika ingin mengganti foto Anda.</span>
                </div>
            </div>

            <div class="form-group">
                <label>Unggah Foto Baru</label>
                <input type="file" name="foto_profil" accept="image/*" style="padding: 8px;">
            </div>

            <div class="form-group">
                <label>Nama Lengkap</label>
                <input type="text" name="nama_lengkap" value="<?= htmlspecialchars($data_user['nama_lengkap'], ENT_QUOTES, 'UTF-8'); ?>" required>
            </div>

            <div class="form-group">
                <label>Username</label>
                <input type="text" value="<?= htmlspecialchars($data_user['username'], ENT_QUOTES, 'UTF-8'); ?>" disabled style="background: #e7e5e4; cursor: not-allowed; color: var(--text-muted);">
            </div>

            <button type="submit" class="btn-simpan">Simpan Perubahan</button>
        </form>
    </div>
</div>
</body>
</html>