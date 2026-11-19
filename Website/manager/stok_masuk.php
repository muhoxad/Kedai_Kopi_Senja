<?php
// 1. Memulai sesi login pengguna
session_start();

// 2. Menghubungkan ke file koneksi database
require_once 'koneksi.php';

// 3. Mengecek apakah yang akses benar-benar Manajer
if (!isset($_SESSION['username']) || $_SESSION['peran'] !== 'Manajer') {
    header("Location: login.php");
    exit();
}

// 4. Menyiapkan variabel penampung pesan sukses atau error
$pesan = "";
$error = "";

// 5. Mengecek apakah form dikirim menggunakan metode POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $bahan_id     = intval($_POST['bahan_id']);     // Mengambil ID bahan yang dipilih
    $jumlah_masuk = floatval($_POST['jumlah_masuk']); // Mengambil jumlah stok yang dimasukkan

    // 6. Validasi sederhana: pastikan bahan dipilih dan jumlahnya lebih dari 0
    if ($bahan_id > 0 && $jumlah_masuk > 0) {
        
        // 7. Perintah SQL untuk menambahkan stok lama dengan stok baru di tabel 'bahan_baku'
        $query_update = "UPDATE bahan_baku SET stok = stok + $jumlah_masuk WHERE id = $bahan_id";
        $execute = mysqli_query($database, $query_update);

        if ($execute) {
            $pesan = "Stok berhasil ditambahkan!";
        } else {
            $error = "Gagal menambahkan stok: " . mysqli_error($database);
        }
    } else {
        $error = "Silakan pilih bahan dan masukkan jumlah stok dengan benar.";
    }
}

// 8. Mengambil daftar bahan baku dari database untuk ditampilkan ke dalam pilihan (dropdown)
$bahan_list = [];
$result_bahan = mysqli_query($database, "SELECT id, nama, satuan_dasar, stok FROM bahan_baku ORDER BY nama ASC");
if ($result_bahan) {
    while ($row = mysqli_fetch_assoc($result_bahan)) {
        $bahan_list[] = $row;
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manager Kopi - Stok Masuk</title>
    <style>
        /* Pengaturan Tampilan CSS Dasar */
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        body {
            display: flex;
            height: 100vh;
            background-color: #f7f3ec;
        }
        .sidebar {
            width: 250px;
            background-color: #2c221e;
            padding: 20px;
            display: flex;
            flex-direction: column;
            box-shadow: 2px 0 5px rgba(0, 0, 0, 0.1);
        }
        .brand-header {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 30px;
        }
        .brand-header img {
            width: 40px;
            height: 40px;
            object-fit: contain;
        }
        .brand-header span {
            font-size: 18px;
            font-weight: bold;
            color: #fff;
        }
        .sidebar ul {
            list-style-type: none;
            display: flex;
            flex-direction: column;
            gap: 8px;
            flex: 1;
        }
        .sidebar a {
            text-decoration: none;
            color: #ccc;
            font-size: 14px;
            padding: 10px 12px;
            border-radius: 6px;
            transition: 0.3s;
            display: block;
        }
        .sidebar a:hover, .sidebar a.active {
            background-color: #b86b35;
            color: #fff;
        }
        .logout-button {
            display: block;
            padding: 10px;
            background-color: #c0392b;
            color: #fff;
            text-align: center;
            border-radius: 6px;
            text-decoration: none;
            font-size: 14px;
        }
        .main-content {
            flex: 1;
            padding: 30px;
            background-color: #f7f3ec;
            overflow-y: auto;
        }
        .section-title {
            font-size: 24px;
            font-weight: bold;
            color: #2c221e;
            margin-bottom: 20px;
        }
        .card {
            background-color: #fff;
            padding: 25px;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
            border: 1px solid #e8e0d5;
            max-width: 600px;
        }
        .form-group {
            margin-bottom: 15px;
        }
        label {
            display: block;
            font-weight: bold;
            margin-bottom: 6px;
            color: #2c221e;
            font-size: 14px;
        }
        select, input[type="number"] {
            width: 100%;
            padding: 10px;
            border: 1px file solid #ccc;
            border: 1px solid #ccc;
            border-radius: 6px;
            font-size: 14px;
            background-color: #fff;
        }
        .btn-submit {
            background-color: #b86b35;
            color: #fff;
            padding: 10px 20px;
            border: none;
            border-radius: 6px;
            font-weight: bold;
            cursor: pointer;
            transition: 0.3s;
            font-size: 14px;
        }
        .btn-submit:hover {
            background-color: #a05929;
        }
        .alert-success {
            background-color: #d4edda;
            color: #155724;
            padding: 10px;
            border-radius: 6px;
            margin-bottom: 15px;
            font-size: 14px;
        }
        .alert-error {
            background-color: #f8d7da;
            color: #721c24;
            padding: 10px;
            border-radius: 6px;
            margin-bottom: 15px;
            font-size: 14px;
        }
    </style>
</head>
<body>

    <!-- Sidebar Kiri -->
    <div class="sidebar">
        <div class="brand-header">
            <img src="../asset/logo_senja.png" alt="Logo Kedai Kopi Senja">
            <span>Manager Kopi</span>
        </div>

        <ul>    
            <li><a href="menu.php">Menu</a></li>
            <li><a href="bahan.php">Bahan</a></li>
            <li><a href="stok_masuk.php" class="active">Stok Masuk</a></li>
            <li><a href="laporan_penjualan.php">Laporan Penjualan</a></li>
            <li><a href="bahan_menipis.php">Bahan Menipis</a></li>
            <li><a href="margin_menu.php">Margin Menu</a></li>
            <li><a href="ganti_password.php">Ganti Password</a></li>
        </ul>
        <a href="logout.php" class="logout-button">Keluar</a>
    </div>

    <!-- Konten Utama Kanan -->
    <div class="main-content">
        <div class="section-title">Form Input Stok Masuk</div>

        <div class="card">
            <!-- 9. Menampilkan pesan sukses jika stok berhasil ditambah -->
            <?php if (!empty($pesan)): ?>
                <div class="alert-success"><?php echo $pesan; ?></div>
            <?php endif; ?>

            <!-- 10. Menampilkan pesan error jika ada kesalahan input -->
            <?php if (!empty($error)): ?>
                <div class="alert-error"><?php echo $error; ?></div>
            <?php endif; ?>

            <!-- Form untuk memilih bahan dan mengisi jumlah stok masuk -->
            <form action="" method="POST">
                <div class="form-group">
                    <label for="bahan_id">Pilih Bahan Baku:</label>
                    <select name="bahan_id" id="bahan_id" required>
                        <option value="">-- Pilih Bahan Baku --</option>
                        
                        <?php 
                        // 11. Perulangan menampilkan data bahan baku ke dalam pilihan dropdown
                        foreach ($bahan_list as $b): 
                        ?>
                            <option value="<?php echo $b['id']; ?>">
                                <?php echo htmlspecialchars($b['nama']); ?> (Stok Saat Ini: <?php echo $b['stok']; ?> <?php echo $b['satuan_dasar']; ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="jumlah_masuk">Jumlah Stok Masuk:</label>
                    <input type="number" step="any" name="jumlah_masuk" id="jumlah_masuk" placeholder="Contoh: 500" required>
                </div>

                <button type="submit" class="btn-submit">Simpan Stok Masuk</button>
            </form>
        </div>
    </div>

</body>
</html>