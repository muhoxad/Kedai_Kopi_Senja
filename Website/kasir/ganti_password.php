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

$username_login = $_SESSION['username'];

// Ambil data akun kasir yang sedang login saat ini dari database
$q_user = mysqli_query($database, "SELECT * FROM pengguna WHERE username = '$username_login'");
$data_user = mysqli_fetch_assoc($q_user);


// ==========================================
// 2. LOGIKA PROSES GANTI PASSWORD
// ==========================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $password_lama      = $_POST['password_lama'] ?? '';
    $password_baru      = $_POST['password_baru'] ?? '';
    $konfirmasi_password = $_POST['konfirmasi_password'] ?? '';

    // Validasi input kosong
    if (empty($password_lama) || empty($password_baru) || empty($konfirmasi_password)) {
        $pesan_error = "Semua kolom form password wajib diisi!";
    } 
    // Validasi apakah password lama sesuai dengan yang ada di database
    elseif ($password_lama !== $data_user['password']) {
        $pesan_error = "Password lama yang Anda masukkan salah!";
    } 
    // Validasi apakah password baru dan konfirmasi cocok
    elseif ($password_baru !== $konfirmasi_password) {
        $pesan_error = "Konfirmasi password baru tidak cocok!";
    } 
    else {
        // Update password baru ke database
        $update_sql = "UPDATE pengguna SET password = '$password_baru' WHERE username = '$username_login'";
        if (mysqli_query($database, $update_sql)) {
            $pesan_sukses = "Password berhasil diperbarui!";
            // Refresh data user
            $q_user = mysqli_query($database, "SELECT * FROM pengguna WHERE username = '$username_login'");
            $data_user = mysqli_fetch_assoc($q_user);
        } else {
            $pesan_error = "Gagal memperbarui password: " . mysqli_error($database);
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kedai Kopi Senja - Ganti Password Kasir</title>
    <style>
        /* Reset CSS */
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

        /* Konten Utama (Layout Grid Form & Info Akun) */
        .main-content {
            flex: 1;
            padding: 30px;
            background-color: #f7f3ec;
            overflow-y: auto;
            display: grid;
            grid-template-columns: 1fr 370px;
            gap: 25px;
            align-content: start;
        }
        .header-title {
            grid-column: span 2;
            margin-bottom: -5px;
        }
        .header-title h1 {
            font-size: 24px;
            font-weight: bold;
            color: #2c221e;
        }

        /* Notifikasi Sukses / Error */
        .alert-success {
            grid-column: span 2;
            background-color: #d4edda;
            color: #155724;
            padding: 12px 15px;
            border-radius: 6px;
            font-size: 13px;
            border: 1px solid #c3e6cb;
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

        /* Kotak Form Ganti Password */
        .form-card {
            background: #fff;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.04);
            border: 1px solid #e8e0d5;
        }
        .form-group {
            margin-bottom: 16px;
        }
        .form-group label {
            display: block;
            font-size: 13px;
            font-weight: bold;
            color: #2c221e;
            margin-bottom: 6px;
        }
        .form-group input {
            width: 100%;
            padding: 9px 12px;
            border: 1px solid #ccc;
            border-radius: 6px;
            font-size: 13px;
            background-color: #fff;
        }
        .btn-submit {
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
            margin-top: 5px;
        }
        .btn-submit:hover {
            background-color: #8c5022;
        }

        /* Kotak Informasi Akun Saat Ini */
        .info-card {
            background: #fff;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.04);
            border: 1px solid #e8e0d5;
            height: fit-content;
        }
        .info-card h3 {
            font-size: 16px;
            color: #2c221e;
            margin-bottom: 15px;
            padding-bottom: 8px;
            border-bottom: 2px solid #e8e0d5;
        }
        .info-group {
            margin-bottom: 12px;
        }
        .info-group label {
            display: block;
            font-size: 12px;
            color: #777;
            margin-bottom: 3px;
        }
        .info-value {
            display: block;
            padding: 8px 12px;
            background-color: #faf8f5;
            border: 1px dashed #dcd2c4;
            border-radius: 6px;
            font-size: 13px;
            font-weight: bold;
            color: #2c221e;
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
            <li><a href="daftar_pesanan.php">Daftar Pesanan</a></li>
            <li><a href="reset_password.php">Reset Password Pelanggan</a></li>
            <li><a href="ganti_password.php" class="active">Ganti Password</a></li>
        </ul>
        <a href="../manager/logout.php" class="logout-button">Keluar</a>
    </div>

    <!-- Konten Utama -->
    <div class="main-content">
        <div class="header-title">
            <h1>Ganti Password Akun</h1>
        </div>

        <!-- Notifikasi Pesan -->
        <?php if (!empty($pesan_sukses)): ?>
            <div class="alert-success"><?php echo $pesan_sukses; ?></div>
        <?php endif; ?>
        <?php if (!empty($pesan_error)): ?>
            <div class="alert-error"><?php echo $pesan_error; ?></div>
        <?php endif; ?>

        <!-- Form Ganti Password -->
        <div class="form-card">
            <form method="POST" action="">
                <div class="form-group">
                    <label for="password_lama">Password Lama:</label>
                    <input type="password" id="password_lama" name="password_lama" placeholder="Masukan Password Lama" required>
                </div>
                <div class="form-group">
                    <label for="password_baru">Password Baru:</label>
                    <input type="password" id="password_baru" name="password_baru" placeholder="Masukan Password Baru" required>
                </div>
                <div class="form-group">
                    <label for="konfirmasi_password">Konfirmasi Password Baru:</label>
                    <input type="password" id="konfirmasi_password" name="konfirmasi_password" placeholder="Ulangi Password Baru" required>
                </div>
                <button type="submit" class="btn-submit">Perbarui Password</button>
            </form>
        </div>

        <!-- Kartu Informasi Akun Saat Ini -->
        <div class="info-card">
            <h3>Akun Saat Ini</h3>
            <div class="info-group">
                <label>Username:</label>
                <span class="info-value"><?php echo htmlspecialchars($data_user['username']); ?></span>
            </div>
            <div class="info-group">
                <label>Password Saat Ini:</label>
                <span class="info-value"><?php echo htmlspecialchars($data_user['password']); ?></span>
            </div>
        </div>

    </div>

</body>
</html>