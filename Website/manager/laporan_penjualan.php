<?php
session_start();
require_once 'koneksi.php';

// hanya manager mengakses tampilan ini
if (!isset($_SESSION['username']) || $_SESSION['peran'] !== 'Manajer') {
    header("Location: login.php");
    exit();
}
// tanggal mulai dan tanggal selesai datanya
$tanggal_mulai = date('Y-m-01');
$tanggal_selesai = date('Y-m-d');

//klik tombol "tampilkan" akan mengambil nilai tanggal awal dan akhir
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $tanggal_mulai = $_POST['dari'] ?? $tanggal_mulai;
    $tanggal_selesai = $_POST['mulai'] ?? $tanggal_selesai;
}

//mengambil data nama menu, total porsi terjual,dan total pendapatan
$laporan_list = [];
$query = "SELECT
            menu.nama_menu,
            SUM(detail_transaksi.jumlah) AS total_porsi,
            SUM(detail_transaksi.subtotal) As total_pendapatan
        FROM detail_transaksi
        JOIN transaksi ON detail_transaksi.transaksi_id = transaksi.id
        JOIN menu ON detail_transaksi.menu_id = menu.id
        WHERE transaksi.tanggal_waktu BETWEEN '$tanggal_mulai 00:00:00' AND '$tanggal_selesai 23:59:59'
        GROUP BY menu.id
        ORDER BY total_pendapatan DESC
";

// menjalankan query ke database
$result = mysqli_query($database, $query);

//mengambil hasil data baris per baris
if ($result) {
    while ($row = mysqli_fetch_assoc($result)) {
        $laporan_list[] = $row;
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

        /* Sidebar Navigasi - Seragam */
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

        /* Filter Box Sesuai Mockup PDF */
        .filter-form {
            display: flex;
            align-items: flex-end;
            gap: 15px;
            margin-bottom: 25px;
        }
        .filter-group {
            display: flex;
            flex-direction: column;
            gap: 5px;
        }
        .filter-group label {
            font-size: 12px;
            font-weight: bold;
            color: #444;
        }
        .filter-group input[type="date"] {
            padding: 8px 12px;
            border: 1px solid #ccc;
            border-radius: 4px;
            background-color: #fff;
            font-size: 13px;
        }
        .btn-tampilkan {
            background-color: #b86b35;
            color: #fff;
            border: none;
            padding: 9px 16px;
            border-radius: 4px;
            font-weight: bold;
            cursor: pointer;
            transition: 0.3s;
            font-size: 13px;
        }
        .btn-tampilkan:hover {
            background-color: #a05929;
        }

        /* Tabel Laporan Penjualan */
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
        .text-right {
            text-align: right;
        }
    </style>
</head>
<body>

    <!--  halaman sidebar -->
    <div class="sidebar">
        <div class="brand-header">
            <img src="../asset/logo_senja.png" alt="Logo Kedai Kopi Senja">
            <span>Manager Kopi</span>
        </div>
    

        <ul>
            <li><a href="menu.php">Menu</a></li>
            <li><a href="bahan.php">Bahan</a></li>
            <li><a href="stok_masuk.php">Stok Masuk</a></li>
            <li><a href="laporan_penjualan.php" class="active">Laporan Penjualan</a></li>
            <li><a href="bahan_menipis.php">Bahan Menipis</a></li>
            <li><a href="margin_menu.php">Margin Menu</a></li>
            <li><a href="ganti_password.php">Ganti Password</a></li>
        </ul>
            <a href="logout.php" class="logout-buton">Keluar</a>
    </div>

    <!-- halaman utama -->
    <div class="main-content">
        <div class="header-top">
            <div class="section-title">Laporan Penjualan</div>
            <div class="section-dec">Penjualan permenu</div>
        </div>

        <!-- Tanggal masuknya Penjualan -->
        <form method="POST" action="" class="filter-form">
            <div class="filter-group">
                <label for="dari">Dari</label>
                <input type="date" id="dari" name="dari" value="2026-11-01">
            </div>
            <div class="filter-group">
                <label for="sampai">Sampai</label>
                <input type="date" id="sampai" name="sampai" value="2026-11-16">
            </div>
            <button type="submit" class="btn-tampilkan">Tampilkan</button>
        </form>

        <!-- nama tabel Laporan Penjualan -->
         <table>
            <thead>
                <tr>
                    <th>Menu</th>
                    <th class="text-center">Porsi Terjual</th>
                    <th class="text-right">Pendapatan</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($laporan_list)): ?> <!-- mengecek data laporan tersedia atau tidak -->
                    <!-- melakukan perulangan untuk mencetak baris data -->
                    <?php foreach ($laporan_list as $row): ?>
                        <tr>
                            <!-- menampikan nama menu -->
                            <td><strong><?php echo htmlspecialchars($row['nama_menu']); ?></strong></td>
                            <!-- menampikan total porsi terjual -->
                            <td class="text-center"><?php echo number_format($row['total_porsi'], 0, ',', '.'); ?></td>
                            <!-- menampikan total pendapatan -->
                            <td class="text-right">Rp <?php echo number_format($row['total_pendapatan'], 0, ',', '.'); ?></td> 
                        </tr>
                    <?php endforeach; ?> <!-- mengakhiri perulangan -->
                    <php else: ?>
                        <!-- jika tidak ada data maka muncul text ini -->
                        <tr>
                            <td colspan="3" style="text-align: center; color: #777;">Tidak ada data penjualan saat ini</td>
                        </tr>
                    <?php endif; ?>  <!-- mengakhiri pengecekan  -->
            </tbody>
         </table>
    </div>

</body>
</html>