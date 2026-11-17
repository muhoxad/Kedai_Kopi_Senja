<?php
session_start();
require_once 'koneksi.php'; //menghubungkan ke database

//hanya manager yang akses halaman ini
if (!isset($_SESSION['username']) || $_SESSION['peran'] !== 'Manajer') {
    header("Location: login.php");
    exit();
}

//mengambil data bahan baku 
$bahan_menipis_list = [];
$query = "SELECT id, nama AS nama_bahan, stok, batas_minimum, satuan_dasar AS satuan
          FROM bahan_baku
          WHERE stok <= batas_minimum
          ORDER BY stok ASC";

$result = mysqli_query($database, $query);

if ($result) {
    while ($row = mysqli_fetch_assoc($result)) {
        $bahan_menipis_list[] = $row;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manager Kedai Kopi Senja</title>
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
            overflow: hidden;
        }

        /* Sidebar Navigasi */
        .sidebar {
            width: 250px;
            background-color: #2c221e;
            padding: 20px;
            display: flex;
            flex-direction: column;
            box-shadow: 2px 0 5px rgba(0, 0, 0, 0.1);
            height: 100vh;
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
            height: 100vh;
        }
        .header-top {
            margin-bottom: 20px;
        }
        .section-title {
            font-size: 24px;
            font-weight: bold;
            color: #2c221e;
        }
        .section-desc {
            font-size: 13px;
            color: #666;
            margin-top: 4px;
        }

        /* Tabel Bahan Menipis */
        table {
            width: 100%;
            border-collapse: collapse;
            background-color: #fff;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
            border: 1px solid #e8e0d5;
            margin-top: 20px;
        }
        th, td {
            padding: 12px 16px;
            font-size: 14px;
            border-bottom: 1px solid #eee;
        }
        th {
            background-color: #f4efe6;
            color: #2c221e;
            font-weight: bold;
            text-transform: uppercase;
            font-size: 12px;
            letter-spacing: 0.5px;
            text-align: left;
        }
        tr:hover {
            background-color: #faf8f5;
        }
        .text-center {
            text-align: center;
        }
        .badge-warning {
            background-color: #e67e22;
            color: white;
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 12px;
            font-weight: bold;
        }
    </style>
</head>
<body>
    <!-- tampilan sidebar -->
    <div class="sidebar">
        <div class="brand-header">
            <img src="../asset/logo_senja.png" alt="Logo Kedai Kopi Senja">
            <span>Manager kopi</span>
        </div>

        <ul>
            <li><a href="menu.php">Menu</a></li>
            <li><a href="bahan.php">Bahan</a></li>
            <li><a href="stok_masuk.php">Stok Masuk</a></li>
            <li><a href="laporan_penjualan.php">Laporan Penjualan</a></li>
            <li><a href="bahan_menipis.php" class="active">Bahan Menipis</a></li>
            <li><a href="margin_menu.php">Margin Menu</a></li>
            <li><a href="ganti_password.php">Ganti Password</a></li>
        </ul>
        <a href="logout.php" class="logout-button">Keluar</a>
    </div>

    <!-- tampilan utama -->
    <div class="main-content">
        <div class="header-top">
            <div class="section-title">Peringatan Bahan Menipis</div>
            <div class="section-desc">Daftar bahan baku yang stoknya sudah mencapai batas atau dibawah minimum</div>
        </div>

        <!-- tampilan data bahan menu -->
         <table>
            <thead>
                <tr>
                    <th>No</th>
                    <th>Nama Bahan</th>
                    <th>Stok Saat Ini</th>
                    <th>Batas Minimum</th>
                    <th>Satuan</th>
                    <th class="text-center">Status</th>
                </tr>
            </thead>
            <tbody>
                <?php 
                // Cek apakah array data bahan menipis tidak kosong
                if (!empty($bahan_menipis_list)): 
                    $no = 1;
                    foreach ($bahan_menipis_list as $row): 
                ?>
                        <tr>
                            <td><?php echo $no++; ?></td>
                            <td><strong><?php echo htmlspecialchars($row['nama_bahan']); ?></strong></td>
                            <td><?php echo htmlspecialchars($row['stok']); ?></td>
                            <td><?php echo htmlspecialchars($row['batas_minimum']); ?></td>
                            <td><?php echo htmlspecialchars($row['satuan']); ?></td>
                            <td class="text-center">
                                <span class="badge-warning">Menipis</span>
                            </td>
                        </tr>
                <?php 
                    endforeach; 
                else: 
                ?>
                    <!-- Ditampilkan jika tidak ada bahan yang stoknya di bawah batas minimum -->
                    <tr>
                        <td colspan="6" style="text-align: center; color: #777;">Belum ada data bahan menipis</td>
                    </tr>
                <?php endif; ?>
            </tbody>
         </table>
    </div>
    
</body>
</html>