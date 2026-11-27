<?php
session_start();
include 'koneksi.php';
include 'logger.php';

$error = "";
$success = "";

// TAHAP 3: Proses Simpan Password Baru
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['action']) && $_POST['action'] === 'update_password') {
    $password_baru = $_POST['password_baru'] ?? '';
    $konfirmasi_password = $_POST['konfirmasi_password'] ?? '';
    $admin_id = $_SESSION['recovery_admin_id'] ?? 0;

    if (strlen($password_baru) < 8) {
        $error = "Password baru minimal harus 8 karakter!";
        $show_new_pass_form = true;
    } elseif ($password_baru !== $konfirmasi_password) {
        $error = "Konfirmasi password baru tidak cocok!";
        $show_new_pass_form = true;
    } else {
        $password_hash = password_hash($password_baru, PASSWORD_DEFAULT);
        
        // Update password dan kosongkan recovery code agar aman (sekali pakai)
        $stmt_upd = mysqli_prepare($conn, "UPDATE users SET password = ?, admin_recovery_code = NULL WHERE id = ?");
        mysqli_stmt_bind_param($stmt_upd, "si", $password_hash, $admin_id);
        
        if (mysqli_stmt_execute($stmt_upd)) {
            catat_log($conn, $_SESSION['recovery_username'] ?? 'Admin', "Berhasil melakukan pemulihan password via Kode Khusus.");
            
            // Bersihkan sesi pemulihan
            unset($_SESSION['recovery_admin_id']);
            unset($_SESSION['recovery_username']);
            
            $success = "Password berhasil diperbarui! Silakan masuk kembali.";
            $show_success_box = true;
        } else {
            $error = "Gagal memperbarui password ke database.";
            $show_new_pass_form = true;
        }
        mysqli_stmt_close($stmt_upd);
    }
}

// TAHAP 1 & 2: Proses Validasi Username & Kode Khusus
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['action']) && $_POST['action'] === 'verify_recovery') {
    $username = trim($_POST['username'] ?? '');
    $input_code = trim($_POST['recovery_code'] ?? '');

    if (empty($username) || empty($input_code)) {
        $error = "Username dan Kode Khusus wajib diisi!";
    } else {
        $stmt = mysqli_prepare($conn, "SELECT id, username, role, admin_recovery_code FROM users WHERE username = ?");
        mysqli_stmt_bind_param($stmt, "s", $username);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $row = mysqli_fetch_assoc($result);
        mysqli_stmt_close($stmt);

        if ($row && ($row['role'] === 'admin' || $row['role'] === 'super_admin')) {
            // Validasi ketat kode khusus
            if (!empty($row['admin_recovery_code']) && hash_equals($row['admin_recovery_code'], $input_code)) {
                // Validasi Berhasil! Simpan sesi sementara untuk tahap ganti password
                $_SESSION['recovery_admin_id'] = $row['id'];
                $_SESSION['recovery_username'] = $row['username'];
                $show_new_pass_form = true;
            } else {
                $error = "Kode khusus pemulihan salah atau akun tidak memiliki izin!";
                catat_log($conn, $username, "Peringatan: Percobaan pemulihan password admin dengan kode salah.");
            }
        } else {
            $error = "Akun pengelola tidak ditemukan!";
        }
    }
}

$is_reset_stage = isset($_SESSION['recovery_admin_id']) || (isset($show_new_pass_form) && $show_new_pass_form);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pemulihan Password Admin - Sofyan's Library</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700&family=Merriweather:wght@400;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary: #1c1917;
            --accent: #d97706;
            --text-main: #1c1917;
            --text-muted: #78716c;
            --border: #d6d3d1;
        }
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: 'Plus Jakarta Sans', sans-serif; }
        body { 
            background: linear-gradient(rgba(17, 15, 13, 0.9), rgba(17, 15, 13, 0.9)), 
                        url('https://images.unsplash.com/photo-1507842217343-583bb7270b67?auto=format&fit=crop&w=1920&q=80') no-repeat center center fixed;
            background-size: cover;
            color: var(--text-main); 
            display: flex; 
            justify-content: center; 
            align-items: center; 
            min-height: 100vh; 
            padding: 20px;
        }

        .book-container {
            width: 860px; 
            height: 520px; 
            background: #fbf9f5; 
            display: flex;
            border-radius: 8px 16px 16px 8px;
            box-shadow: 0 25px 50px rgba(0, 0, 0, 0.75);
            position: relative;
            border: 1px solid rgba(217, 119, 6, 0.3);
        }
        .book-container::before {
            content: ''; 
            position: absolute; 
            left: 50%; 
            top: 0; 
            bottom: 0; 
            width: 40px;
            transform: translateX(-50%);
            background: linear-gradient(to right, rgba(0,0,0,0.05), rgba(0,0,0,0.18), rgba(0,0,0,0.05));
            z-index: 10; 
            pointer-events: none;
        }

        .page { 
            flex: 1; 
            padding: 45px; 
            display: flex; 
            flex-direction: column; 
            justify-content: center; 
            position: relative; 
        }
        
        .left-page {
            border-top-left-radius: 8px; 
            border-bottom-left-radius: 8px;
            background: linear-gradient(rgba(24, 20, 18, 0.92), rgba(24, 20, 18, 0.95)), 
                        url('https://images.unsplash.com/photo-1481627834876-b7833e8f5570?auto=format&fit=crop&w=600&q=80') center/cover;
            color: white; 
            text-align: center; 
            border-right: 1px solid var(--border);
        }
        .left-page h1 { 
            font-family: 'Merriweather', serif; 
            font-size: 24px; 
            margin-bottom: 12px; 
            font-weight: 700;
            color: #fbbf24;
        }
        .badge-admin {
            display: inline-block;
            background: rgba(217, 119, 6, 0.2);
            border: 1px solid #d97706;
            color: #fbbf24;
            font-size: 11px;
            font-weight: 700;
            padding: 4px 12px;
            border-radius: 20px;
            margin-bottom: 16px;
            letter-spacing: 1px;
            text-transform: uppercase;
        }
        .left-page p { 
            font-size: 13px; 
            line-height: 1.6; 
            color: #a8a29e; 
            padding: 0 10px;
        }

        .right-page {
            background: #ffffff; 
            border-top-right-radius: 16px; 
            border-bottom-right-radius: 16px;
        }
        .right-page h2 { 
            font-family: 'Merriweather', serif; 
            color: var(--primary); 
            margin-bottom: 20px; 
            font-size: 20px; 
        }

        .form-group { margin-bottom: 16px; position: relative; text-align: left; }
        .form-group label { display: block; font-size: 12px; font-weight: 700; color: var(--primary); margin-bottom: 6px; text-transform: uppercase; letter-spacing: 0.5px; }
        .form-group input { 
            width: 100%; 
            padding: 11px 14px; 
            border: 1px solid var(--border); 
            border-radius: 8px; 
            font-size: 14px; 
            outline: none; 
            background: #fbf9f5; 
            transition: 0.2s; 
        }
        .form-group input:focus { border-color: var(--accent); box-shadow: 0 0 0 3px rgba(217, 119, 6, 0.15); }

        .btn { 
            width: 100%; 
            padding: 12px; 
            background: var(--primary); 
            color: #fbbf24; 
            border: none; 
            border-radius: 8px; 
            font-weight: 700; 
            cursor: pointer; 
            transition: 0.2s; 
            font-size: 14px; 
        }
        .btn:hover { background: #292524; }

        .alert { background: #fef2f2; color: #dc2626; padding: 10px; font-size: 12px; border-radius: 8px; margin-bottom: 18px; text-align: center; }
        .alert-success { background: #ecfdf5; color: #047857; padding: 10px; font-size: 12px; border-radius: 8px; margin-bottom: 18px; text-align: center; }
        .back-link { margin-top: 18px; font-size: 12px; text-align: center; color: var(--text-muted); }
        .back-link a { color: var(--primary); text-decoration: none; font-weight: 700; }
    </style>
</head>
<body>

<div class="book-container">
    <div class="page left-page">
        <div>
            <span class="badge-admin"><i class="fa-solid fa-shield-halved"></i> Recovery Gate</span>
            <h1>Pemulihan Kunci</h1>
            <p>Gunakan kode rahasia yang terdaftar di basis data sistem untuk memulihkan akses kredensial Administrator atau Super Admin yang hilang.</p>
        </div>
    </div>

    <div class="page right-page">
        <?php if (isset($show_success_box) && $show_success_box): ?>
            <h2>Berhasil!</h2>
            <div class="alert-success"><?= $success; ?></div>
            <div class="back-link" style="margin-top: 25px;">
                <a href="admin_login.php?akses=sofyan_admin2026" class="btn" style="display: block; text-decoration: none; padding: 12px;">Masuk ke Panel Admin</a>
            </div>

        <?php elseif (!$is_reset_stage): ?>
            <!-- TAHAP 1: INPUT USERNAME & KODE KHUSUS -->
            <h2>Verifikasi Kode Pemulihan</h2>
            
            <?php if (!empty($error)): ?>
                <div class="alert"><?= $error; ?></div>
            <?php endif; ?>

            <form action="" method="POST">
                <input type="hidden" name="action" value="verify_recovery">
                <div class="form-group">
                    <label>Username Admin</label>
                    <input type="text" name="username" required autocomplete="off">
                </div>
                <div class="form-group">
                    <label>Kode Khusus Database</label>
                    <input type="password" name="recovery_code" required placeholder="Masukkan kode rahasia...">
                </div>
                <button type="submit" class="btn">Validasi Kode</button>
            </form>
            
            <div class="back-link"><a href="admin_login.php?akses=sofyan_admin2026"><i class="fa-solid fa-arrow-left"></i> Batal / Kembali ke Login Admin</a></div>

        <?php else: ?>
            <!-- TAHAP 2: INPUT PASSWORD BARU -->
            <h2>Atur Password Baru</h2>
            <p style="font-size: 12px; color: var(--text-muted); margin-bottom: 15px;">Validasi berhasil untuk akun: <b><?= htmlspecialchars($_SESSION['recovery_username'] ?? ''); ?></b></p>
            
            <?php if (!empty($error)): ?>
                <div class="alert"><?= $error; ?></div>
            <?php endif; ?>

            <form action="" method="POST">
                <input type="hidden" name="action" value="update_password">
                <div class="form-group">
                    <label>Password Baru (Min. 8 Karakter)</label>
                    <input type="password" name="password_baru" minlength="8" required placeholder="Minimal 8 karakter...">
                </div>
                <div class="form-group">
                    <label>Konfirmasi Password Baru</label>
                    <input type="password" name="konfirmasi_password" minlength="8" required placeholder="Ulangi password baru...">
                </div>
                <button type="submit" class="btn">Simpan Password Baru</button>
            </form>
            <div class="back-link"><a href="admin_login.php?akses=sofyan_admin2026">Batalkan</a></div>
        <?php endif; ?>
    </div>
</div>

</body>
</html>