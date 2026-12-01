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

// 3. Ambil ID menu dari URL, validasi agar tidak kosong atau bernilai 0
$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($id <= 0) {
    header("Location: menu.php");
    exit();
}

// Ambil data menu berdasarkan ID
$query_menu = "SELECT * FROM menu WHERE id = $id";
$result_menu = mysqli_query($database, $query_menu);
$menu = mysqli_fetch_assoc($result_menu);

if (!$menu) {
    header("Location: menu.php");
    exit();
}

// Membuat format kode menu yang konsisten (misal: MNU-001)
$kode_menu_saat_ini = !empty($menu['kode']) ? $menu['kode'] : 'MNU-' . str_pad($id, 3, '0', STR_PAD_LEFT);

// 4. Ambil daftar bahan baku untuk pilihan dropdown
$bahan_list = [];
$result_bahan = mysqli_query($database, "SELECT * FROM bahan_baku ORDER BY nama ASC");
if ($result_bahan) {
    while ($row = mysqli_fetch_assoc($result_bahan)) {
        $bahan_list[] = $row;
    }
}

// 5. Ambil data resep yang sudah ada berdasarkan kode_menu
$resep_existing = [];
$result_resep = mysqli_query($database, "SELECT * FROM resep WHERE kode_menu = '$kode_menu_saat_ini'");
if ($result_resep) {
    while ($row = mysqli_fetch_assoc($result_resep)) {
        $resep_existing[] = $row;
    }
}

// 6. Proses form saat tombol "Simpan Perubahan" diklik (Metode POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama_menu  = mysqli_real_escape_string($database, trim($_POST['nama_menu']));
    $kategori   = mysqli_real_escape_string($database, $_POST['kategori']);
    $harga_jual = floatval($_POST['harga_jual']);
    
    $nama_bahans  = $_POST['nama_bahan'] ?? [];
    $takaran_list = $_POST['takaran'] ?? [];
    $satuan_list  = $_POST['satuan'] ?? [];

    // Validasi input utama tidak boleh kosong dan harga jual harus di atas 0
    if (!empty($nama_menu) && !empty($kategori) && $harga_jual > 0) {
        $query_update = "UPDATE menu SET nama_menu = '$nama_menu', kategori = '$kategori', harga_jual = $harga_jual WHERE id = $id";
        
        if (mysqli_query($database, $query_update)) {
            // Hapus resep lama, lalu masukkan resep baru yang diperbarui
            mysqli_query($database, "DELETE FROM resep WHERE kode_menu = '$kode_menu_saat_ini'");
            
            // Perulangan untuk memasukkan setiap baris bahan resep baru
            for ($i = 0; $i < count($nama_bahans); $i++) {
                $n_bahan = mysqli_real_escape_string($database, $nama_bahans[$i]);
                $takaran = floatval($takaran_list[$i]);
                $satuan  = mysqli_real_escape_string($database, $satuan_list[$i] ?? 'pcs');

                if (!empty($n_bahan) && $takaran > 0) {
                    mysqli_query($database, "INSERT INTO resep (kode_menu, nama_bahan, takaran, satuan) VALUES ('$kode_menu_saat_ini', '$n_bahan', $takaran, '$satuan')");
                }
            }

            $pesan = "Menu dan komposisi resep berhasil diperbarui!";
            
            // Refresh data terbaru setelah update
            $result_menu = mysqli_query($database, "SELECT * FROM menu WHERE id = $id");
            $menu = mysqli_fetch_assoc($result_menu);

            $resep_existing = [];
            $result_resep = mysqli_query($database, "SELECT * FROM resep WHERE kode_menu = '$kode_menu_saat_ini'");
            while ($row = mysqli_fetch_assoc($result_resep)) {
                $resep_existing[] = $row;
            }
        } else {
            $error = "Gagal memperbarui menu: " . mysqli_error($database);
        }
    } else {
        $error = "Semua kolom wajib diisi dengan benar dan harga jual harus lebih dari 0!";
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manager Kopi - Ubah Menu & Resep</title>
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
            max-width: 800px;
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
        <div class="section-title">Ubah Menu & Komposisi Resep</div>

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
                    <input type="text" name="nama_menu" id="nama_menu" value="<?php echo htmlspecialchars($menu['nama_menu']); ?>" required>
                </div>

                <div class="form-group">
                    <label for="kategori">Kategori:</label>
                    <select name="kategori" id="kategori" required>
                        <option value="Minuman" <?php echo ($menu['kategori'] === 'Minuman') ? 'selected' : ''; ?>>Minuman</option>
                        <option value="Makanan" <?php echo ($menu['kategori'] === 'Makanan') ? 'selected' : ''; ?>>Makanan</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="harga_jual">Harga Jual (Rp):</label>
                    <input type="number" step="any" name="harga_jual" id="harga_jual" value="<?php echo $menu['harga_jual']; ?>" required>
                </div>

                <label>Komposisi Bahan Baku (Resep): <small style="color: #666; font-weight: normal;">(Pastikan satuan resep sinkron dengan satuan dasar bahan di gudang)</small></label>
                <div class="resep-box" id="resep-container">
                    <?php if (!empty($resep_existing)): ?>
                        <?php foreach ($resep_existing as $r): ?>
                            <div class="resep-row">
                                <select name="nama_bahan[]" required style="flex: 2;">
                                    <option value="">-- Pilih Bahan Baku --</option>
                                    <?php foreach ($bahan_list as $b): ?>
                                        <option value="<?php echo htmlspecialchars($b['nama']); ?>" <?php echo ($b['nama'] === $r['nama_bahan']) ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($b['nama']); ?> (Satuan Dasar: <?php echo $b['satuan_dasar']; ?>)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <input type="number" step="any" name="takaran[]" value="<?php echo $r['takaran']; ?>" placeholder="Takaran" required style="flex: 1;">
                                <select name="satuan[]" required style="flex: 1;">
                                    <option value="g" <?php echo ($r['satuan'] === 'g') ? 'selected' : ''; ?>>gram (g)</option>
                                    <option value="kg" <?php echo ($r['satuan'] === 'kg') ? 'selected' : ''; ?>>kg</option>
                                    <option value="ml" <?php echo ($r['satuan'] === 'ml') ? 'selected' : ''; ?>>ml</option>
                                    <option value="liter" <?php echo ($r['satuan'] === 'liter') ? 'selected' : ''; ?>>liter</option>
                                    <option value="pcs" <?php echo ($r['satuan'] === 'pcs') ? 'selected' : ''; ?>>pcs</option>
                                </select>
                                <button type="button" onclick="this.parentElement.remove()" style="background:#c0392b; color:#fff; border:none; padding:8px 12px; border-radius:4px; cursor:pointer;" title="Hapus Baris">X</button>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="resep-row">
                            <select name="nama_bahan[]" required style="flex: 2;">
                                <option value="">-- Pilih Bahan Baku --</option>
                                <?php foreach ($bahan_list as $b): ?>
                                    <option value="<?php echo htmlspecialchars($b['nama']); ?>"><?php echo htmlspecialchars($b['nama']); ?> (Satuan Dasar: <?php echo $b['satuan_dasar']; ?>)</option>
                                <?php endforeach; ?>
                            </select>
                            <input type="number" step="any" name="takaran[]" placeholder="Takaran" required style="flex: 1;">
                            <select name="satuan[]" required style="flex: 1;">
                                <option value="g">gram (g)</option>
                                <option value="kg">kg</option>
                                <option value="ml">ml</option>
                                <option value="liter">liter</option>
                                <option value="pcs">pcs</option>
                            </select>
                        </div>
                    <?php endif; ?>
                </div>
                <button type="button" class="btn-add" onclick="tambahBarisResep()">+ Tambah Bahan Resep</button>
                
                <div style="margin-top: 20px;">
                    <button type="submit" class="btn-submit">Simpan Perubahan</button>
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
                <select name="nama_bahan[]" required style="flex: 2;">
                    <option value="">-- Pilih Bahan Baku --</option>
                    <?php foreach ($bahan_list as $b): ?>
                        <option value="<?php echo htmlspecialchars($b['nama']); ?>"><?php echo htmlspecialchars($b['nama']); ?> (Satuan Dasar: <?php echo $b['satuan_dasar']; ?>)</option>
                    <?php endforeach; ?>
                </select>
                <input type="number" step="any" name="takaran[]" placeholder="Takaran" required style="flex: 1;">
                <select name="satuan[]" required style="flex: 1;">
                    <option value="g">gram (g)</option>
                    <option value="kg">kg</option>
                    <option value="ml">ml</option>
                    <option value="liter">liter</option>
                    <option value="pcs">pcs</option>
                </select>
                <button type="button" onclick="this.parentElement.remove()" style="background:#c0392b; color:#fff; border:none; padding:8px 12px; border-radius:4px; cursor:pointer;" title="Hapus Baris">X</button>
            `;
            container.appendChild(row);
        }
    </script>
</body>
</html>