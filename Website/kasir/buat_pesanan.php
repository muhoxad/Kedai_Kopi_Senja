<?php
// 1. Memulai sesi & menghubungkan ke file database
session_start();
require_once '../manager/koneksi.php';

// 2. Validasi hak akses: memastikan hanya peranan 'Kasir' yang bisa mengakses halaman ini
if (!isset($_SESSION['username']) || $_SESSION['peran'] !== 'Kasir') {
    header("Location: ../manager/login.php");
    exit();
}

// Inisialisasi keranjang belanja di dalam Session jika belum ada
if (!isset($_SESSION['keranjang_kasir'])) {
    $_SESSION['keranjang_kasir'] = [];
}

$pesan_error = "";

// 3. Fungsi Helper: Konversi satuan resep ke satuan dasar gudang dengan PENGAMAN (Safeguard)
function konversiKeSatuanDasar($takaran, $satuan_resep, $satuan_dasar) {
    $sr = strtolower(trim($satuan_resep));
    $sd = strtolower(trim($satuan_dasar));

    // Jika satuan sama persis, tidak perlu konversi
    if ($sr === $sd) return $takaran;

    // Konversi Berat: gram ke kg atau sebaliknya
    if ($sr === 'g' && $sd === 'kg') return $takaran / 1000;
    if ($sr === 'kg' && $sd === 'g') return $takaran * 1000;
    
    // Konversi Volume: ml ke liter/l atau sebaliknya
    if ($sr === 'ml' && ($sd === 'liter' || $sd === 'l')) return $takaran / 1000;
    if (($sr === 'liter' || $sr === 'l') && $sd === 'ml') return $takaran * 1000;

    // PENGAMAN UTAMA: Jika satuan tidak sejenis (misal gram dicampur ml atau pcs),
    // kembalikan nilai 0 atau takaran aman agar tidak terjadi salah hitung fatal pada stok gudang.
    if ($sr !== $sd) {
        return 0; 
    }

    return $takaran;
}

// 4. Logika Aksi Keranjang: Tambah, Kurang, atau Hapus Item via Parameter URL (GET)
if (isset($_GET['aksi']) && isset($_GET['id'])) {
    $id_menu = intval($_GET['id']);
    $aksi    = $_GET['aksi'];

    if ($aksi === 'tambah') {
        if (isset($_SESSION['keranjang_kasir'][$id_menu])) {
            $_SESSION['keranjang_kasir'][$id_menu]++;
        } else {
            $_SESSION['keranjang_kasir'][$id_menu] = 1;
        }
    } elseif ($aksi === 'kurang') {
        if (isset($_SESSION['keranjang_kasir'][$id_menu])) {
            $_SESSION['keranjang_kasir'][$id_menu]--;
            if ($_SESSION['keranjang_kasir'][$id_menu] <= 0) {
                unset($_SESSION['keranjang_kasir'][$id_menu]);
            }
        }
    }

    header("Location: buat_pesanan.php");
    exit();
}

// 5. Logika Proses Pembuatan Pesanan & Potong Stok Otomatis (Metode POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['buat_pesanan'])) {
    $nama_pelanggan = mysqli_real_escape_string($database, trim($_POST['nama_pelanggan']));
    $no_meja        = intval($_POST['no_meja']);
    $metode_bayar   = mysqli_real_escape_string($database, $_POST['metode_bayar']);

    if (empty($_SESSION['keranjang_kasir'])) {
        $pesan_error = "Keranjang pesanan masih kosong!";
    } elseif (empty($nama_pelanggan) || $no_meja < 1 || $no_meja > 10) {
        $pesan_error = "Nama pelanggan wajib diisi dan nomor meja harus antara 1 sampai 10!";
    } else {
        $kebutuhan_bahan = [];
        $subtotal = 0;
        $detail_items = [];

        foreach ($_SESSION['keranjang_kasir'] as $id_m => $qty) {
            $q_m = mysqli_query($database, "SELECT * FROM menu WHERE id = $id_m");
            $m_data = mysqli_fetch_assoc($q_m);
            if (!$m_data) continue;

            $subtotal += ($m_data['harga_jual'] * $qty);
            $detail_items[] = [
                'id_menu' => $id_m,
                'harga' => $m_data['harga_jual'],
                'qty' => $qty
            ];

            $kode_menu = !empty($m_data['kode']) ? $m_data['kode'] : 'MNU-' . str_pad($id_m, 3, '0', STR_PAD_LEFT);
            $q_resep = mysqli_query($database, "SELECT * FROM resep WHERE kode_menu = '$kode_menu'");
            
            while ($r = mysqli_fetch_assoc($q_resep)) {
                $nama_b = $r['nama_bahan'];
                if (!isset($kebutuhan_bahan[$nama_b])) {
                    $kebutuhan_bahan[$nama_b] = ['takaran_resep' => 0, 'satuan_resep' => $r['satuan']];
                }
                $kebutuhan_bahan[$nama_b]['takaran_resep'] += ($r['takaran'] * $qty);
            }
        }

        // 6. Pengecekan Ketersediaan Stok Bahan di Database
        $bahan_kurang = [];
        $potongan_stok = [];

        foreach ($kebutuhan_bahan as $nama_b => $info) {
            $nama_b_esc = mysqli_real_escape_string($database, $nama_b);
            $q_b = mysqli_query($database, "SELECT * FROM bahan_baku WHERE nama = '$nama_b_esc'");
            $b_data = mysqli_fetch_assoc($q_b);

            if ($b_data) {
                $butuh_dasar = konversiKeSatuanDasar($info['takaran_resep'], $info['satuan_resep'], $b_data['satuan_dasar']);
                
                // Jika konversi menghasilkan 0 akibat salah satuan, beri peringatan validasi
                if ($butuh_dasar === 0 && $info['satuan_resep'] !== $b_data['satuan_dasar']) {
                    $bahan_kurang[] = "$nama_b (satuan resep tidak valid dengan gudang)";
                } elseif ($b_data['stok'] < $butuh_dasar) {
                    $bahan_kurang[] = "$nama_b (kurang dari stok gudang)";
                } else {
                    $potongan_stok[$b_data['id']] = $butuh_dasar;
                }
            }
        }

        if (!empty($bahan_kurang)) {
            $pesan_error = "Pesanan ditolak! Bahan baku tidak mencukupi atau ada kesalahan satuan: " . implode(", ", $bahan_kurang);
        } else {
            $service = $subtotal * 0.05;
            $pajak   = ($subtotal + $service) * 0.10;
            $total_akhir = $subtotal + $service + $pajak;

            $q_count = mysqli_query($database, "SELECT COUNT(*) as jml FROM transaksi");
            $row_count = mysqli_fetch_assoc($q_count);
            $no_pesanan = '#A-' . str_pad($row_count['jml'] + 1, 4, '0', STR_PAD_LEFT);
            $tanggal = date('Y-m-d H:i:s');

            $sql_trx = "INSERT INTO transaksi (nomor_pesanan, nama_pelanggan, nomor_meja, metode_pembayaran, subtotal, service_charge, pajak, total_akhir, status, tanggal) 
                        VALUES ('$no_pesanan', '$nama_pelanggan', $no_meja, '$metode_bayar', $subtotal, $service, $pajak, $total_akhir, 'Baru', '$tanggal')";

            if (mysqli_query($database, $sql_trx)) {
                $id_transaksi = mysqli_insert_id($database);

                foreach ($detail_items as $item) {
                    $sub_item = $item['harga'] * $item['qty'];
                    mysqli_query($database, "INSERT INTO detail_transaksi (id_transaksi, id_menu, jumlah, harga_satuan, subtotal) 
                                             VALUES ($id_transaksi, {$item['id_menu']}, {$item['qty']}, {$item['harga']}, $sub_item)");
                }

                foreach ($potongan_stok as $id_bahan => $jumlah_potong) {
                    mysqli_query($database, "UPDATE bahan_baku SET stok = stok - $jumlah_potong WHERE id = $id_bahan");
                }

                $_SESSION['keranjang_kasir'] = [];
                header("Location: daftar_pesanan.php");
                exit();
            } else {
                $pesan_error = "Gagal memproses transaksi: " . mysqli_error($database);
            }
        }
    }
}

// 7. AMBIL DATA MENU & STATUS KETERSEDIAAN
$menu_minuman = [];
$menu_makanan = [];

$q_all_menu = mysqli_query($database, "SELECT * FROM menu ORDER BY nama_menu ASC");
while ($m = mysqli_fetch_assoc($q_all_menu)) {
    $id_m = $m['id'];
    $kode_m = !empty($m['kode']) ? $m['kode'] : 'MNU-' . str_pad($id_m, 3, '0', STR_PAD_LEFT);

    $q_r = mysqli_query($database, "SELECT * FROM resep WHERE kode_menu = '$kode_m'");
    $jumlah_resep = mysqli_num_rows($q_r);

    $status_tombol = 'tersedia';

    if (isset($m['status']) && strtolower($m['status']) === 'nonaktif') {
        $status_tombol = 'nonaktif';
    } elseif ($jumlah_resep === 0) {
        $status_tombol = 'belum_resep';
    } else {
        while ($r = mysqli_fetch_assoc($q_r)) {
            $nb = mysqli_real_escape_string($database, $r['nama_bahan']);
            $qb = mysqli_query($database, "SELECT stok, satuan_dasar FROM bahan_baku WHERE nama = '$nb'");
            $bd = mysqli_fetch_assoc($qb);
            if ($bd) {
                $butuh = konversiKeSatuanDasar($r['takaran'], $r['satuan'], $bd['satuan_dasar']);
                if ($bd['stok'] < $butuh) {
                    $status_tombol = 'habis';
                    break;
                }
            }
        }
    }

    $m['status_tombol'] = $status_tombol;

    if (strtolower($m['kategori']) === 'makanan') {
        $menu_makanan[] = $m;
    } else {
        $menu_minuman[] = $m;
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kedai Kopi Senja - Buat Pesanan</title>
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
            overflow: hidden;
        }
        .sidebar {
            width: 250px;
            background-color: #2c221e;
            padding: 20px;
            display: flex;
            flex-direction: column;
            box-shadow: 2px 0 5px rgba(0, 0, 0, 0.1);
            color: #fff;
            flex-shrink: 0;
        }
        .brand-header {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 25px;
        }
        .brand-header img {
            width: 38px;
            height: 38px;
            object-fit: contain;
        }
        .brand-header span {
            font-size: 16px;
            font-weight: bold;
            color: #fff;
        }
        .sidebar-category {
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: 1px;
            color: #9e8e86;
            margin-bottom: 10px;
        }
        .sidebar ul {
            list-style-type: none;
            display: flex;
            flex-direction: column;
            gap: 6px;
            flex: 1;
        }
        .sidebar a {
            text-decoration: none;
            color: #ccc;
            font-size: 13px;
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
            font-size: 13px;
            margin-top: auto;
        }
        .logout-button:hover {
            background-color: #a93226;
        }

        .main-content {
            flex: 1;
            padding: 25px 30px;
            background-color: #f7f3ec;
            overflow-y: auto;
            display: grid;
            grid-template-columns: 1fr 370px;
            gap: 25px;
            align-content: start;
        }
        .header-title {
            grid-column: span 2;
        }
        .header-title h1 {
            font-size: 24px;
            font-weight: bold;
            color: #2c221e;
        }
        .header-title p {
            font-size: 13px;
            color: #777;
            margin-top: 2px;
        }

        .alert-error {
            grid-column: span 2;
            background-color: #f8d7da;
            color: #721c24;
            padding: 12px 15px;
            border-radius: 6px;
            font-size: 13px;
            border: 1px solid #f5c6cb;
        }

        .menu-container {
            display: flex;
            flex-direction: column;
            gap: 22px;
        }
        .menu-category-section h3 {
            font-size: 16px;
            font-weight: bold;
            color: #2c221e;
            margin-bottom: 12px;
            border-bottom: 2px solid #e8e0d5;
            padding-bottom: 6px;
        }
        .menu-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(160px, 1fr));
            gap: 14px;
        }
        .menu-card {
            background: #fff;
            border: 1px solid #e8e0d5;
            border-radius: 10px;
            padding: 14px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            box-shadow: 0 2px 5px rgba(0,0,0,0.03);
            min-height: 115px;
        }
        .menu-card h4 {
            font-size: 14px;
            color: #2c221e;
            margin-bottom: 4px;
        }
        .menu-card.disabled h4 {
            color: #888;
        }
        .menu-card .price {
            font-size: 13px;
            color: #b86b35;
            font-weight: bold;
            margin-bottom: 12px;
        }
        .btn-tambah {
            background-color: #a6622e;
            color: #fff;
            border: none;
            padding: 7px;
            border-radius: 6px;
            font-size: 12px;
            font-weight: bold;
            cursor: pointer;
            text-align: center;
            text-decoration: none;
            display: block;
            transition: 0.2s;
        }
        .btn-tambah:hover {
            background-color: #8c5022;
        }
        .badge-status {
            padding: 7px;
            border-radius: 6px;
            font-size: 11px;
            font-weight: bold;
            text-align: center;
            display: block;
        }
        .badge-habis {
            background-color: #fceaea;
            color: #c0392b;
        }
        .badge-nonaktif, .badge-resep {
            background-color: #f4efe6;
            color: #8c7b70;
        }

        .cart-section {
            background: #fff;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
            border: 1px solid #e8e0d5;
            position: sticky;
            top: 0;
        }
        .cart-section h3 {
            font-size: 16px;
            color: #2c221e;
            margin-bottom: 12px;
        }
        .cart-list {
            border-bottom: 1px solid #eee;
            margin-bottom: 14px;
            min-height: 90px;
            max-height: 210px;
            overflow-y: auto;
            padding-bottom: 8px;
        }
        .cart-empty-text {
            text-align: center;
            color: #888;
            font-size: 13px;
            margin-top: 28px;
        }
        .cart-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 8px 0;
            border-bottom: 1px dashed #f0ebe1;
            font-size: 13px;
        }
        .cart-item-info strong {
            display: block;
            color: #2c221e;
        }
        .cart-item-info span {
            font-size: 12px;
            color: #b86b35;
        }
        .qty-controls {
            display: flex;
            align-items: center;
            gap: 6px;
        }
        .btn-qty {
            width: 24px;
            height: 24px;
            background: #f4efe6;
            color: #2c221e;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: 4px;
            font-weight: bold;
            font-size: 14px;
        }
        .btn-qty:hover {
            background: #e2d8c8;
        }
        .form-group {
            margin-bottom: 11px;
        }
        .form-group label {
            display: block;
            font-size: 12px;
            font-weight: bold;
            color: #2c221e;
            margin-bottom: 4px;
        }
        .form-group input, .form-group select {
            width: 100%;
            padding: 8px 10px;
            border: 1px solid #ccc;
            border-radius: 6px;
            font-size: 13px;
            background-color: #fff;
        }
        .payment-summary {
            font-size: 13px;
            color: #444;
            margin-bottom: 14px;
            border-top: 1px solid #eee;
            padding-top: 10px;
        }
        .summary-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 5px;
        }
        .summary-row.total {
            font-size: 15px;
            font-weight: bold;
            color: #2c221e;
            border-top: 1px solid #e8e0d5;
            padding-top: 8px;
            margin-top: 6px;
        }
        .btn-pesan {
            background-color: #a6622e;
            color: #fff;
            width: 100%;
            padding: 11px;
            border: none;
            border-radius: 6px;
            font-weight: bold;
            cursor: pointer;
            font-size: 14px;
            transition: 0.2s;
        }
        .btn-pesan:hover {
            background-color: #8c5022;
        }
    </style>
</head>
<body>

    <div class="sidebar">
        <div class="brand-header">
            <img src="../asset/logo_senja.png" alt="Logo">
            <span>Kedai Kopi Senja</span>
        </div>
        <div class="sidebar-category">Kasir</div>
        <ul>
            <li><a href="buat_pesanan.php" class="active">Buat Pesanan</a></li>
            <li><a href="daftar_pesanan.php">Daftar Pesanan</a></li>
            <li><a href="reset_password.php">Reset Password Pelanggan</a></li>
            <li><a href="ganti_password.php">Ganti Password</a></li>
        </ul>
        <a href="../manager/logout.php" class="logout-button">Keluar</a>
    </div>

    <div class="main-content">
        <div class="header-title">
            <h1>Buat Pesanan</h1>
            <p>Daftar menu.</p>
        </div>

        <?php if (!empty($pesan_error)): ?>
            <div class="alert-error"><?php echo htmlspecialchars($pesan_error); ?></div>
        <?php endif; ?>

        <!-- Kolom Kiri: Daftar Menu -->
        <div class="menu-container">
            
            <!-- Kategori Minuman -->
            <div class="menu-category-section">
                <h3>Minuman</h3>
                <div class="menu-grid">
                    <?php if (!empty($menu_minuman)): ?>
                        <?php foreach ($menu_minuman as $m): ?>
                            <div class="menu-card <?php echo ($m['status_tombol'] !== 'tersedia') ? 'disabled' : ''; ?>">
                                <div>
                                    <h4><?php echo htmlspecialchars($m['nama_menu']); ?></h4>
                                    <p class="price">Rp <?php echo number_format($m['harga_jual'], 0, ',', '.'); ?></p>
                                </div>
                                <?php if ($m['status_tombol'] === 'tersedia'): ?>
                                    <a href="buat_pesanan.php?aksi=tambah&id=<?php echo $m['id']; ?>" class="btn-tambah">+ Tambah</a>
                                <?php elseif ($m['status_tombol'] === 'habis'): ?>
                                    <span class="badge-status badge-habis">Habis</span>
                                <?php elseif ($m['status_tombol'] === 'nonaktif'): ?>
                                    <span class="badge-status badge-nonaktif">Nonaktif</span>
                                <?php else: ?>
                                    <span class="badge-status badge-resep">Belum ada resep</span>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <p style="font-size: 13px; color: #777;">Belum ada menu minuman.</p>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Kategori Makanan -->
            <div class="menu-category-section">
                <h3>Makanan</h3>
                <div class="menu-grid">
                    <?php if (!empty($menu_makanan)): ?>
                        <?php foreach ($menu_makanan as $m): ?>
                            <div class="menu-card <?php echo ($m['status_tombol'] !== 'tersedia') ? 'disabled' : ''; ?>">
                                <div>
                                    <h4><?php echo htmlspecialchars($m['nama_menu']); ?></h4>
                                    <p class="price">Rp <?php echo number_format($m['harga_jual'], 0, ',', '.'); ?></p>
                                </div>
                                <?php if ($m['status_tombol'] === 'tersedia'): ?>
                                    <a href="buat_pesanan.php?aksi=tambah&id=<?php echo $m['id']; ?>" class="btn-tambah">+ Tambah</a>
                                <?php elseif ($m['status_tombol'] === 'habis'): ?>
                                    <span class="badge-status badge-habis">Habis</span>
                                <?php elseif ($m['status_tombol'] === 'nonaktif'): ?>
                                    <span class="badge-status badge-nonaktif">Nonaktif</span>
                                <?php else: ?>
                                    <span class="badge-status badge-resep">Belum ada resep</span>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <p style="font-size: 13px; color: #777;">Belum ada menu makanan.</p>
                    <?php endif; ?>
                </div>
            </div>

        </div>

        <!-- Kolom Kanan: Keranjang & Form -->
        <div class="cart-section">
            <h3>Pesanan</h3>
            <div class="cart-list">
                <?php
                $subtotal_tampil = 0;
                if (!empty($_SESSION['keranjang_kasir'])):
                    foreach ($_SESSION['keranjang_kasir'] as $id_k => $qty_k):
                        $q_item = mysqli_query($database, "SELECT * FROM menu WHERE id = $id_k");
                        $d_item = mysqli_fetch_assoc($q_item);
                        if (!$d_item) continue;
                        $sub_baris = $d_item['harga_jual'] * $qty_k;
                        $subtotal_tampil += $sub_baris;
                ?>
                    <div class="cart-item">
                        <div class="cart-item-info">
                            <strong><?php echo htmlspecialchars($d_item['nama_menu']); ?></strong>
                            <span>Rp <?php echo number_format($sub_baris, 0, ',', '.'); ?></span>
                        </div>
                        <div class="qty-controls">
                            <a href="buat_pesanan.php?aksi=kurang&id=<?php echo $id_k; ?>" class="btn-qty">-</a>
                            <span><?php echo $qty_k; ?></span>
                            <a href="buat_pesanan.php?aksi=tambah&id=<?php echo $id_k; ?>" class="btn-qty">+</a>
                        </div>
                    </div>
                <?php
                    endforeach;
                else:
                ?>
                    <div class="cart-empty-text">Belum ada item dipilih</div>
                <?php endif; ?>
            </div>

            <?php
            $service_tampil = $subtotal_tampil * 0.05;
            $pajak_tampil   = ($subtotal_tampil + $service_tampil) * 0.10;
            $total_tampil   = $subtotal_tampil + $service_tampil + $pajak_tampil;
            ?>

            <form action="" method="POST">
                <div class="form-group">
                    <label for="nama_pelanggan">Nama Pelanggan:</label>
                    <input type="text" name="nama_pelanggan" id="nama_pelanggan" placeholder="Masukkan nama pelanggan" required>
                </div>

                <div class="form-group">
                    <label for="no_meja">Nomor Meja (1-10):</label>
                    <input type="number" name="no_meja" id="no_meja" min="1" max="10" placeholder="Contoh: 4" required>
                </div>

                <div class="form-group">
                    <label for="metode_bayar">Metode Bayar:</label>
                    <select name="metode_bayar" id="metode_bayar" required>
                        <option value="Tunai">Tunai</option>
                        <option value="QRIS">QRIS</option>
                    </select>
                </div>

                <div class="payment-summary">
                    <div class="summary-row">
                        <span>Subtotal</span>
                        <span>Rp <?php echo number_format($subtotal_tampil, 0, ',', '.'); ?></span>
                    </div>
                    <div class="summary-row">
                        <span>Service 5%</span>
                        <span>Rp <?php echo number_format($service_tampil, 0, ',', '.'); ?></span>
                    </div>
                    <div class="summary-row">
                        <span>Pajak 10%</span>
                        <span>Rp <?php echo number_format($pajak_tampil, 0, ',', '.'); ?></span>
                    </div>
                    <div class="summary-row total">
                        <span>Total</span>
                        <span>Rp <?php echo number_format($total_tampil, 0, ',', '.'); ?></span>
                    </div>
                </div>

                <button type="submit" name="buat_pesanan" class="btn-pesan">Buat Pesanan</button>
            </form>
        </div>

    </div>

</body>
</html>