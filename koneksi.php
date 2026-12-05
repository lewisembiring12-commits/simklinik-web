<?php
$host = "localhost";
$port = 3306; // Sesuaikan jika port MySQL XAMPP Anda berbeda (misal 3307)
$user = "root";
$pass = "";
$db   = "db_klinik";

$conn = mysqli_connect($host, $user, $pass, $db, $port);
if (!$conn) {
    die("Koneksi ke database db_klinik gagal: " . mysqli_connect_error());
}
mysqli_set_charset($conn, "utf8mb4");

function rupiah($angka) {
    return "Rp " . number_format((float)$angka, 0, ',', '.');
}

function e($str) {
    return htmlspecialchars((string)$str, ENT_QUOTES, 'UTF-8');
}
?>