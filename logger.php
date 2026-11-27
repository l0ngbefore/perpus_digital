<?php
function catat_log($conn, $username, $aktivitas) {
    $stmt = mysqli_prepare($conn, "INSERT INTO activity_logs (username, aktivitas) VALUES (?, ?)");
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, "ss", $username, $aktivitas);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
    }
}
?>