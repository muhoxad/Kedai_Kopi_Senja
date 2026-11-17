<?php
session_start();
require_once 'koneksi.php';

// Alamat API dan API Key Supplier
$url_api = "https://ukksmkn1katapang.next-it.co.id/kafe/harga-bahan";
$api_key = "lVWMc6V2SXhkeXjRMioax61WUuRhy2VW";

$harga_api = [];
$tanggal_pembaruan = "-";

// Proses mengambil data harga dari API Supplier
$ch = curl_init($url_api);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'X-API-Key: '. $api_key
]);
curl_setopt($ch, CURLOPT_TIMEOUT, 5);

$response = curl_exec($ch);
$http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

// Jika API berhasil diakses (HTTP 200)
if ($http_code === 200 && $response) {
    $data_json = json_decode($response, true);
    $tanggal_pembaruan = $data_json['diperbarui'] ?? '-';
    
    // Simpan harga dari API ke dalam array ber-indeks nama bahan
    foreach ($data_json['data'] as $item) {
        $harga_api[$item['nama']] = $item['harga_per_satuan'];
    }
}

// AMBIL DATA UTAMA DARI DATABASE LOKAL (Agar Stok dan Batas Minimum Muncul)
$bahan_list = [];
$query = "SELECT * FROM bahan_baku ORDER BY nama ASC";
$result = mysqli_query($database, $query);

if ($result) {
    while ($row = mysqli_fetch_assoc($result)) {
        $nama_bahan = $row['nama'];
        
        // Jika API hidup, gunakan harga dari API. Jika mati/tidak ada, pakai harga lokal (fallback)
        $harga_final = isset($harga_api[$nama_bahan]) ? $harga_api[$nama_bahan] : $row['harga_per_satuan'];

        $bahan_list[] = [
            'id' => $row['id'],
            'nama' => $nama_bahan,
            'satuan_dasar' => $row['satuan_dasar'],
            'stok' => $row['stok'],
            'batas_minimum' => $row['batas_minimum'],
            'harga_per_satuan' => $harga_final
        ];
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manager Kedai Kopi Senja - Bahan Baku</title>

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
        /* Sidebar */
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

        /* Main Content */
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
            margin-bottom: 15px;
        }
        .section-title {
            font-size: 24px;
            font-weight: bold;
            color: #2c221e;
        }
        .action-buttons {
            display: flex;
            gap: 10px;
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
        }
        .btn-primary:hover {
            background-color: #a05929;
        }
        .info_card {
            background-color: #fff;
            padding: 15px;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
            margin-bottom: 20px;
            color: #555;
            border: 1px solid #e8e0d5;
            font-size: 14px;
        }

        /* Tabel Bahan */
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

    <!-- Sidebar -->
    <div class="sidebar">
        <div class="brand-header">
            <img src="../asset/logo_senja.png" alt="Logo Kedai Kopi Senja">
            <span>Manager Kopi</span>
        </div>

        <ul>
            <li><a href="menu.php">Menu</a></li>
            <li><a href="bahan.php" class="active">Bahan</a></li>
            <li><a href="stok_masuk.php">Stok Masuk</a></li>
            <li><a href="laporan_penjualan.php">Laporan Penjualan</a></li>
            <li><a href="bahan_menipis.php">Bahan Menipis</a></li>
            <li><a href="margin_menu.php">Margin Menu</a></li>
            <li><a href="ganti_password.php">Ganti Password</a></li>
        </ul>
        <a href="logout.php" class="logout-button">Keluar</a>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <div class="header-top">
            <div class="section-title">Bahan Baku</div>
            <div class="action-buttons">
                <button class="btn-primary">+ Tambah Bahan</button>
                <button class="btn-primary" style="background-color: #7d6c6c;">Perbarui Harga Supplier</button>
            </div>
        </div>

        <!-- Info Card Tanggal Supplier -->
        <div class="info_card">
            Harga Persatuan dasar, Terakhir updated oleh Supplier: <strong><?php echo htmlspecialchars($tanggal_pembaruan); ?></strong>
        </div>

        <!-- Tabel Bahan Baku -->
        <table>
            <thead>
                <tr>
                    <th>Bahan</th>
                    <th>Satuan Dasar</th>
                    <th>Stok</th>
                    <th>Batas Minimum</th>
                    <th>Harga Per Satuan</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($bahan_list)): ?>
                    <?php foreach ($bahan_list as $b): ?>
                        <tr>
                            <td><strong><?php echo htmlspecialchars($b['nama'] ?? '-'); ?></strong></td>
                            <td><?php echo htmlspecialchars($b['satuan_dasar'] ?? '-'); ?></td>
                            <td><?php echo htmlspecialchars($b['stok'] ?? '0'); ?></td>
                            <td><?php echo htmlspecialchars($b['batas_minimum'] ?? '0'); ?></td>
                            <td>Rp <?php echo number_format($b['harga_per_satuan'] ?? 0, 2, ',', '.'); ?></td>
                            <td><button class="btn-table">Ubah</button></td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="6" style="text-align: center; color: #777;">Tidak ada data bahan baku.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

</body>
</html>