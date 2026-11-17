<?php
session_start();
require_once 'koneksi.php'; //menghubungkan ke database

//mengecek apakah sudah login dan peranya sudah sesuai
if (!isset($_SESSION['username']) || $_SESSION['peran'] !== 'Manajer') {
    header("Location: login.php");
    exit();
}

// mengambil data menu di database
$menu_list = [];
$query = "SELECT * FROM menu ORDER BY id DESC";
$result = mysqli_query($database, $query);

if ($result) {
    while ($row = mysqli_fetch_assoc($result)) { //melakukan perurangan 
        $menu_list[] = $row; //memasukan data menu kedalam array

    }
}

?>

<!DOCTYPE html>
<html lang="id">
    <head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manager Kopi - Kelola Menu</title>
    <style>
        /* Reset CSS & Font Utama */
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

        /* Sidebar Navigasi */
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
            transition: background-color 0.3s;
            font-size: 14px;
        }
        .logout-button:hover {
            background-color: #a93226;
        }

        /* Konten Utama */
        .main-content {
            flex: 1;
            padding: 30px;
            background-color: #f7f3ec;
            overflow-y: auto;
        }
        .header-top {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }
        .section-title {
            font-size: 24px;
            font-weight: bold;
            color: #2c221e;
        }
        .btn-primary {
            background-color: #b86b35;
            color: #fff;
            padding: 10px 16px;
            border: none;
            border-radius: 6px;
            font-weight: bold;
            cursor: pointer;
            transition: 0.3s;
            font-size: 13px;
            text-decoration: none;
            
        }
        .btn-primary:hover {
            background-color: #a05929;
            
        }

        /* Tabel Menu */
        table {
            width: 100%;
            border-collapse: collapse;
            background-color: #fff;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
            border: 1px solid #e8e0d5;
        }
        th, td {
            padding: 12px 16px;
            text-align: left;
            font-size: 14px;
            border-bottom: 1px solid #eee;
        }
        th {
            background-color: #f4efe6;
            color: #2c221e;
            font-weight: bold;
        }
        tr:hover {
            background-color: #faf8f5;
        }
        .btn-table {
            padding: 6px 12px;
            border-radius: 4px;
            border: 1px solid #ccc;
            background: #fff;
            cursor: pointer;
            font-size: 12px;
            transition: 0.2s;
        }
        .btn-table:hover {
            background: #eee;
        }
    </style>
</head>
<body>

    <!-- tampilan sidebar -->
    <div class="sidebar">
        <div class="brand-header">
            <img src="../asset/logo_senja.png" alt="Logo Kedai Kopi Senja">
            <span>Manager Kopi</span>
        </div>

        <ul>
            <li><a href="menu.php" class="active">Menu</a></li>
            <li><a href="bahan.php">Bahan</a></li>
            <li><a href="stok_masuk.php">Stok Masuk</a></li>
            <li><a href="laporan_penjualan.php">Laporan Penjualan</a></li>
            <li><a href="bahan_menipis.php">Bahan Menipis</a></li>
            <li><a href="margin_menu.php">Margin Menu</a></li>
            <li><a href="ganti_password.php">Ganti Password</a></li>
        </ul>
        <a href="logout.php" class="logout-button">Keluar</a>
    </div>

    <!-- tampilan Utama -->
    <div class="main-content">
        <div class="header-top">
            <div class="section-title">Kelola Menu</div>
            <a href="tambah_menu.php" class="btn-primary">+ Tambah Menu</a>
        </div>
        
        <!-- tabel menu -->
        <table>
            <thead>
                <tr>
                    <th>No</th>
                    <th>Nama Menu</th>
                    <th>Kategori</th>
                    <th>Harga Jual</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody id="tabel-menu-body">

             <!-- mengecek menu ada isinya atau tidak -->
                <?php if (!empty($menu_list)): ?>
                <?php $no = 1; foreach ($menu_list as $m): ?>
                    <tr>
                        <td><?php echo $no++; ?></td>  <!-- menampilkan nomor urut -->
                       <td><strong><?php echo htmlspecialchars($m['nama_menu'] ?? '-'); ?></strong></td>  <!-- menampilkan nama menunya -->
                        <td><?php echo htmlspecialchars($m['kategori'] ?? '-'); ?></td>  <!-- menampikan kategori -->
                        <td>Rp <?php echo number_format($m['harga_jual'] ?? 0, 0, ',', '.'); ?></td>  <!-- menampilkan harga -->
                         
                        <!-- tombol -->
                        <td>
                            <a href="edit_menu.php?id=<?php echo $m['id']; ?>" class="btn-table">Edit</a>
                            <a href="hapus_menu.php?id=<?php echo $m['id']; ?>" class="btn-table" style="color: #c0392b;" onclick="return confirm('Yakin ingin menghapus menu ini?')">Hapus</a>
                        </td>

                    </tr>
                    <?php endforeach; ?>  <!-- mengambil perurangan -->
                <?php else: ?>

                    <!-- jika database kosong memunculkan ini -->
                    <tr>
                        <td colspan="5" style="text-align: center; color: #777;">Belum ada data menu.</td>
                    </tr>
                <?php endif; ?>   <!-- mengakhiri pengecekan--> 
               
            </tbody>
        </table>  
    </div>

</body>
</html>