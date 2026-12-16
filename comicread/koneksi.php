<?php
// Sesuaikan kredensial MySQL lokal bila diperlukan.
$koneksi = mysqli_connect("localhost", "root", "", "comicread");
if (!$koneksi) {
    die("Koneksi database gagal: " . mysqli_connect_error());
}
mysqli_set_charset($koneksi, "utf8mb4");
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>
