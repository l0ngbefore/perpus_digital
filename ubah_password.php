<?php
session_start();
if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit;
}
include 'koneksi.php';
$username_aktif = $_SESSION['user'];
$pesan = "";
$tipe_alert = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $password_lama = $_POST['password_lama'] ?? '';
    $password_baru = $_POST['password_baru'] ?? '';
    $konfirmasi_baru = $_POST['konfirmasi_baru'] ?? '';

    $stmt = mysqli_prepare($conn, "SELECT password FROM users WHERE username = ?");
    mysqli_stmt_bind_param($stmt, "s", $username_aktif);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $data = mysqli_fetch_assoc($res);
    mysqli_stmt_close($stmt);

    if ($data && password_verify($password_lama, $data['password'])) {
        if ($password_baru === $konfirmasi_baru) {
            $password_hash = password_hash($password_baru, PASSWORD_DEFAULT);
            
            $stmt_up = mysqli_prepare($conn, "UPDATE users SET password = ? WHERE username = ?");
            mysqli_stmt_bind_param($stmt_up, "ss", $password_hash, $username_aktif);
            mysqli_stmt_execute($stmt_up);
            mysqli_stmt_close($stmt_up);

            $pesan = "Password berhasil diperbarui!";
            $tipe_alert = "sukses";
        } else {
            $pesan = "Konfirmasi password baru tidak cocok!";
            $tipe_alert = "gagal";
        }
    } else {
        $pesan = "Password lama salah!";
        $tipe_alert = "gagal";
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ubah Password - Sofyan's Library</title>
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

        .container { max-width: 450px; margin: 40px auto; padding: 0 20px; }
        .card { background: var(--surface); padding: 35px; border-radius: var(--radius-lg); border: 1px solid var(--border); box-shadow: 0 4px 12px rgba(0,0,0,0.02); }
        .card h2 { font-family: 'Merriweather', serif; font-size: 18px; font-weight: 700; margin-bottom: 24px; text-align: center; border-bottom: 1px solid var(--border); padding-bottom: 12px; color: var(--primary); }
        
        .form-group { text-align: left; margin-bottom: 16px; }
        .form-group label { display: block; font-size: 12px; font-weight: 700; color: var(--primary); margin-bottom: 6px; text-transform: uppercase; letter-spacing: 0.5px; }
        .form-group input { width: 100%; padding: 12px 16px; border: 1px solid var(--border); border-radius: var(--radius-sm); font-size: 14px; outline: none; background: #fbf9f5; }
        .form-group input:focus { border-color: var(--accent); box-shadow: 0 0 0 3px rgba(180, 83, 9, 0.1); }
        
        .btn { width: 100%; padding: 12px; background: var(--accent); color: white; border: none; border-radius: var(--radius-sm); font-weight: 600; cursor: pointer; margin-top: 10px; transition: 0.2s; font-size: 14px; }
        .btn:hover { background: #92400e; }
        
        .alert-sukses { background: #ecfdf5; color: #047857; padding: 12px; font-size: 13px; border-radius: var(--radius-sm); margin-bottom: 20px; text-align: center; }
        .alert-gagal { background: #fef2f2; color: #dc2626; padding: 12px; font-size: 13px; border-radius: var(--radius-sm); margin-bottom: 20px; text-align: center; }
    </style>
</head>
<body>

<header>
    <a href="index.php" class="nav-brand"><i class="fa-solid fa-book-open-reader"></i> Sofyan's Library</a>
    <div class="nav-links"><a href="index.php">Kembali ke Beranda</a></div>
</header>

<div class="container">
    <div class="card">
        <h2>Ubah Password Akun</h2>
        
        <?php if(!empty($pesan)): ?>
            <div class="<?= $tipe_alert == 'sukses' ? 'alert-sukses' : 'alert-gagal'; ?>"><?= htmlspecialchars($pesan, ENT_QUOTES, 'UTF-8'); ?></div>
        <?php endif; ?>

        <form action="" method="POST">
            <div class="form-group">
                <label>Password Lama</label>
                <input type="password" name="password_lama" required>
            </div>
            <div class="form-group">
                <label>Password Baru</label>
                <input type="password" name="password_baru" required>
            </div>
            <div class="form-group">
                <label>Konfirmasi Password Baru</label>
                <input type="password" name="konfirmasi_baru" required>
            </div>
            <button type="submit" class="btn">Perbarui Password</button>
        </form>
    </div>
</div>
</body>
</html>