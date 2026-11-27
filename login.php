<?php
session_start();
include 'koneksi.php';
include 'logger.php';
include 'send_otp_email.php'; // Panggil fungsi PHPMailer

if (isset($_GET['logout'])) {
    if (isset($_SESSION['user'])) {
        catat_log($conn, $_SESSION['user'], "Keluar (Logout) dari sistem");
    }
    session_destroy();
    header("Location: login.php");
    exit;
}

$error = "";

// Cek lockout 3x salah
if (isset($_SESSION['lockout_time']) && time() < $_SESSION['lockout_time']) {
    $remaining = $_SESSION['lockout_time'] - time();
    $error = "Terlalu banyak percobaan salah. Coba lagi dalam <span id='countdown'>$remaining</span> detik.";
} else {
    if (isset($_SESSION['lockout_time'])) {
        unset($_SESSION['lockout_time']);
        $_SESSION['login_attempts'] = 0;
    }
}

// PROSES 1: Jika sedang tahap verifikasi OTP (2FA) User
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['action']) && $_POST['action'] === 'verify_otp') {
    $input_otp = trim($_POST['otp_code'] ?? '');
    $user_id = $_SESSION['2fa_user_id'] ?? 0;

    $stmt = mysqli_prepare($conn, "SELECT id, username, nama_lengkap, foto, role, otp_code, otp_expiry FROM users WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "i", $user_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $row = mysqli_fetch_assoc($result);
    mysqli_stmt_close($stmt);

    if ($row) {
        if ($row['otp_code'] === $input_otp) {
            if (strtotime($row['otp_expiry']) >= time()) {
                // OTP Valid, bersihkan OTP
                mysqli_query($conn, "UPDATE users SET otp_code = NULL, otp_expiry = NULL WHERE id = $user_id");

                session_regenerate_id(true);
                $_SESSION['user'] = $row['username'];
                $_SESSION['nama'] = $row['nama_lengkap'];
                $_SESSION['foto'] = $row['foto'];
                $_SESSION['role'] = $row['role'];

                unset($_SESSION['2fa_user_id']);
                unset($_SESSION['2fa_username']);
                unset($_SESSION['user_email']);

                catat_log($conn, $row['username'], "Berhasil melewati verifikasi 2FA email pembaca pada " . date('Y-m-d H:i:s'));

                header("Location: index.php");
                exit;
            } else {
                $error = "Kode OTP sudah kedaluwarsa. Silakan login ulang.";
                unset($_SESSION['2fa_user_id']);
            }
        } else {
            $error = "Kode verifikasi (OTP) salah!";
            $show_otp_form = true;
        }
    } else {
        $error = "Sesi tidak valid. Silakan login ulang.";
    }
}

// PROSES 2: Login Utama Pembaca (Username & Password)
if ($_SERVER["REQUEST_METHOD"] == "POST" && (!isset($_POST['action']) || $_POST['action'] === 'login') && (!isset($_SESSION['lockout_time']) || time() >= $_SESSION['lockout_time'])) {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if (strlen($password) < 8) {
        $error = "Password harus minimal 8 karakter!";
    } else {
        $stmt = mysqli_prepare($conn, "SELECT id, username, password, email, nama_lengkap, foto, role FROM users WHERE username = ?");
        mysqli_stmt_bind_param($stmt, "s", $username);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $row = mysqli_fetch_assoc($result);
        mysqli_stmt_close($stmt);

        if ($row) {
            if ($row['role'] === 'admin' || $row['role'] === 'super_admin') {
                $error = "Akses Ditolak! Akun pengelola harus masuk melalui portal khusus pengelola.";
                catat_log($conn, $username, "Peringatan: Akun Admin mencoba masuk melalui halaman login pembaca.");
            } elseif (password_verify($password, $row['password'])) {
                // Reset attempts
                mysqli_query($conn, "UPDATE users SET login_attempts = 0, lockout_time = NULL WHERE id = '" . $row['id'] . "'");

                // Generate OTP 6 Digit untuk 2FA
                $otp = rand(100000, 999999);
                $expiry = date('Y-m-d H:i:s', strtotime('+5 minutes'));

                $update_otp = mysqli_prepare($conn, "UPDATE users SET otp_code = ?, otp_expiry = ? WHERE id = ?");
                mysqli_stmt_bind_param($update_otp, "ssi", $otp, $expiry, $row['id']);
                mysqli_stmt_execute($update_otp);
                mysqli_stmt_close($update_otp);

                // KIRIM OTP KE EMAIL MENGGUNAKAN PHPMAILER
                $terkirim = kirimEmailOTP($row['email'], $row['nama_lengkap'], $otp);

                if ($terkirim) {
                    $_SESSION['2fa_user_id'] = $row['id'];
                    $_SESSION['2fa_username'] = $row['username'];
                    $_SESSION['user_email'] = $row['email'];
                    $show_otp_form = true;
                } else {
                    $error = "Gagal mengirim email OTP! Periksa koneksi internet atau konfigurasi App Password SMTP.";
                    // Hapus data OTP yang terlanjur tersimpan agar user bisa coba lagi
                    mysqli_query($conn, "UPDATE users SET otp_code = NULL, otp_expiry = NULL WHERE id = '" . $row['id'] . "'");
                }

            } else {
                gagalLogin();
            }
        } else {
            gagalLogin();
        }
    }
}

function gagalLogin() {
    if (!isset($_SESSION['login_attempts'])) $_SESSION['login_attempts'] = 0;
    $_SESSION['login_attempts']++;
    global $error;
    $sisa = 3 - $_SESSION['login_attempts'];
    if ($_SESSION['login_attempts'] >= 3) {
        $_SESSION['lockout_time'] = time() + 30;
        $error = "Tunggu <span id='countdown'>30</span> detik untuk mencoba kembali.";
    } else {
        $error = "Username/Password salah! Sisa percobaan: $sisa";
    }
}

$is_2fa_stage = isset($_SESSION['2fa_user_id']) || (isset($show_otp_form) && $show_otp_form);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk - Sofyan's Library</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700&family=Merriweather:wght@400;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary: #2d231e;
            --accent: #b45309;
            --text-main: #1c1917;
            --text-muted: #78716c;
            --border: #d6d3d1;
        }
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: 'Plus Jakarta Sans', sans-serif; }
        body { 
            background: linear-gradient(rgba(45, 35, 30, 0.8), rgba(45, 35, 30, 0.8)), 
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
            box-shadow: 0 25px 50px rgba(0, 0, 0, 0.5);
            position: relative;
            border: 1px solid rgba(255, 255, 255, 0.2);
        }
        .book-container::before {
            content: ''; 
            position: absolute; 
            left: 50%; 
            top: 0; 
            bottom: 0; 
            width: 40px;
            transform: translateX(-50%);
            background: linear-gradient(to right, rgba(0,0,0,0.03), rgba(0,0,0,0.12), rgba(0,0,0,0.03));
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
            background: linear-gradient(rgba(45, 35, 30, 0.85), rgba(45, 35, 30, 0.9)), 
                        url('https://images.unsplash.com/photo-1481627834876-b7833e8f5570?auto=format&fit=crop&w=600&q=80') center/cover;
            color: white; 
            text-align: center; 
            border-right: 1px solid var(--border);
        }
        .left-page h1 { 
            font-family: 'Merriweather', serif; 
            font-size: 26px; 
            margin-bottom: 15px; 
            font-weight: 700;
            text-shadow: 0 2px 4px rgba(0,0,0,0.5);
        }
        .left-page p { 
            font-size: 13px; 
            line-height: 1.6; 
            color: #d6d3d1; 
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
        .form-group input:focus { border-color: var(--accent); box-shadow: 0 0 0 3px rgba(180, 83, 9, 0.1); }
        .toggle-password { position: absolute; right: 14px; top: 36px; cursor: pointer; color: var(--text-muted); font-size: 14px; }

        .btn { 
            width: 100%; 
            padding: 12px; 
            background: var(--accent); 
            color: white; 
            border: none; 
            border-radius: 8px; 
            font-weight: 600; 
            cursor: pointer; 
            transition: 0.2s; 
            font-size: 14px; 
        }
        .btn:hover { background: #92400e; }
        .btn:disabled { background: #d6d3d1; cursor: not-allowed; }

        .alert { background: #fef2f2; color: #dc2626; padding: 10px; font-size: 12px; border-radius: 8px; margin-bottom: 18px; text-align: center; }
        .info-box { background: #f0fdf4; color: #166534; padding: 10px; font-size: 12px; border-radius: 8px; margin-bottom: 18px; text-align: center; border: 1px solid #bbf7d0; }
        .register-link { margin-top: 18px; font-size: 13px; text-align: center; color: var(--text-muted); }
        .register-link a { color: var(--accent); text-decoration: none; font-weight: 700; }
    </style>
</head>
<body>

<div class="book-container">
    <div class="page left-page">
        <div>
            <h1><i class="fa-solid fa-book-open-reader"></i> Sofyan's Library</h1>
            <p><?php echo $is_2fa_stage ? 'Kode OTP rahasia telah dikirimkan langsung ke email terdaftar Anda.' : 'Ruang baca digital interaktif tanpa batas. Masuk dan jelajahi ribuan literasi pilihan dalam genggaman Anda.'; ?></p>
        </div>
    </div>

    <div class="page right-page">
        <?php if (!$is_2fa_stage): ?>
            <!-- FORM LOGIN PEMBACA -->
            <h2>Masuk Akun</h2>
            
            <?php if (!empty($error)): ?>
                <div class="alert"><?= $error; ?></div>
            <?php endif; ?>

            <form action="" method="POST">
                <input type="hidden" name="action" value="login">
                <div class="form-group">
                    <label>Username</label>
                    <input type="text" name="username" required <?= isset($_SESSION['lockout_time']) && time() < $_SESSION['lockout_time'] ? 'disabled' : ''; ?>>
                </div>
                <div class="form-group">
                    <label>Password (Min. 8 Karakter)</label>
                    <input type="password" name="password" id="password" minlength="8" required <?= isset($_SESSION['lockout_time']) && time() < $_SESSION['lockout_time'] ? 'disabled' : ''; ?>>
                    <i class="fa-solid fa-eye toggle-password" id="toggleBtn" onclick="togglePass()"></i>
                </div>
                <div style="text-align: right; margin-bottom: 16px;">
                    <a href="lupa_password.php" style="font-size: 12px; color: var(--accent); text-decoration: none; font-weight: 600;">Lupa kata sandi?</a>
                </div>
                <button type="submit" class="btn" id="submitBtn" <?= isset($_SESSION['lockout_time']) && time() < $_SESSION['lockout_time'] ? 'disabled' : ''; ?>>Lanjutkan</button>
            </form>
            
            <div class="register-link">Belum punya akun? <a href="register.php">Daftar di sini</a></div>

        <?php else: ?>
            <!-- FORM OTP 2FA VIA EMAIL -->
            <h2>Verifikasi Email OTP</h2>
            <p style="font-size: 12px; color: var(--text-muted); margin-bottom: 15px;">Kode 6 digit telah dikirim ke: <br><b><?= htmlspecialchars($_SESSION['user_email'] ?? 'email Anda'); ?></b></p>
            
            <div class="info-box">
                <i class="fa-solid fa-paper-plane"></i> Silakan cek kotak masuk atau folder spam email Anda.
            </div>

            <?php if (!empty($error)): ?>
                <div class="alert"><?= $error; ?></div>
            <?php endif; ?>

            <form action="" method="POST">
                <input type="hidden" name="action" value="verify_otp">
                <div class="form-group">
                    <label>Masukkan Kode OTP</label>
                    <input type="text" name="otp_code" maxlength="6" placeholder="------" style="letter-spacing: 3px; text-align: center; font-size: 16px;" autocomplete="off" required autofocus>
                </div>
                <button type="submit" class="btn">Verifikasi & Masuk</button>
            </form>
            <div class="register-link"><a href="login.php?logout=1">Batalkan / Kembali ke Login</a></div>
        <?php endif; ?>
    </div>
</div>

<script>
    function togglePass() {
        const pass = document.getElementById('password');
        const btn = document.getElementById('toggleBtn');
        if(pass) {
            pass.type = pass.type === 'password' ? 'text' : 'password';
            btn.classList.toggle('fa-eye');
            btn.classList.toggle('fa-eye-slash');
        }
    }
    <?php if (isset($_SESSION['lockout_time'])): ?>
    let t = <?= $_SESSION['lockout_time'] - time(); ?>;
    const cd = document.getElementById('countdown');
    const timer = setInterval(() => {
        t--;
        if(cd) cd.innerText = t;
        if(t <= 0) { clearInterval(timer); window.location.reload(); }
    }, 1000);
    <?php endif; ?>
</script>
</body>
</html>