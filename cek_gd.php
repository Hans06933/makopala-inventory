<?php
if (extension_loaded('gd')) {
    echo "GD AKTIF - Masalah teratasi!";
} else {
    echo "GD TIDAK AKTIF - Cek kembali php.ini Anda.";
}