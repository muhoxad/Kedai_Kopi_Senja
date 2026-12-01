<?php
// 1. Memulai sesi login pengguna
session_start();
require_once 'koneksi.php'; // Menghubungkan ke database

// Cek apakah sudah login sebagai Manajer
if (!isset($_SESSION['username']) || $_SESSION['peran'] !== 'Manajer') {
    header("Location: login.php");
    exit();
}

// Ambil daftar menu
$query_menu = "SELECT * FROM menu ORDER BY nama_menu ASC";
$result_menu = mysqli_query($database, $query_menu);
$menu_list = [];

if ($result_menu) {
    while ($m = mysqli_fetch_assoc($result_menu)) {
        $kode_menu = !empty($m['kode']) ? $m['kode'] : 'MNU-' . str_pad($m['id'], 3, '0', STR_PAD_LEFT);
        $nama_menu = $m['nama_menu'];

        // Ambil resep untuk menu ini
        $query_resep = "SELECT r.*, b.harga_per_satuan, b.satuan_dasar 
                        FROM resep r 
                        JOIN bahan_baku b ON r.nama_bahan = b.nama 
                        WHERE r.kode_menu = '$kode_menu'";
        $result_resep = mysqli_query($database, $query_resep);

        $total_hpp = 0;
        if ($result_resep) {
            // Menghitung total HPP berdasarkan takaran resep dikali harga bahan per satuan
            while ($r = mysqli_fetch_assoc($result_resep)) {
                $takaran = floatval($r['takaran']);
                $satuan_resep = strtolower(trim($r['satuan']));
                $harga_satuan = floatval($r['harga_per_satuan']);
                $satuan_dasar = strtolower(trim($r['satuan_dasar']));

                // Faktor konversi satuan resep ke satuan dasar bahan baku dengan PENGAMAN (Safeguard)
                $faktor = 1;
                $satuan_valid = true;

                if (($satuan_resep == 'g' && $satuan_dasar == 'kg') || 
                    ($satuan_resep == 'ml' && $satuan_dasar == 'liter') || 
                    ($satuan_resep == 'ml' && $satuan_dasar == 'l') || 
                    ($satuan_resep == 'mg' && $satuan_dasar == 'g')) {
                    $faktor = 0.001;
                } elseif (($satuan_resep == 'kg' && $satuan_dasar == 'g') || 
                          ($satuan_resep == 'liter' && $satuan_dasar == 'ml') || 
                          ($satuan_resep == 'l' && $satuan_dasar == 'ml')) {
                    $faktor = 1000;
                } elseif ($satuan_resep === $satuan_dasar || ($satuan_resep == 'pcs' && $satuan_dasar == 'pcs')) {
                    $faktor = 1;
                } else {
                    // PENGAMAN UTAMA: Jika satuan tidak sejenis, set faktor 0 agar HPP tidak meledak & laporan aman
                    $faktor = 0;
                    $satuan_valid = false;
                }

                // Akumulasi total HPP per menu hanya jika satuan valid
                $total_hpp += ($satuan_valid) ? ($takaran * $faktor * $harga_satuan) : 0;
            }
        }
        // Menyimpan hasil perhitungan HPP ke dalam array menu
        $m['total_hpp'] = $total_hpp;
        $menu_list[] = $m;
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manager Kedai Kopi Senja - Margin Menu</title>
    <style>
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
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
            background-color: #fff;
        }
        th, td {
            padding: 12px 15px;
            text-align: left;
            border-bottom: 1px solid #e8e0d5;
            font-size: 14px;
            color: #2c221e;
        }
        th {
            background-color: #faf8f5;
            font-weight: bold;
        }
        tr:hover {
            background-color: #faf8f5;
        }
        .badge-profit {
            background-color: #d4edda;
            color: #155724;
            padding: 4px 8px;
            border-radius: 4px;
            font-weight: bold;
            font-size: 12px;
        }
        .badge-danger {
            background-color: #f8d7da;
            color: #721c24;
            padding: 4px 8px;
            border-radius: 4px;
            font-weight: bold;
            font-size: 12px;
        }
    </style>
</head>
<body>

    <div class="sidebar">
        <div class="brand-header">
            <img src="../asset/logo_senja.png" alt="Logo Kedai Kopi Senja">
            <span>Manager Kopi</span>
        </div>
        <ul>
            <li><a href="menu.php">Menu</a></li>
            <li><a href="bahan.php">Bahan</a></li>
            <li><a href="stok_masuk.php">Stok Masuk</a></li>
            <li><a href="laporan_penjualan.php">Laporan Penjualan</a></li>
            <li><a href="bahan_menipis.php">Bahan Menipis</a></li>
            <li><a href="margin_menu.php" class="active">Margin Menu</a></li>
            <li><a href="ganti_password.php">Ganti Password</a></li>
        </ul>
        <a href="logout.php" class="logout-button">Keluar</a>
    </div>

    <div class="main-content">
        <div class="section-title">Analisis Margin & Keuntungan Menu</div>

        <div class="card">
            <table>
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Nama Menu</th>
                        <th>Kategori</th>
                        <th>Estimasi Modal (HPP)</th>
                        <th>Harga Jual</th>
                        <th>Keuntungan (Margin)</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($menu_list)): ?>
                        <?php $no = 1; foreach ($menu_list as $m): ?>
                            <?php
                                $hpp = $m['total_hpp'];
                                $harga_jual = $m['harga_jual'];
                                $profit = $harga_jual - $hpp;
                                $persentase = ($harga_jual > 0) ? ($profit / $harga_jual) * 100 : 0;
                            ?>
                            <tr>
                                <td><?php echo $no++; ?></td>
                                <td><?php echo htmlspecialchars($m['nama_menu']); ?></td>
                                <td><?php echo htmlspecialchars($m['kategori']); ?></td>
                                <td>Rp <?php echo number_format($hpp, 2, ',', '.'); ?></td>
                                <td>Rp <?php echo number_format($harga_jual, 2, ',', '.'); ?></td>
                                <td>
                                    <?php if ($profit >= 0): ?>
                                        <span class="badge-profit">
                                            Rp <?php echo number_format($profit, 2, ',', '.'); ?> (<?php echo round($persentase, 1); ?>%)
                                        </span>
                                    <?php else: ?>
                                        <span class="badge-danger">
                                            Rp <?php echo number_format($profit, 2, ',', '.'); ?> (<?php echo round($persentase, 1); ?>%) [Satuan Resep Tidak Valid]
                                        </span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6" style="text-align: center; color: #777;">Belum ada data menu atau resep tersimpan</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

</body>
</html>