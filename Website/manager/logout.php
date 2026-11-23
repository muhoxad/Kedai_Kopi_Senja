<?php

session_start();

//  Menghapus semua variabel sesi yang terdaftar (seperti username dan peran)
$_SESSION = array();

//  Menghancurkan sesi secara total di sisi server
session_destroy();

// Mengarahkan  pengguna kembali ke halaman login setelah berhasil keluar
header("Location: login.php");
exit();
?>