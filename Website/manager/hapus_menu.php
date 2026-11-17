<?php
session_start();
require_once 'koneksi.php';

// Memastikan hanya manajer yang bisa mengakses
if (!isset($_SESSION['username']) || $_SESSION['peran'] !== 'Manajer') {
    header("Location: login.php");
    exit();
}

// Mengecek apakah parameter ID ada di URL
if (isset($_GET['id'])) {
    $id = intval($_GET['id']);

    if ($id > 0) {
        // 1. Hapus terlebih dahulu data resep yang terkait dengan menu ini (untuk menjaga integritas database)
        mysqli_query($database, "DELETE FROM resep WHERE menu_id = $id");

        // 2. Hapus data menu utamanya
        $query_hapus = "DELETE FROM menu WHERE id = $id";
        $execute = mysqli_query($database, $query_hapus);

        if ($execute) {
            // Berhasil dihapus, arahkan kembali ke halaman menu dengan pesan sukses (opsional)
            header("Location: menu.php?status=sukses_hapus");
            exit();
        } else {
            echo "Gagal menghapus menu: " . mysqli_error($database);
        }
    } else {
        header("Location: menu.php");
        exit();
    }
} else {
    header("Location: menu.php");
    exit();
}
?>