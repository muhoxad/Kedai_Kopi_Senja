<?php
session_start();
require_once 'koneksi.php';

// Hanya manager yang bisa mengakses
if (!isset($_SESSION['username']) || $_SESSION['peran'] !== 'Manajer') {
    header("Location: login.php");
    exit();
}

$pesan = "";
$error = "";

// Ambil daftar bahan baku untuk pilihan resep
$bahan_list = [];
$result_bahan = mysqli_query($database, "SELECT id, nama, satuan_dasar FROM bahan_baku ORDER BY nama ASC");
if ($result_bahan) {
    while ($row = mysqli_fetch_assoc($result_bahan)) {
        $bahan_list[] = $row;
    }
}

// Proses form saat disubmit
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama_menu = mysqli_real_escape_string($database, $_POST['nama_menu']);
    $kategori = mysqli_real_escape_string($database, $_POST['kategori']);
    $harga_jual = floatval($_POST['harga_jual']);
    
    $bahan_ids = $_POST['bahan_id'] ?? [];
    $jumlahs = $_POST['jumlah'] ?? [];

    if (!empty($nama_menu) && !empty($kategori) && $harga_jual > 0) {
        // Simpan ke tabel menu
        $query_menu = "INSERT INTO menu (nama_menu, kategori, harga_jual) VALUES ('$nama_menu', '$kategori', '$harga_jual')";
        if (mysqli_query($database, $query_menu)) {
            $menu_id = mysqli_insert_id($database); // Ambil ID menu yang baru saja dimasukkan

            // Simpan resep ke tabel resep
            for ($i = 0; $i < count($bahan_ids); $i++) {
                $b_id = intval($bahan_ids[$i]);
                $jml = floatval($jumlahs[$i]);
                if ($b_id > 0 && $jml > 0) {
                    mysqli_query($database, "INSERT INTO resep (menu_id, bahan_baku_id, jumlah) VALUES ($menu_id, $b_id, $jml)");
                }
            }

            $pesan = "Menu baru dan resep berhasil ditambahkan!";
        } else {
            $error = "Gagal menyimpan menu: " . mysqli_error($database);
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
    <title>Manager Kopi - Tambah Menu & Resep</title>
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
            max-width: 700px;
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
        .resep-box {
            background: #faf8f5;
            padding: 15px;
            border-radius: 6px;
            border: 1px solid #e8e0d5;
            margin-bottom: 15px;
        }
        .resep-row {
            display: flex;
            gap: 10px;
            margin-bottom: 10px;
            align-items: center;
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
        .btn-add {
            background-color: #2c221e;
            color: #fff;
            padding: 6px 12px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 12px;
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

    <div class="main-content">
        <div class="section-title">Tambah Menu & Komposisi Resep</div>

        <div class="card">
            <?php if (!empty($pesan)): ?>
                <div class="alert-success"><?php echo $pesan; ?></div>
            <?php endif; ?>
            <?php if (!empty($error)): ?>
                <div class="alert-error"><?php echo $error; ?></div>
            <?php endif; ?>

            <form action="" method="POST">
                <div class="form-group">
                    <label for="nama_menu">Nama Menu:</label>
                    <input type="text" name="nama_menu" id="nama_menu" placeholder="Contoh: Kopi Susu Special" required>
                </div>

                <div class="form-group">
                    <label for="kategori">Kategori (Sesuai Aturan: Makanan / Minuman):</label>
                    <select name="kategori" id="kategori" required>
                        <option value="">-- Pilih Kategori --</option>
                        <option value="Minuman">Minuman</option>
                        <option value="Makanan">Makanan</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="harga_jual">Harga Jual (Rp):</label>
                    <input type="number" step="any" name="harga_jual" id="harga_jual" placeholder="Contoh: 25000" required>
                </div>

                <label>Komposisi Bahan Baku (Resep):</label>
                <div class="resep-box" id="resep-container">
                    <div class="resep-row">
                        <select name="bahan_id[]" required style="flex: 2;">
                            <option value="">-- Pilih Bahan Baku --</option>
                            <?php foreach ($bahan_list as $b): ?>
                                <option value="<?php echo $b['id']; ?>"><?php echo htmlspecialchars($b['nama']); ?> (<?php echo $b['satuan_dasar']; ?>)</option>
                            <?php endforeach; ?>
                        </select>
                        <input type="number" step="any" name="jumlah[]" placeholder="Takaran" required style="flex: 1;">
                    </div>
                </div>
                <button type="button" class="btn-add" onclick="tambahBarisResep()">+ Tambah Bahan Resep</button>
                
                <div style="margin-top: 20px;">
                    <button type="submit" class="btn-submit">Simpan Menu & Resep</button>
                    <a href="menu.php" style="margin-left: 10px; text-decoration: none; color: #666; font-size: 14px;">Kembali</a>
                </div>
            </form>
        </div>
    </div>

    <script>
        function tambahBarisResep() {
            const container = document.getElementById('resep-container');
            const row = document.createElement('div');
            row.className = 'resep-row';
            row.innerHTML = `
                <select name="bahan_id[]" required style="flex: 2;">
                    <option value="">-- Pilih Bahan Baku --</option>
                    <?php foreach ($bahan_list as $b): ?>
                        <option value="<?php echo $b['id']; ?>"><?php echo htmlspecialchars($b['nama']); ?> (<?php echo $b['satuan_dasar']; ?>)</option>
                    <?php endforeach; ?>
                </select>
                <input type="number" step="any" name="jumlah[]" placeholder="Takaran" required style="flex: 1;">
                <button type="button" onclick="this.parentElement.remove()" style="background:#c0392b; color:#fff; border:none; padding:6px 10px; border-radius:4px; cursor:pointer;">X</button>
            `;
            container.appendChild(row);
        }
    </script>
</body>
</html>