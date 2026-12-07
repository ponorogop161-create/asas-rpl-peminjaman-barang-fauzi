
<?php

// Konfigurasi URL utama aplikasi
define('BASE_URL', 'http://localhost/peminjaman_barang/');

// Nama aplikasi
define('APP_NAME', 'SIPINJAM');

// Zona waktu
date_default_timezone_set('Asia/Jakarta');

// Memuat koneksi database
require_once __DIR__ . '/koneksi.php';

// Memuat fungsi autentikasi
require_once __DIR__ . '/auth.php';

// Fungsi keamanan output
function e($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

// Format mata uang rupiah
function rupiah($angka)
{
    return 'Rp ' . number_format((float) $angka, 0, ',', '.');
}
