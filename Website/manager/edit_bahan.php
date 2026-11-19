<?php
// 1. Memulai sesi & menghubungkan ke database MySQL
session_start();
require_once 'koneksi.php';

// 2. Memastikan hanya Manajer yang bisa mengakses halaman ini
if (!isset($_SESSION['username']) || $_SESSION['peran'] !== 'Manajer') {
    header("Location: login.php");
    exit();
}

$pesan = "";
$error = "";

// 3. Ambil ID bahan dari URL
$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($id <= 0) {
    header("Location: bahan.php");
    exit();
}

// 4. Ambil data bahan berdasarkan ID
$query_bahan = "SELECT * FROM bahan_baku WHERE id = $id";
$result_bahan = mysqli_query($database, $query_bahan);
$bahan = mysqli_fetch_assoc($result_bahan);

if (!$bahan) {
    header("Location: bahan.php");
    exit();
}

// 5. Proses form saat tombol "Simpan Perubahan" diklik
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama          = mysqli_real_escape_string($database, $_POST['nama']);
    $stok          = floatval($_POST['stok']);
    $satuan_dasar  = mysqli_real_escape_string($database, $_POST['satuan_dasar']);
    $batas_minimum = floatval($_POST['batas_minimum']);
    $harga         = floatval($_POST['harga_per_satuan']);

    if (!empty($nama) && !empty($satuan_dasar) && $harga >= 0) {
        $query_update = "UPDATE bahan_baku SET 
                         nama = '$nama', 
                         stok = $stok, 
                         satuan_dasar = '$satuan_dasar', 
                         batas_minimum = $batas_minimum, 
                         harga_per_satuan = $harga 
                         WHERE id = $id";
        
        if (mysqli_query($database, $query_update)) {
            $pesan = "Data bahan baku berhasil diperbarui!";
            // Refresh data setelah update
            $result_bahan = mysqli_query($database, "SELECT * FROM bahan_baku WHERE id = $id");
            $bahan = mysqli_fetch_assoc($result_bahan);
        } else {
            $error = "Gagal memperbarui bahan: " . mysqli_error($database);
        }
    } else {
        $error = "Semua kolom wajib diisi dengan benar!";
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manager Kopi - Ubah Bahan Baku</title>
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
        input[type="text"], input[type="number"], select {
            width: 100%;
            padding: 10px;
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

    <div class="main-content">
        <div class="section-title">Ubah Bahan Baku</div>

        <div class="card">
            <?php if (!empty($pesan)): ?>
                <div class="alert-success"><?php echo $pesan; ?></div>
            <?php endif; ?>
            <?php if (!empty($error)): ?>
                <div class="alert-error"><?php echo $error; ?></div>
            <?php endif; ?>

            <form action="" method="POST">
                <div class="form-group">
                    <label for="kode">Kode Bahan:</label>
                    <input type="text" id="kode" value="<?php echo htmlspecialchars($bahan['kode']); ?>" disabled style="background-color: #e9ecef;">
                </div>

                <div class="form-group">
                    <label for="nama">Nama Bahan:</label>
                    <input type="text" name="nama" id="nama" value="<?php echo htmlspecialchars($bahan['nama']); ?>" required>
                </div>

                <div class="form-group">
                    <label for="stok">Stok Awal:</label>
                    <input type="number" step="any" name="stok" id="stok" value="<?php echo $bahan['stok']; ?>" required>
                </div>

                <div class="form-group">
                    <label for="satuan_dasar">Satuan Dasar:</label>
                    <select name="satuan_dasar" id="satuan_dasar" required>
                        <option value="kg" <?php echo ($bahan['satuan_dasar'] === 'kg') ? 'selected' : ''; ?>>kg</option>
                        <option value="g" <?php echo ($bahan['satuan_dasar'] === 'g') ? 'selected' : ''; ?>>g</option>
                        <option value="liter" <?php echo ($bahan['satuan_dasar'] === 'liter') ? 'selected' : ''; ?>>liter</option>
                        <option value="ml" <?php echo ($bahan['satuan_dasar'] === 'ml') ? 'selected' : ''; ?>>ml</option>
                        <option value="pcs" <?php echo ($bahan['satuan_dasar'] === 'pcs') ? 'selected' : ''; ?>>pcs</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="batas_minimum">Batas Minimum:</label>
                    <input type="number" step="any" name="batas_minimum" id="batas_minimum" value="<?php echo $bahan['batas_minimum']; ?>" required>
                </div>

                <div class="form-group">
                    <label for="harga_per_satuan">Harga Per Satuan (Rp):</label>
                    <input type="number" step="any" name="harga_per_satuan" id="harga_per_satuan" value="<?php echo $bahan['harga_per_satuan']; ?>" required>
                </div>
                
                <div style="margin-top: 20px;">
                    <button type="submit" class="btn-submit">Simpan Perubahan</button>
                    <a href="bahan.php" style="margin-left: 10px; text-decoration: none; color: #666; font-size: 14px;">Kembali</a>
                </div>
            </form>
        </div>
    </div>

</body>
</html>