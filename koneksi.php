<?php
$host = "localhost";
$user = "root";          // Ganti 'user_perpus' menjadi 'root' jika menggunakan akun bawaan XAMPP
$pass = "";              // Kosongkan jika XAMPP tidak pakai password
$db   = "perpus_digital";

$conn = mysqli_connect($host, $user, $pass, $db);

if (!$conn) {
    die("Koneksi database gagal: " . mysqli_connect_error());
}
?>