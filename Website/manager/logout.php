<?php
/* =========================================================================
   BAGIAN: PHP BACKEND (LOGIKA LOGOUT / KELUAR SISTEM)
   ========================================================================= */

// 1. Memulai sesi PHP
// Wajib dipanggil agar sistem mengenali sesi yang sedang berjalan saat ini.
session_start();

// 2. Menghapus semua variabel sesi yang terdaftar (seperti username dan peran)
$_SESSION = array();

// 3. Menghancurkan sesi secara total di sisi server
session_destroy();

// 4. Mengarahkan (redirect) pengguna kembali ke halaman login setelah berhasil keluar
header("Location: login.php");
exit();
?>