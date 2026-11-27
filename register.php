<?php
session_start();
include 'koneksi.php';
include 'logger.php';

$pesan = "";
$tipe = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $nama_lengkap = trim($_POST['nama_lengkap'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($nama_lengkap) || empty($username) || empty($email) || empty($password)) {
        $pesan = "Semua kolom wajib diisi!";
        $tipe = "danger";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $pesan = "Format email tidak valid!";
        $tipe = "danger";
    } elseif (strlen($password) < 8) {
        $pesan = "Password minimal harus 8 karakter!";
        $tipe = "danger";
    } else {
        // Cek apakah username atau email sudah terdaftar
        $stmt_cek = mysqli_prepare($conn, "SELECT username FROM users WHERE username = ? OR email = ?");
        mysqli_stmt_bind_param($stmt_cek, "ss", $username, $email);
        mysqli_stmt_execute($stmt_cek);
        mysqli_stmt_store_result($stmt_cek);

        if (mysqli_stmt_num_rows($stmt_cek) > 0) {
            $pesan = "Username atau Email sudah digunakan oleh akun lain!";
            $tipe = "danger";
        } else {
            $password_hash = password_hash($password, PASSWORD_DEFAULT);
            $role_default = 'user';
            $foto_default = 'uploads/default.png';

            // Insert data baru termasuk kolom email
            $stmt_ins = mysqli_prepare($conn, "INSERT INTO users (nama_lengkap, username, email, password, role, foto) VALUES (?, ?, ?, ?, ?, ?)");
            mysqli_stmt_bind_param($stmt_ins, "ssssss", $nama_lengkap, $username, $email, $password_hash, $role_default, $foto_default);

            if (mysqli_stmt_execute($stmt_ins)) {
                $pesan = "Registrasi berhasil! Silakan masuk dengan akun Anda.";
                $tipe = "success";
                catat_log($conn, $username, "Mendaftarkan akun baru dengan email: " . $email);
            } else {
                $pesan = "Gagal mendaftarkan akun ke database.";
                $tipe = "danger";
            }
            mysqli_stmt_close($stmt_ins);
        }
        mysqli_stmt_close($stmt_cek);
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Akun - Sofyan's Library</title>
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
            width: 880px; 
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
            padding: 40px; 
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
            margin-bottom: 16px; 
            font-size: 20px; 
        }

        .form-group { margin-bottom: 12px; position: relative; text-align: left; }
        .form-group label { display: block; font-size: 11px; font-weight: 700; color: var(--primary); margin-bottom: 4px; text-transform: uppercase; letter-spacing: 0.5px; }
        .form-group input { 
            width: 100%; 
            padding: 9px 12px; 
            border: 1px solid var(--border); 
            border-radius: 8px; 
            font-size: 13px; 
            outline: none; 
            background: #fbf9f5; 
            transition: 0.2s; 
        }
        .form-group input:focus { border-color: var(--accent); box-shadow: 0 0 0 3px rgba(180, 83, 9, 0.1); }
        .toggle-password { position: absolute; right: 14px; top: 32px; cursor: pointer; color: var(--text-muted); font-size: 13px; }

        .btn { 
            width: 100%; 
            padding: 11px; 
            background: var(--accent); 
            color: white; 
            border: none; 
            border-radius: 8px; 
            font-weight: 600; 
            cursor: pointer; 
            transition: 0.2s; 
            font-size: 13px; 
            margin-top: 4px;
        }
        .btn:hover { background: #92400e; }

        .alert-success { background: #ecfdf5; color: #047857; padding: 10px; font-size: 12px; border-radius: 8px; margin-bottom: 14px; text-align: center; }
        .alert-danger { background: #fef2f2; color: #dc2626; padding: 10px; font-size: 12px; border-radius: 8px; margin-bottom: 14px; text-align: center; }
        .login-link { margin-top: 14px; font-size: 12px; text-align: center; color: var(--text-muted); }
        .login-link a { color: var(--accent); text-decoration: none; font-weight: 700; }
    </style>
</head>
<body>

<div class="book-container">
    <div class="page left-page">
        <div>
            <h1><i class="fa-solid fa-book-open-reader"></i> Sofyan's Library</h1>
            <p>Daftarkan akun Anda sekarang untuk menikmati akses peminjaman buku digital dan e-reader interaktif secara lengkap.</p>
        </div>
    </div>

    <div class="page right-page">
        <h2>Pendaftaran Akun</h2>
        
        <?php if (!empty($pesan)): ?>
            <div class="alert-<?= $tipe; ?>"><?= $pesan; ?></div>
        <?php endif; ?>

        <form action="" method="POST">
            <div class="form-group">
                <label>Nama Lengkap</label>
                <input type="text" name="nama_lengkap" placeholder="Nama lengkap Anda..." required>
            </div>
            <div class="form-group">
                <label>Username</label>
                <input type="text" name="username" placeholder="Username unik..." required>
            </div>
            <div class="form-group">
                <label>Email Aktif</label>
                <input type="email" name="email" placeholder="alamat@email.com..." required>
            </div>
            <div class="form-group">
                <label>Password (Min. 8 Karakter)</label>
                <input type="password" name="password" id="password" placeholder="Minimal 8 karakter..." minlength="8" required>
                <i class="fa-solid fa-eye toggle-password" id="toggleBtn" onclick="togglePass()"></i>
            </div>
            <button type="submit" class="btn">Daftar Sekarang</button>
        </form>
        
        <div class="login-link">Sudah punya akun? <a href="login.php">Masuk di sini</a></div>
    </div>
</div>

<script>
    function togglePass() {
        const pass = document.getElementById('password');
        const btn = document.getElementById('toggleBtn');
        pass.type = pass.type === 'password' ? 'text' : 'password';
        btn.classList.toggle('fa-eye');
        btn.classList.toggle('fa-eye-slash');
    }
</script>
</body>
</html>