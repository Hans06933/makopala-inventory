<?php
session_start();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['aksi'])) {
    $id_alat = (int)$_POST['id_alat'];
    $jumlah  = (int)$_POST['jumlah'];
    $aksi    = $_POST['aksi'];

    if (!isset($_SESSION['keranjang'])) {
        $_SESSION['keranjang'] = [];
    }

    if ($aksi === 'tambah') {
        // Jika sudah ada di keranjang, tambahkan jumlahnya
        if (isset($_SESSION['keranjang'][$id_alat])) {
            $_SESSION['keranjang'][$id_alat] += $jumlah;
        } else {
            $_SESSION['keranjang'][$id_alat] = $jumlah;
        }
    } elseif ($aksi === 'hapus') {
        unset($_SESSION['keranjang'][$id_alat]);
    } elseif ($aksi === 'kosongkan') {
        $_SESSION['keranjang'] = [];
    }
}

// Kembali ke halaman katalog
header("Location: peralatan.php");
exit;
?>