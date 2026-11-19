<?php
// ==========================================
// 1. INISIALISASI SESI DAN KONEKSI DATABASE
// ==========================================
session_start();
require_once '../manager/koneksi.php';

// Memastikan hanya Kasir yang bisa mengakses halaman struk ini
if (!isset($_SESSION['username']) || $_SESSION['peran'] !== 'Kasir') {
    header("Location: ../manager/login.php");
    exit();
}

// Mengambil ID transaksi dari parameter URL
$id_trx = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Ambil data transaksi utama dari database
$q_trx = mysqli_query($database, "SELECT * FROM transaksi WHERE id = $id_trx");
$transaksi = mysqli_fetch_assoc($q_trx);

// Jika transaksi tidak ditemukan, kembalikan ke halaman daftar pesanan
if (!$transaksi) {
    header("Location: daftar_pesanan.php");
    exit();
}

// Ambil rincian detail menu yang dibeli pada transaksi ini
$q_detail = mysqli_query($database, "SELECT dt.*, m.nama_menu 
                                     FROM detail_transaksi dt 
                                     JOIN menu m ON dt.id_menu = m.id 
                                     WHERE dt.id_transaksi = $id_trx");
$detail_items = [];
while ($d = mysqli_fetch_assoc($q_detail)) {
    $detail_items[] = $d;
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Struk Pembayaran - <?php echo htmlspecialchars($transaksi['nomor_pesanan']); ?></title>
    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
            font-family: 'Courier New', Courier, monospace;
        }
        body {
            background-color: #f7f3ec;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            padding: 20px;
        }

        /* Kontainer Kertas Struk */
        .receipt-container {
            width: 380px;
            background: #fff;
            padding: 25px;
            border-radius: 4px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.08);
            border: 1px dashed #ccc;
        }

        /* Bagian Header Struk */
        .receipt-header {
            text-align: center;
            margin-bottom: 15px;
            border-bottom: 1px dashed #333;
            padding-bottom: 12px;
        }
        .receipt-header h2 {
            font-size: 18px;
            font-weight: bold;
            color: #2c221e;
            margin-bottom: 4px;
        }
        .receipt-header p {
            font-size: 12px;
            color: #555;
        }

        /* Informasi Transaksi */
        .receipt-info {
            font-size: 12px;
            margin-bottom: 15px;
            border-bottom: 1px dashed #333;
            padding-bottom: 10px;
        }
        .info-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 4px;
        }

        /* Tabel Rincian Item Menu */
        .receipt-items {
            font-size: 12px;
            margin-bottom: 15px;
            border-bottom: 1px dashed #333;
            padding-bottom: 10px;
        }
        .item-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 6px;
        }
        .item-name {
            flex: 1;
        }
        .item-qty {
            width: 40px;
            text-align: center;
        }
        .item-subtotal {
            width: 80px;
            text-align: right;
        }

        /* Rincian Pembayaran */
        .receipt-summary {
            font-size: 12px;
            margin-bottom: 20px;
        }
        .summary-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 5px;
        }
        .summary-row.total {
            font-size: 14px;
            font-weight: bold;
            border-top: 1px solid #333;
            border-bottom: 1px solid #333;
            padding: 6px 0;
            margin-top: 6px;
        }

        /* Footer Struk */
        .receipt-footer {
            text-align: center;
            font-size: 11px;
            color: #666;
            margin-bottom: 20px;
        }

        /* Tombol Kembali */
        .action-buttons {
            display: flex;
        }
        .btn-back {
            width: 100%;
            padding: 10px;
            border: none;
            border-radius: 6px;
            font-size: 13px;
            font-weight: bold;
            cursor: pointer;
            text-align: center;
            text-decoration: none;
            background-color: #2c221e;
            color: #fff;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            transition: 0.2s;
        }
        .btn-back:hover {
            background-color: #1f1815;
        }
    </style>
</head>
<body>

    <div class="receipt-container">
        
        <!-- Header Struk -->
        <div class="receipt-header">
            <h2>KEDAI KOPI SENJA</h2>
            <p>Jl. Kenangan Senja No. 10, Kota Cimahi</p>
            <p>Telp: 0812-3456-7890</p>
        </div>

        <!-- Info Nota & Pelanggan -->
        <div class="receipt-info">
            <div class="info-row">
                <span>No. Pesanan:</span>
                <strong><?php echo htmlspecialchars($transaksi['nomor_pesanan']); ?></strong>
            </div>
            <div class="info-row">
                <span>Tanggal:</span>
                <span><?php echo date('d/m/Y H:i', strtotime($transaksi['tanggal'])); ?></span>
            </div>
            <div class="info-row">
                <span>Pelanggan:</span>
                <span><?php echo htmlspecialchars($transaksi['nama_pelanggan']); ?> (Meja <?php echo $transaksi['nomor_meja']; ?>)</span>
            </div>
            <div class="info-row">
                <span>Kasir:</span>
                <span><?php echo htmlspecialchars($_SESSION['username']); ?></span>
            </div>
            <div class="info-row">
                <span>Pembayaran:</span>
                <span><?php echo htmlspecialchars($transaksi['metode_pembayaran']); ?></span>
            </div>
        </div>

        <!-- Rincian Item Menu yang Dibeli -->
        <div class="receipt-items">
            <div style="font-weight: bold; margin-bottom: 6px; display: flex; justify-content: space-between;">
                <span>Item</span>
                <span>Qty/Subtotal</span>
            </div>
            <?php foreach ($detail_items as $item): ?>
                <div class="item-row">
                    <span class="item-name"><?php echo htmlspecialchars($item['nama_menu']); ?></span>
                    <span class="item-qty">x<?php echo $item['jumlah']; ?></span>
                    <span class="item-subtotal">Rp <?php echo number_format($item['subtotal'], 0, ',', '.'); ?></span>
                </div>
            <?php endforeach; ?>
        </div>

        <!-- Rincian Perhitungan Biaya -->
        <div class="receipt-summary">
            <div class="summary-row">
                <span>Subtotal</span>
                <span>Rp <?php echo number_format($transaksi['subtotal'], 0, ',', '.'); ?></span>
            </div>
            <div class="summary-row">
                <span>Service 5%</span>
                <span>Rp <?php echo number_format($transaksi['service_charge'], 0, ',', '.'); ?></span>
            </div>
            <div class="summary-row">
                <span>Pajak 10%</span>
                <span>Rp <?php echo number_format($transaksi['pajak'], 0, ',', '.'); ?></span>
            </div>
            <div class="summary-row total">
                <span>TOTAL AKHIR</span>
                <span>Rp <?php echo number_format($transaksi['total_akhir'], 0, ',', '.'); ?></span>
            </div>
        </div>

        <!-- Footer / Ucapan Terima Kasih -->
        <div class="receipt-footer">
            <p>*** TERIMA KASIH ATAS KUNJUNGAN ANDA ***</p>
            <p>Silakan Datang Kembali di Kedai Kopi Senja</p>
        </div>

        <!-- Tombol Kembali -->
        <div class="action-buttons">
            <a href="daftar_pesanan.php" class="btn-back">Kembali ke Daftar Pesanan</a>
        </div>

    </div>

</body>
</html>