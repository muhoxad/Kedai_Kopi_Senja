<?php
// ==========================================
// 1. INISIALISASI SESI DAN KONEKSI DATABASE
// ==========================================
session_start();
require_once '../manager/koneksi.php';

// Memastikan hanya Kasir yang bisa mengakses halaman ini
if (!isset($_SESSION['username']) || $_SESSION['peran'] !== 'Kasir') {
    header("Location: ../manager/login.php");
    exit();
}

$pesan_sukses = "";
$pesan_error  = "";

// Ambil pesan sukses dari URL jika ada
if (isset($_GET['sukses'])) {
    $pesan_sukses = "Pesanan " . htmlspecialchars($_GET['sukses']) . " berhasil dibuat!";
}


// ==========================================
// helper FUNGSI KONVERSI SATUAN
// ==========================================
function konversiKeSatuanDasar($takaran, $satuan_resep, $satuan_dasar) {
    $sr = strtolower(trim($satuan_resep));
    $sd = strtolower(trim($satuan_dasar));

    if ($sr === 'g' && $sd === 'kg') return $takaran / 1000;
    if ($sr === 'kg' && $sd === 'g') return $takaran * 1000;
    if ($sr === 'ml' && ($sd === 'liter' || $sd === 'l')) return $takaran / 1000;
    if (($sr === 'liter' || $sr === 'l') && $sd === 'ml') return $takaran * 1000;

    return $takaran;
}


// ==========================================
// 2. LOGIKA UBAH STATUS & PENGEMBALIAN STOK SAAT BATAL
// ==========================================
if (isset($_GET['aksi']) && isset($_GET['id'])) {
    $id_trx = intval($_GET['id']);
    $aksi   = $_GET['aksi'];

    if ($aksi === 'proses') {
        // Ubah status dari Baru menjadi Diproses
        $update_sql = "UPDATE transaksi SET status = 'Diproses' WHERE id = $id_trx";
        mysqli_query($database, $update_sql);
        header("Location: daftar_pesanan.php");
        exit();

    } elseif ($aksi === 'selesai') {
        // Ubah status menjadi Selesai
        $update_sql = "UPDATE transaksi SET status = 'Selesai' WHERE id = $id_trx";
        mysqli_query($database, $update_sql);
        header("Location: daftar_pesanan.php");
        exit();

    } elseif ($aksi === 'batal') {
        // Ambil data transaksi untuk memastikan statusnya masih 'Baru'
        $q_cek = mysqli_query($database, "SELECT * FROM transaksi WHERE id = $id_trx");
        $data_trx = mysqli_fetch_assoc($q_cek);

        if ($data_trx && $data_trx['status'] === 'Baru') {
            // 1. Ambil detail menu apa saja yang dibeli pada transaksi ini
            $q_det = mysqli_query($database, "SELECT dt.*, m.kode FROM detail_transaksi dt JOIN menu m ON dt.id_menu = m.id WHERE dt.id_transaksi = $id_trx");
            
            while ($det = mysqli_fetch_assoc($q_det)) {
                $id_m = $det['id_menu'];
                $qty  = $det['jumlah'];

                // Cari resep berdasarkan kode menu
                $q_m_info = mysqli_query($database, "SELECT * FROM menu WHERE id = $id_m");
                $m_info = mysqli_fetch_assoc($q_m_info);
                $kode_menu = !empty($m_info['kode']) ? $m_info['kode'] : 'MNU-' . str_pad($id_m, 3, '0', STR_PAD_LEFT);

                $q_resep = mysqli_query($database, "SELECT * FROM resep WHERE kode_menu = '$kode_menu'");
                
                while ($r = mysqli_fetch_assoc($q_resep)) {
                    $nama_b = mysqli_real_escape_string($database, $r['nama_bahan']);
                    $takaran_kembali = $r['takaran'] * $qty;
                    $satuan_resep = $r['satuan'];

                    // Cek data bahan baku di gudang
                    $q_b = mysqli_query($database, "SELECT * FROM bahan_baku WHERE nama = '$nama_b'");
                    $b_data = mysqli_fetch_assoc($q_b);

                    if ($b_data) {
                        // Konversi takaran resep ke satuan dasar gudang
                        $jumlah_kembali = konversiKeSatuanDasar($takaran_kembali, $satuan_resep, $b_data['satuan_dasar']);
                        
                        // Kembalikan/tambahkan stok ke tabel bahan_baku
                        mysqli_query($database, "UPDATE bahan_baku SET stok = stok + $jumlah_kembali WHERE id = {$b_data['id']}");
                    }
                }
            }

            // 2. Ubah status transaksi menjadi 'Dibatalkan'
            mysqli_query($database, "UPDATE transaksi SET status = 'Dibatalkan' WHERE id = $id_trx");
        }

        header("Location: daftar_pesanan.php");
        exit();
    }
}


// ==========================================
// 3. AMBIL & KELOMPOKKAN TRANSAKSI PER STATUS
// ==========================================
$pesanan_baru     = [];
$pesanan_diproses = [];
$pesanan_selesai  = [];

$query_transaksi = "SELECT * FROM transaksi WHERE status != 'Dibatalkan' ORDER BY id DESC";
$result_transaksi = mysqli_query($database, $query_transaksi);

if ($result_transaksi) {
    while ($row = mysqli_fetch_assoc($result_transaksi)) {
        $id_t = $row['id'];
        $q_detail = mysqli_query($database, "SELECT dt.*, m.nama_menu 
                                             FROM detail_transaksi dt 
                                             JOIN menu m ON dt.id_menu = m.id 
                                             WHERE dt.id_transaksi = $id_t");
        $items = [];
        while ($d = mysqli_fetch_assoc($q_detail)) {
            $items[] = $d;
        }
        $row['items'] = $items;

        if ($row['status'] === 'Baru') {
            $pesanan_baru[] = $row;
        } elseif ($row['status'] === 'Diproses') {
            $pesanan_diproses[] = $row;
        } elseif ($row['status'] === 'Selesai') {
            $pesanan_selesai[] = $row;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kedai Kopi Senja - Daftar Pesanan</title>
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

        /* Sidebar Kasir */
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
        .sidebar a:hover,
        .sidebar a.active {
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

        /* Konten Utama */
        .main-content {
            flex: 1;
            padding: 25px 30px;
            background-color: #f7f3ec;
            overflow-y: auto;
        }
        .header-title {
            margin-bottom: 20px;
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

        /* Notifikasi */
        .alert-success {
            background-color: #d4edda;
            color: #155724;
            padding: 12px 15px;
            border-radius: 6px;
            font-size: 13px;
            border: 1px solid #c3e6cb;
            margin-bottom: 20px;
        }
        .alert-error {
            background-color: #f8d7da;
            color: #721c24;
            padding: 12px 15px;
            border-radius: 6px;
            font-size: 13px;
            border: 1px solid #f5c6cb;
            margin-bottom: 20px;
        }

        /* Layout 3 Kolom Status (Baru, Diproses, Selesai) */
        .status-columns {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 20px;
            align-items: start;
        }
        .status-column {
            background-color: #f0ebe1;
            padding: 15px;
            border-radius: 10px;
            border: 1px solid #e5ddd0;
        }
        .column-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 14px;
            padding-bottom: 8px;
            border-bottom: 2px solid #e2d8c8;
        }
        .column-header h3 {
            font-size: 15px;
            font-weight: bold;
            color: #2c221e;
        }
        .count-badge {
            background-color: #2c221e;
            color: #fff;
            font-size: 11px;
            font-weight: bold;
            padding: 2px 8px;
            border-radius: 12px;
        }

        /* Kartu Pesanan */
        .order-list {
            display: flex;
            flex-direction: column;
            gap: 12px;
        }
        .order-card {
            background: #fff;
            border: 1px solid #e8e0d5;
            border-radius: 8px;
            padding: 15px;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.03);
        }
        .order-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 6px;
        }
        .order-id {
            font-weight: bold;
            font-size: 15px;
            color: #2c221e;
        }
        .order-meta {
            font-size: 12px;
            color: #777;
            margin-bottom: 10px;
        }
        .order-meta strong {
            color: #2c221e;
        }
        .order-items {
            font-size: 13px;
            border-top: 1px dashed #eee;
            border-bottom: 1px dashed #eee;
            padding: 8px 0;
            margin-bottom: 10px;
        }
        .order-item-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 4px;
            color: #333;
        }
        .order-total {
            display: flex;
            justify-content: space-between;
            font-weight: bold;
            font-size: 14px;
            color: #2c221e;
            margin-bottom: 12px;
        }
        .order-total span:last-child {
            color: #b86b35;
        }

        /* Tombol Aksi */
        .order-actions {
            display: flex;
            gap: 8px;
        }
        .btn-action {
            flex: 1;
            padding: 8px;
            border: none;
            border-radius: 6px;
            font-size: 12px;
            font-weight: bold;
            cursor: pointer;
            text-align: center;
            text-decoration: none;
            display: block;
            transition: 0.2s;
        }
        .btn-proses {
            background-color: #a6622e;
            color: #fff;
        }
        .btn-proses:hover {
            background-color: #8c5022;
        }
        .btn-selesai {
            background-color: #27ae60;
            color: #fff;
        }
        .btn-selesai:hover {
            background-color: #219653;
        }
        .btn-batal {
            background-color: #f4efe6;
            color: #c0392b;
            border: 1px solid #e0d5c5;
        }
        .btn-batal:hover {
            background-color: #fceaea;
        }
        .btn-struk {
            background-color: #2c221e;
            color: #fff;
        }
        .btn-struk:hover {
            background-color: #1f1815;
        }
        .empty-text {
            text-align: center;
            font-size: 12px;
            color: #888;
            padding: 20px 0;
        }
    </style>
</head>
<body>

    <!-- Sidebar Navigasi Kasir -->
    <div class="sidebar">
        <div class="brand-header">
            <img src="../asset/logo_senja.png" alt="Logo">
            <span>Kedai Kopi Senja</span>
        </div>
        <div class="sidebar-category">Kasir</div>
        <ul>
            <li><a href="buat_pesanan.php">Buat Pesanan</a></li>
            <li><a href="daftar_pesanan.php" class="active">Daftar Pesanan</a></li>
            <li><a href="reset_password.php">Reset Password Pelanggan</a></li>
            <li><a href="ganti_password.php">Ganti Password</a></li>
        </ul>
        <a href="../manager/logout.php" class="logout-button">Keluar</a>
    </div>

    <!-- Konten Utama -->
    <div class="main-content">
        <div class="header-title">
            <h1>Daftar Pesanan</h1>
            <p>Hanya Kasir yang mengubah status dan membatalkan pesanan.</p>
        </div>

        <?php if (!empty($pesan_sukses)): ?>
            <div class="alert-success"><?php echo $pesan_sukses; ?></div>
        <?php endif; ?>
        <?php if (!empty($pesan_error)): ?>
            <div class="alert-error"><?php echo $pesan_error; ?></div>
        <?php endif; ?>

        <!-- 3 Kolom Status Sesuai Mockup -->
        <div class="status-columns">

            <!-- KOLOM 1: BARU (Tombol Proses & Batalkan Aktif, Stok Kembali Jika Batal) -->
            <div class="status-column">
                <div class="column-header">
                    <h3>Baru</h3>
                    <span class="count-badge"><?php echo count($pesanan_baru); ?></span>
                </div>
                <div class="order-list">
                    <?php if (!empty($pesanan_baru)): ?>
                        <?php foreach ($pesanan_baru as $p): ?>
                            <div class="order-card">
                                <div class="order-header">
                                    <span class="order-id"><?php echo htmlspecialchars($p['nomor_pesanan']); ?></span>
                                </div>
                                <div class="order-meta">
                                    <strong><?php echo htmlspecialchars($p['nama_pelanggan']); ?></strong> &bull; Meja <?php echo $p['nomor_meja']; ?> | <?php echo htmlspecialchars($p['metode_pembayaran']); ?>
                                </div>
                                <div class="order-items">
                                    <?php foreach ($p['items'] as $item): ?>
                                        <div class="order-item-row">
                                            <span><?php echo htmlspecialchars($item['nama_menu']); ?> x<?php echo $item['jumlah']; ?></span>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                                <div class="order-total">
                                    <span>Total</span>
                                    <span>Rp <?php echo number_format($p['total_akhir'], 0, ',', '.'); ?></span>
                                </div>
                                <div class="order-actions">
                                    <a href="daftar_pesanan.php?aksi=proses&id=<?php echo $p['id']; ?>" class="btn-action btn-proses">Proses</a>
                                    <a href="daftar_pesanan.php?aksi=batal&id=<?php echo $p['id']; ?>" class="btn-action btn-batal" onclick="return confirm('Batalkan pesanan ini? Stok bahan akan dikembalikan.')">Batalkan</a>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="empty-text">Tidak ada pesanan baru</div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- KOLOM 2: DIPROSES (Tombol Selesai, Tombol Batal Dihilangkan Sesuai Aturan) -->
            <div class="status-column">
                <div class="column-header">
                    <h3>Diproses</h3>
                    <span class="count-badge"><?php echo count($pesanan_diproses); ?></span>
                </div>
                <div class="order-list">
                    <?php if (!empty($pesanan_diproses)): ?>
                        <?php foreach ($pesanan_diproses as $p): ?>
                            <div class="order-card">
                                <div class="order-header">
                                    <span class="order-id"><?php echo htmlspecialchars($p['nomor_pesanan']); ?></span>
                                </div>
                                <div class="order-meta">
                                    <strong><?php echo htmlspecialchars($p['nama_pelanggan']); ?></strong> &bull; Meja <?php echo $p['nomor_meja']; ?> | <?php echo htmlspecialchars($p['metode_pembayaran']); ?>
                                </div>
                                <div class="order-items">
                                    <?php foreach ($p['items'] as $item): ?>
                                        <div class="order-item-row">
                                            <span><?php echo htmlspecialchars($item['nama_menu']); ?> x<?php echo $item['jumlah']; ?></span>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                                <div class="order-total">
                                    <span>Total</span>
                                    <span>Rp <?php echo number_format($p['total_akhir'], 0, ',', '.'); ?></span>
                                </div>
                                <div class="order-actions">
                                    <a href="daftar_pesanan.php?aksi=selesai&id=<?php echo $p['id']; ?>" class="btn-action btn-selesai" style="flex: 2;">Selesai</a>
                                    <!-- Tombol Batal sengaja tidak ada karena sudah diproses -->
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="empty-text">Tidak ada pesanan diproses</div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- KOLOM 3: SELESAI -->
            <div class="status-column">
                <div class="column-header">
                    <h3>Selesai</h3>
                    <span class="count-badge"><?php echo count($pesanan_selesai); ?></span>
                </div>
                <div class="order-list">
                    <?php if (!empty($pesanan_selesai)): ?>
                        <?php foreach ($pesanan_selesai as $p): ?>
                            <div class="order-card">
                                <div class="order-header">
                                    <span class="order-id"><?php echo htmlspecialchars($p['nomor_pesanan']); ?></span>
                                </div>
                                <div class="order-meta">
                                    <strong><?php echo htmlspecialchars($p['nama_pelanggan']); ?></strong> &bull; Meja <?php echo $p['nomor_meja']; ?> | <?php echo htmlspecialchars($p['metode_pembayaran']); ?>
                                </div>
                                <div class="order-items">
                                    <?php foreach ($p['items'] as $item): ?>
                                        <div class="order-item-row">
                                            <span><?php echo htmlspecialchars($item['nama_menu']); ?> x<?php echo $item['jumlah']; ?></span>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                                <div class="order-total">
                                    <span>Total</span>
                                    <span>Rp <?php echo number_format($p['total_akhir'], 0, ',', '.'); ?></span>
                                </div>
                                <div class="order-actions">
                                    <a href="struk.php?id=<?php echo $p['id']; ?>" class="btn-action btn-struk">Lihat Struk</a>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="empty-text">Belum ada pesanan selesai</div>
                    <?php endif; ?>
                </div>
            </div>

        </div>
    </div>

</body>
</html>