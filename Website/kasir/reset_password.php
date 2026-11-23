<?php
// 1. Mulai sesi & hubungkan ke database
session_start();
include '../manager/koneksi.php';

// 2. Cek apakah sudah login sebagai Kasir
if (!isset($_SESSION['username']) || $_SESSION['peran'] !== 'Kasir') {
    header("Location: login.php");
    exit();
}

$pesan = "";
$error = "";
$password_sementara = "";

// 3. Logika pencarian pelanggan berdasarkan Nomor HP
$data_pelanggan = null;
if (isset($_POST['cari_pelanggan'])) {
    $nomor_hp = mysqli_real_escape_string($database, $_POST['nomor_hp']);
    $query = mysqli_query($database, "SELECT * FROM pelanggan WHERE nomor_hp = '$nomor_hp'");
    
    if (mysqli_num_rows($query) > 0) {
        $data_pelanggan = mysqli_fetch_assoc($query);
    } else {
        $error = "Pelanggan dengan Nomor HP tersebut tidak ditemukan!";
    }
}

// 4. Logika tombol reset: Generate password sementara otomatis (misal: Senja123)
if (isset($_POST['proses_reset'])) {
    $id_pelanggan = intval($_POST['id_pelanggan']);
    
    // Generate password sementara secara otomatis
    $password_sementara = "Senja" . rand(100, 999); 
    
    // Simpan password sementara ke database
    $update = mysqli_query($database, "UPDATE pelanggan SET password = '$password_sementara' WHERE id = $id_pelanggan");
    
    if ($update) {
        $pesan = "Password berhasil direset! Berikan password sementara di bawah ini ke pelanggan.";
        // Ambil ulang data pelanggan agar tetap tampil
        $query_ulang = mysqli_query($database, "SELECT * FROM pelanggan WHERE id = $id_pelanggan");
        $data_pelanggan = mysqli_fetch_assoc($query_ulang);
    } else {
        $error = "Gagal mereset password!";
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kasir Kopi - Reset Password Pelanggan</title>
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
        .sidebar-category {
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: 1px;
            color: #9e8e86;
            margin-bottom: 10px;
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
            margin-bottom: 20px;
        }
        .form-group {
            margin-bottom: 15px;
        }
        .form-group label {
            display: block;
            font-size: 14px;
            font-weight: bold;
            color: #2c221e;
            margin-bottom: 5px;
        }
        .form-group input {
            width: 100%;
            padding: 10px;
            border: 1px solid #ccc;
            border-radius: 6px;
            font-size: 14px;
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
            font-size: 14px;
        }
        .btn-primary:hover {
            background-color: #a05929;
        }
        .alert-success {
            background-color: #d4edda;
            color: #155724;
            padding: 10px 15px;
            border-radius: 6px;
            margin-bottom: 20px;
            font-size: 14px;
        }
        .alert-error {
            background-color: #f8d7da;
            color: #721c24;
            padding: 10px 15px;
            border-radius: 6px;
            margin-bottom: 20px;
            font-size: 14px;
        }
        .result-box {
            background-color: #faf8f5;
            padding: 15px;
            border-radius: 6px;
            border: 1px solid #e8e0d5;
            margin-top: 15px;
        }
        .temp-pass-display {
            background-color: #e8f4fd;
            border: 1px dashed #3498db;
            padding: 12px;
            border-radius: 6px;
            margin-top: 10px;
            font-size: 16px;
            color: #2980b9;
            font-weight: bold;
            text-align: center;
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
            <li><a href="buat_pesanan.php">Buat Pesanan</a></li>
            <li><a href="daftar_pesanan.php">Daftar Pesanan</a></li>
            <li><a href="reset_password_pelanggan.php" class="active">Reset Password Pelanggan</a></li>
            <li><a href="ganti_password.php">Ganti Password</a></li>
        </ul>
        <a href="../manager/logout.php" class="logout-button">Keluar</a>
    </div>

    <div class="main-content">
        <div class="section-title">Reset Password Pelanggan</div>

        <?php if (!empty($pesan)): ?>
            <div class="alert-success"><?php echo $pesan; ?></div>
        <?php endif; ?>

        <?php if (!empty($error)): ?>
            <div class="alert-error"><?php echo $error; ?></div>
        <?php endif; ?>

        <div class="card">
            <form action="" method="POST">
                <div class="form-group">
                    <label for="nomor_hp">Cari Berdasarkan Nomor HP:</label>
                    <input type="text" name="nomor_hp" id="nomor_hp" placeholder="Masukkan nomor HP pelanggan..." required>
                </div>
                <button type="submit" name="cari_pelanggan" class="btn-primary">Cari Pelanggan</button>
            </form>

            <?php if ($data_pelanggan): ?>
                <div class="result-box">
                    <p style="margin-bottom: 10px; font-size: 14px;"><strong>Akun Ditemukan - No HP:</strong> <?php echo htmlspecialchars($data_pelanggan['nomor_hp']); ?></p>
                    
                    <?php if (!empty($password_sementara)): ?>
                        <div class="temp-pass-display">
                            Password Sementara: <?php echo $password_sementara; ?>
                        </div>
                    <?php else: ?>
                        <form action="" method="POST">
                            <input type="hidden" name="id_pelanggan" value="<?php echo $data_pelanggan['id']; ?>">
                            <!-- Menyertakan input nomor_hp agar form pencarian tidak hilang/tertutup -->
                            <input type="hidden" name="nomor_hp" value="<?php echo $data_pelanggan['nomor_hp']; ?>">
                            <button type="submit" name="proses_reset" class="btn-primary" style="background-color: #27ae60; width: 100%;">Generate Password Sementara</button>
                        </form>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

</body>
</html>