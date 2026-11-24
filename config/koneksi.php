<?php
/**
 * File Konfigurasi Database - MAKOPALA Universitas Budi Luhur
 * Path: config/koneksi.php
 */

$host     = "localhost";
$user     = "root";
$password = ""; // Sesuaikan dengan password MySQL Anda jika ada
$database = "db_makopala";

// Membuat koneksi menggunakan MySQLi
$koneksi = mysqli_connect($host, $user, $password, $database);

// Cek koneksi
if (!$koneksi) {
    die("Koneksi ke Database Gagal: " . mysqli_connect_error());
}

// Set charset UTF-8 agar karakter khusus/emoji tersimpan dengan baik
mysqli_set_charset($koneksi, "utf8");
?>