<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require 'phpmailer/PHPMailer.php';
require 'phpmailer/SMTP.php';
require 'phpmailer/Exception.php';

function kirimEmailOTP($tujuan_email, $nama_penerima, $otp_code) {
    $mail = new PHPMailer(true);

    try {
        // Konfigurasi Server SMTP Gmail
        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com';
        $mail->SMTPAuth   = true;
        $mail->Username   = 'psofyant@gmail.com';       // <-- Ganti dengan email Gmail kamu
        $mail->Password   = 'eygruwckiipzeffa';        // <-- Ganti dengan App Password 16 digit dari Google
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = 587;

        // Pengirim & Penerima
        $mail->setFrom('email_kamu@gmail.com', "Sofyan's Library");
        $mail->addAddress($tujuan_email, $nama_penerima);

        // Isi Pesan Email (Format HTML)
        $mail->isHTML(true);
        $mail->Subject = 'Kode Verifikasi OTP - Sofyan\'s Library';
        $mail->Body    = "
            <div style='font-family: Arial, sans-serif; padding: 20px; color: #333;'>
                <h2 style='color: #b45309;'>Sofyan's Library - Keamanan 2FA</h2>
                <p>Halo <b>{$nama_penerima}</b>,</p>
                <p>Berikut adalah kode verifikasi (OTP) untuk masuk ke akun Anda:</p>
                <div style='background: #fbf9f5; padding: 15px; font-size: 24px; font-weight: bold; letter-spacing: 5px; color: #b45309; text-align: center; border-radius: 8px; border: 1px solid #d6d3d1;'>
                    {$otp_code}
                </div>
                <p style='margin-top: 15px; font-size: 12px; color: #78716c;'>Kode ini bersifat rahasia dan berlaku selama 5 menit ke depan.</p>
            </div>
        ";

        $mail->send();
        return true; // Berhasil terkirim ke email
    } catch (Exception $e) {
        return false; // Gagal terkirim
    }
}
?>