<?php
session_start();
include 'koneksi.php';
include 'logger.php';

$pesan = "";
$tipe = "";
$step = 1;

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Tahap 1: Validasi Username & Email untuk Request
    if (isset($_POST['kirim_permintaan'])) {
        $username = trim($_POST['username'] ?? '');
        $email = trim($_POST['email'] ?? '');

        if (empty($username) || empty($email)) {
            $pesan = "Username dan Email wajib diisi!";
            $tipe = "danger";
        } else {
            $stmt = mysqli_prepare($conn, "SELECT username FROM users WHERE username = ? AND email = ?");
            mysqli_stmt_bind_param($stmt, "ss", $username, $email);
            mysqli_stmt_execute($stmt);
            $res = mysqli_stmt_get_result($stmt);

            if (mysqli_num_rows($res) > 0) {
                $stmt_p = mysqli_prepare($conn, "SELECT id FROM password_requests WHERE username = ? AND status = 'Pending'");
                mysqli_stmt_bind_param($stmt_p, "s", $username);
                mysqli_stmt_execute($stmt_p);
                $res_p = mysqli_stmt_get_result($stmt_p);

                if (mysqli_num_rows($res_p) > 0) {
                    $pesan = "Anda sudah memiliki permintaan reset yang sedang menunggu konfirmasi Super Admin.";
                    $tipe = "danger";
                } else {
                    $stmt_req = mysqli_prepare($conn, "INSERT INTO password_requests (username, alasan, status) VALUES (?, ?, 'Pending')");
                    $alasan_sistem = "Permintaan via Email: " . $email;
                    mysqli_stmt_bind_param($stmt_req, "ss", $username, $alasan_sistem);
                    
                    if (mysqli_stmt_execute($stmt_req)) {
                        $pesan = "Permintaan berhasil dikirim! Silakan tunggu konfirmasi kevalidan dari Super Admin.";
                        $tipe = "success";
                        catat_log($conn, $username, "Mengajukan pemulihan sandi dengan email: " . $email);
                    } else {
                        $pesan = "Gagal mengirim permintaan.";
                        $tipe = "danger";
                    }
                    mysqli_stmt_close($stmt_req);
                }
                mysqli_stmt_close($stmt_p);
            } else {
                $pesan = "Kombinasi Username dan Email tidak valid atau tidak ditemukan!";
                $tipe = "danger";
            }
            mysqli_stmt_close($stmt);
        }
    } 
    // Tahap 2: Cek Status & Ambil Token (Dilengkapi pengecekan waktu kedaluwarsa)
    elseif (isset($_POST['cek_token_status'])) {
        $username_cek = trim($_POST['username_cek'] ?? '');
        
        $stmt_u = mysqli_prepare($conn, "SELECT reset_token, token_expiry FROM users WHERE username = ?");
        mysqli_stmt_bind_param($stmt_u, "s", $username_cek);
        mysqli_stmt_execute($stmt_u);
        $res_u = mysqli_stmt_get_result($stmt_u);
        $data_user = mysqli_fetch_assoc($res_u);
        mysqli_stmt_close($stmt_u);

        if ($data_user && !empty($data_user['reset_token'])) {
            // Cek apakah token sudah kedaluwarsa (> 5 menit)
            if (strtotime($data_user['token_expiry']) < time()) {
                // Hapus token yang kedaluwarsa dari database
                $stmt_clr = mysqli_prepare($conn, "UPDATE users SET reset_token = NULL, token_expiry = NULL WHERE username = ?");
                mysqli_stmt_bind_param($stmt_clr, "s", $username_cek);
                mysqli_stmt_execute($stmt_clr);
                mysqli_stmt_close($stmt_clr);

                $pesan = "Token pemulihan Anda telah kedaluwarsa (lebih dari 5 menit). Silakan ajukan permintaan baru.";
                $tipe = "danger";
            } else {
                $_SESSION['valid_reset_user'] = $username_cek;
                $pesan = "Permintaan divalidasi! Token Anda: <b>{$data_user['reset_token']}</b> (Berlaku hingga " . date('H:i:s', strtotime($data_user['token_expiry'])) . ").";
                $tipe = "success";
                $step = 2; // Lanjut ke form input token & password baru
            }
        } else {
            $stmt_r = mysqli_prepare($conn, "SELECT id FROM password_requests WHERE username = ? AND status = 'Pending'");
            mysqli_stmt_bind_param($stmt_r, "s", $username_cek);
            mysqli_stmt_execute($stmt_r);
            $res_r = mysqli_stmt_get_result($stmt_r);
            $ada_pending = mysqli_num_rows($res_r) > 0;
            mysqli_stmt_close($stmt_r);

            if ($ada_pending) {
                $pesan = "Status: Masih menunggu konfirmasi validasi dari Super Admin.";
                $tipe = "danger";
            } else {
                $pesan = "Username tidak ditemukan atau belum divalidasi admin.";
                $tipe = "danger";
            }
        }
    }
    // Tahap 3: Eksekusi Reset Kata Sandi Baru dengan Pengecekan Waktu
    elseif (isset($_POST['reset_sandi_final'])) {
        $username = $_SESSION['valid_reset_user'] ?? '';
        $token_input = trim($_POST['token_input'] ?? '');
        $password_baru = $_POST['password_baru'] ?? '';

        $stmt_t = mysqli_prepare($conn, "SELECT reset_token, token_expiry FROM users WHERE username = ?");
        mysqli_stmt_bind_param($stmt_t, "s", $username);
        mysqli_stmt_execute($stmt_t);
        $res_t = mysqli_stmt_get_result($stmt_t);
        $data_t = mysqli_fetch_assoc($res_t);
        mysqli_stmt_close($stmt_t);

        if ($data_t && $data_t['reset_token'] === $token_input) {
            if (strtotime($data_t['token_expiry']) < time()) {
                $pesan = "Maaf, token sudah kedaluwarsa! Silakan minta token baru ke Super Admin.";
                $tipe = "danger";
                $step = 1;
                unset($_SESSION['valid_reset_user']);
            } else {
                $password_hash = password_hash($password_baru, PASSWORD_DEFAULT);
                
                $stmt_up = mysqli_prepare($conn, "UPDATE users SET password = ?, reset_token = NULL, token_expiry = NULL WHERE username = ?");
                mysqli_stmt_bind_param($stmt_up, "ss", $password_hash, $username);
                mysqli_stmt_execute($stmt_up);
                mysqli_stmt_close($stmt_up);

                catat_log($conn, $username, "Berhasil mereset kata sandi baru menggunakan token validasi");
                unset($_SESSION['valid_reset_user']);

                $pesan = "Kata sandi berhasil diubah! Silakan masuk kembali.";
                $tipe = "success";
                $step = 3; // Selesai
            }
        } else {
            $pesan = "Token verifikasi salah!";
            $tipe = "danger";
            $step = 2;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pemulihan Akun - Sofyan's Library</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700&family=Merriweather:wght@400;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root { --primary: #2d231e; --accent: #b45309; --text-main: #1c1917; --text-muted: #78716c; --border: #d6d3d1; }
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: 'Plus Jakarta Sans', sans-serif; }
        body { background: linear-gradient(rgba(45, 35, 30, 0.8), rgba(45, 35, 30, 0.8)), url('https://images.unsplash.com/photo-1507842217343-583bb7270b67?auto=format&fit=crop&w=1920&q=80') center/cover fixed; display: flex; justify-content: center; align-items: center; min-height: 100vh; padding: 20px; }
        .card { background: #fbf9f5; width: 440px; padding: 35px; border-radius: 16px; box-shadow: 0 25px 50px rgba(0,0,0,0.5); border: 1px solid var(--border); }
        .card h2 { font-family: 'Merriweather', serif; color: var(--primary); font-size: 18px; margin-bottom: 8px; text-align: center; }
        .card p { font-size: 12px; color: var(--text-muted); text-align: center; margin-bottom: 20px; line-height: 1.5; }
        .form-group { margin-bottom: 14px; }
        .form-group label { display: block; font-size: 11px; font-weight: 700; color: var(--primary); margin-bottom: 4px; text-transform: uppercase; }
        .form-group input { width: 100%; padding: 10px 12px; border: 1px solid var(--border); border-radius: 8px; font-size: 13px; background: #fff; outline: none; }
        .btn { width: 100%; padding: 11px; background: var(--accent); color: white; border: none; border-radius: 8px; font-weight: 600; cursor: pointer; transition: 0.2s; font-size: 13px; }
        .btn:hover { background: #92400e; }
        .btn-secondary { background: var(--primary); margin-top: 5px; }
        .btn-secondary:hover { background: #44352e; }
        .alert-success { background: #ecfdf5; color: #047857; padding: 10px; border-radius: 8px; margin-bottom: 12px; font-size: 12px; text-align: center; line-height: 1.4; }
        .alert-danger { background: #fef2f2; color: #dc2626; padding: 10px; border-radius: 8px; margin-bottom: 12px; font-size: 12px; text-align: center; }
        .divider { border: none; border-top: 1px solid var(--border); margin: 20px 0; }
        .back-link { display: block; text-align: center; margin-top: 15px; font-size: 12px; color: var(--text-muted); text-decoration: none; font-weight: 600; }
        .back-link:hover { color: var(--accent); }
    </style>
</head>
<body>
<div class="card">
    <h2>Pemulihan Akun Terverifikasi</h2>
    <p>Token berlaku selama 5 menit setelah divalidasi Super Admin.</p>
    
    <?php if(!empty($pesan)): ?>
        <div class="alert-<?= $tipe; ?>"><?= $pesan; ?></div>
    <?php endif; ?>

    <?php if ($step == 1): ?>
        <form action="" method="POST">
            <div class="form-group">
                <label>Username</label>
                <input type="text" name="username" placeholder="Masukkan username..." required>
            </div>
            <div class="form-group">
                <label>Email Terdaftar</label>
                <input type="email" name="email" placeholder="alamat@email.com..." required>
            </div>
            <button type="submit" name="kirim_permintaan" class="btn">Kirim Permintaan Reset</button>
        </form>

        <hr class="divider">

        <form action="" method="POST">
            <div class="form-group">
                <label>Cek Kevalidan & Token Saya</label>
                <input type="text" name="username_cek" placeholder="Masukkan username Anda..." required>
            </div>
            <button type="submit" name="cek_token_status" class="btn btn-secondary">Cek Status & Ambil Token</button>
        </form>

    <?php elseif ($step == 2): ?>
        <form action="" method="POST">
            <div class="form-group">
                <label>Masukkan Token Validasi (Berlaku 5 Menit)</label>
                <input type="text" name="token_input" placeholder="Masukkan token rahasia..." required>
            </div>
            <div class="form-group">
                <label>Kata Sandi Baru</label>
                <input type="password" name="password_baru" placeholder="Minimal 6 karakter..." required>
            </div>
            <button type="submit" name="reset_sandi_final" class="btn">Simpan Kata Sandi Baru</button>
        </form>
    <?php else: ?>
        <div style="text-align: center; padding: 15px 0;">
            <a href="login.php" class="btn" style="text-decoration: none; display: inline-block;">Masuk ke Akun Sekarang</a>
        </div>
    <?php endif; ?>

    <?php if ($step != 3): ?>
        <a href="login.php" class="back-link"><i class="fa-solid fa-arrow-left"></i> Kembali ke Halaman Masuk</a>
    <?php endif; ?>
</div>
</body>
</html>