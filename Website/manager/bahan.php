<?php
// 1. Memulai sesi login pengguna
session_start();

// 2. Menghubungkan ke database MySQL
include 'koneksi.php';

// 3. Cek apakah sudah login sebagai Manajer
if (!isset($_SESSION['username']) || $_SESSION['peran'] !== 'Manajer') {
    header("Location: login.php");
    exit();
}

$pesan = "";

// 4. Logika tombol Impor CSV khusus Bahan Baku
if (isset($_POST['proses_impor_bahan'])) {
    $nama_file_bahan = '../../impor/bahan.csv'; // Lokasi file CSV bahan baku

    if (file_exists($nama_file_bahan)) {
        $buka_file = fopen($nama_file_bahan, "r");

        // mengecek  ke database bahan
        while (($isi = fgetcsv($buka_file, 1000, ",")) !== FALSE) {
            if ($isi[0] == "kode" || $isi[0] == "nama_bahan" || $isi[0] == "id") {
                continue;
            }
            // Menampung data kolom dari CSV ke variabel
            $kode   = $isi[0];
            $nama   = $isi[1];
            $stok   = $isi[2];
            $satuan = $isi[3];
            $harga  = $isi[4];

            // Cek apakah data sudah ada berdasarkan kode, jika belum masukkan
            $cek_data = mysqli_query($database, "SELECT * FROM bahan_baku WHERE kode = '$kode'");
            // mencegah duplikasi jika impor berteken berkali kali
            if (mysqli_num_rows($cek_data) == 0) {
                mysqli_query($database, "INSERT INTO bahan_baku (kode, nama, stok, satuan_dasar, harga_per_satuan) VALUES ('$kode', '$nama', '$stok', '$satuan', '$harga')");
            }
        }

        fclose($buka_file); // Menutup file CSV setelah selesai dibaca
        $pesan = "Berhasil mengimpor data bahan baku dari CSV!";
    } else {
        $pesan = "File bahan.csv tidak ditemukan di folder impor!";
    }
}

// 5. Alamat API dan API Key Supplier untuk mengambil harga bahan secara online
$url_api = "https://ukksmkn1katapang.next-it.co.id/kafe/harga-bahan";
$api_key = "lVWMc6V2SXhkeXjRMioax61WUuRhy2VW";

$tanggal_pembaruan = "-";
$harga_api = [];

$ch = curl_init($url_api);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true); 
curl_setopt($ch, CURLOPT_HTTPHEADER, [ // Menyertakan API Key di header
    'X-API-Key: '. $api_key
]);
curl_setopt($ch, CURLOPT_TIMEOUT, 5); // Batas waktu koneksi 5 detik (mencegah hang)

$response = curl_exec($ch);
$http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

// Mengecek apakah koneksi ke API
if ($http_code === 200 && $response) {
    $data_json = json_decode($response, true);
    $tanggal_pembaruan = $data_json['diperbarui'] ?? '-';

    // Jika data harga tersedia, masukkan ke dalam array $harga_api
    if (isset($data_json['data'])) {
        foreach ($data_json['data'] as $item) {
            $harga_api[$item['nama']] = $item['harga_per_satuan'];
        }
    }
}

// 6. Logika Tombol Perbarui Harga Supplier (Menyimpan langsung ke Database)
if (isset($_POST['perbarui_harga_supplier'])) {
    if (!empty($harga_api)) {
        foreach ($harga_api as $nama_bahan => $harga_baru) {
            $nama_esc = mysqli_real_escape_string($database, $nama_bahan);
            $h_baru   = floatval($harga_baru);
            // Update langsung ke database agar data tersimpan permanen
            mysqli_query($database, "UPDATE bahan_baku SET harga_per_satuan = $h_baru WHERE nama = '$nama_esc'");
        }
        $pesan = "Harga bahan baku berhasil diperbarui dan disimpan dari server Supplier!";
    } else {
        $pesan = "Gagal mengambil data dari API Supplier! Menggunakan harga lokal terakhir (Fallback).";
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
            align-items: center;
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
        .btn-csv {
            background-color: #27ae60;
            color: #fff;
            padding: 10px 16px;
            border: none;
            border-radius: 6px;
            font-weight: bold;
            cursor: pointer;
            font-size: 13px;
        }
        .btn-csv:hover {
            background-color: #219653;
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
        .alert {
            background-color: #d4edda;
            color: #155724;
            padding: 10px 15px;
            border-radius: 6px;
            margin-bottom: 20px;
            font-size: 14px;
        }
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
            <img src="../asset/logo_senja.png" alt="Logo">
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
                <!-- Tombol Impor CSV -->
                <form action="" method="POST" onsubmit="return confirm('Yakin ingin mengimpor data bahan baku dari CSV?')">
                    <button type="submit" name="proses_impor_bahan" class="btn-csv">📥 Impor CSV</button>
                </form>

                <!-- Tombol Tambah Bahan -->
                <a href="tambah_bahan.php" class="btn-primary" style="text-decoration: none; display: inline-block;">+ Tambah Bahan</a>

                <!-- Tombol Perbarui Harga Supplier -->
                <form action="" method="POST" onsubmit="return confirm('Yakin ingin memperbarui harga dari supplier online?')">
                    <button type="submit" name="perbarui_harga_supplier" class="btn-primary" style="background-color: #7d6c6c;">Perbarui Harga Supplier</button>
                </form>
            </div>
        </div>

        <?php if (!empty($pesan)): ?>
            <div class="alert"><?php echo $pesan; ?></div>
        <?php endif; ?>

        <div class="info_card">
            Harga Persatuan dasar, Terakhir updated oleh Supplier: <strong><?php echo htmlspecialchars($tanggal_pembaruan); ?></strong>
        </div>

        <!-- Tabel Bahan Baku -->
        <table>
            <thead>
                <tr>
                    <th>Kode</th>
                    <th>Bahan</th>
                    <th>Stok Awal</th>
                    <th>Satuan</th>
                    <th>Batas Minimum</th>
                    <th>Harga Per Satuan</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php
                // Menampilkan data langsung dari database secara rapi
                $tampil_bahan = mysqli_query($database, "SELECT * FROM bahan_baku ORDER BY nama ASC");

                if (mysqli_num_rows($tampil_bahan) > 0) {
                    while ($b = mysqli_fetch_assoc($tampil_bahan)) {
                        echo "<tr>";
                        echo "<td>" . htmlspecialchars($b['kode'] ?? '-') . "</td>";
                        echo "<td><strong>" . htmlspecialchars($b['nama'] ?? '-') . "</strong></td>";
                        echo "<td>" . htmlspecialchars($b['stok'] ?? '0') . "</td>";
                        echo "<td>" . htmlspecialchars($b['satuan_dasar'] ?? '-') . "</td>";
                        echo "<td>" . htmlspecialchars($b['batas_minimum'] ?? '0') . "</td>";
                        echo "<td>Rp " . number_format($b['harga_per_satuan'] ?? 0, 2, ',', '.') . "</td>";
                        echo "<td><a href='edit_bahan.php?id=" . $b['id'] . "' class='btn-table' style='text-decoration:none; color:#333;'>Ubah</a></td>";
                        echo "</tr>";
                    }
                } else {
                    echo "<tr><td colspan='7' style='text-align: center; color: #777;'>Tidak ada data bahan baku. Silakan klik tombol <b>Impor CSV</b> di atas.</td></tr>";
                }
                ?>
            </tbody>
        </table>
    </div>

</body>
</html>