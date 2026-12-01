<?php
//  Mulai sesi & hubungkan ke database
session_start();
include 'koneksi.php';

//  Cek apakah sudah login sebagai Manajer
if (!isset($_SESSION['username']) || $_SESSION['peran'] !== 'Manajer') {
    header("Location: login.php");
    exit();
}

$pesan = "";
    // mengubah status menu aktif/nonaktif
if (isset($_GET['ubah_status']) && isset ($_GET['id'])) {
    $id_menu = intval($_GET['id']);
    $status_sekarang = $_GET['ubah_status'];

    // tentukan status
    $status_baru = ($status_sekarang === 'Aktif') ? 'Nonaktif' : 'Aktif';

    // updated status ke dalam database
    mysqli_query($database, "UPDATE menu SET status = '$status_baru' WHERE id = $id_menu");
    header("Location: menu.php");
    exit();

}

// tombol Impor Menu CSV
if (isset($_POST['proses_impor'])) {
    $nama_file = '../../impor/menu.csv';

    if (file_exists($nama_file)) {
        $buka_file = fopen($nama_file, "r");

        while (($isi = fgetcsv($buka_file, 1000, ",")) !== FALSE) {
            if ($isi[0] == "kode" || $isi[0] == "id" || $isi[0] == "kode_menu") {
                continue;
            }

            $nama  = $isi[1];
            $kat   = $isi[2];
            $harga = $isi[3];

            mysqli_query($database, "INSERT INTO menu (nama_menu, kategori, harga_jual) VALUES ('$nama', '$kat', '$harga')");
        }

        fclose($buka_file);
        $pesan = "Berhasil impor data menu dari CSV!";
    } else {
        $pesan = "File menu.csv tidak ditemukan di folder impor!";
    }
}

// Logika tombol Impor Resep CSV
if (isset($_POST['proses_impor_resep'])) {
    $nama_file_resep = '../../impor/resep.csv';

    if (file_exists($nama_file_resep)) {
        $buka_file = fopen($nama_file_resep, "r");
        // Membaca isi file CSV baris demi baris
        while (($isi = fgetcsv($buka_file, 1000, ",")) !== FALSE) {
            // Melewati baris judul (header) pada CSV
            if ($isi[0] == "kode" || $isi[0] == "kode_menu" || $isi[0] == "id") {
                continue;
            }
            // Menampung dan membersihkan data dari CSV
            $kode_menu  = mysqli_real_escape_string($database, $isi[0]);
            $nama_bahan = mysqli_real_escape_string($database, $isi[1]);
            $takaran    = floatval($isi[2]);
            $satuan     = mysqli_real_escape_string($database, $isi[3]);
            // Memasukkan data resep ke database
            mysqli_query($database, "INSERT INTO resep (kode_menu, nama_bahan, takaran, satuan) VALUES ('$kode_menu', '$nama_bahan', $takaran, '$satuan')");
        }

        fclose($buka_file);
        $pesan = "Berhasil impor data resep dari CSV!";
    } else {
        $pesan = "File resep.csv tidak ditemukan di folder impor!";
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
            margin-bottom: 20px;
        }
        .section-title {
            font-size: 24px;
            font-weight: bold;
            color: #2c221e;
        }
        .btn-group {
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
            text-decoration: none;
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
            text-decoration: none;
            display: inline-block;
        }
        .btn-table:hover {
            background: #eee;
        }
    </style>
</head>
<body>

    <div class="sidebar">
        <div class="brand-header">
            <img src="../asset/logo_senja.png" alt="Logo">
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

    <div class="main-content">
        <div class="header-top">
            <div class="section-title">Kelola Menu</div>
            <div class="btn-group">
                <!-- Tombol Impor Menu CSV -->
                <form action="" method="POST" onsubmit="return confirm('Yakin ingin impor menu dari CSV?')">
                    <button type="submit" name="proses_impor" class="btn-csv">📥 Impor Menu</button>
                </form>

                <!-- Tombol Impor Resep CSV -->
                <form action="" method="POST" onsubmit="return confirm('Yakin ingin impor resep dari CSV?')">
                    <button type="submit" name="proses_impor_resep" class="btn-csv" style="background-color: #d35400;">📥 Impor Resep</button>
                </form>

                <a href="tambah_menu.php" class="btn-primary">+ Tambah Menu</a>
            </div>
        </div>

        <?php if (!empty($pesan)): ?>
            <div class="alert"><?php echo $pesan; ?></div>
        <?php endif; ?>
        
        <table>
            <thead>
                <tr>
                    <th>No</th>
                    <th>Nama Menu</th>
                    <th>Kategori</th>
                    <th>Harga Jual</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php
                $tampil = mysqli_query($database, "SELECT * FROM menu");
                $nomor = 1;

                if (mysqli_num_rows($tampil) > 0) {
                    while ($data = mysqli_fetch_assoc($tampil)) {
                        $status = isset($data['status']) ? $data['status'] : 'Aktif';
                        echo "<tr>";
                        echo "<td>" . $nomor++ . "</td>";
                        echo "<td><strong>" . htmlspecialchars($data['nama_menu']) . "</strong></td>";
                        echo "<td>" . htmlspecialchars($data['kategori']) . "</td>";
                        echo "<td>Rp " . number_format($data['harga_jual'], 0, ',', '.') . "</td>";
                        echo "<td>";
                        if ($status === 'Aktif') {
                            echo "<span class='badge badge-aktif'>Aktif</span>";
                        } else {
                            echo "<span class='badge-nonaktif'>Nonaktif</span>";
                        }
                        echo "</td>";
                        echo "<td>
                                <a href='menu.php?ubah_status=" . $status . "&id=" . $data['id'] . "' class='btn-table' style='color: " . ($status === 'Aktif' ? '#c0392b' : '#27ae60') . ";'>" . ($status === 'Aktif' ? 'Nonaktifkan' : 'Aktifkan') . "</a>
                                <a href='edit_menu.php?id=" . $data['id'] . "' class='btn-table'>Edit</a>
                                <a href='hapus_menu.php?id=" . $data['id'] . "' class='btn-table' style='color: #c0392b;' onclick=\"return confirm('Yakin hapus menu ini?')\">Hapus</a>
                              </td>";
                        echo "</tr>";
                    }
                } else {
                    echo "<tr><td colspan='6' style='text-align: center; color: #777;'>Belum ada data menu. Silakan klik tombol <b>Impor Menu</b> di atas.</td></tr>";
                }
                ?>
            </tbody>
        </table>  
    </div>

</body>
</html>