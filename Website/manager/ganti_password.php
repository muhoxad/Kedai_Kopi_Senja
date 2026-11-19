<?php
session_start();
require_once 'koneksi.php';  //menghubungkan ke data base

//memastikan halaman ini untuk manager
if (!isset($_SESSION['username']) || $_SESSION['peran'] !== 'Manajer') {
    header("Location: login.php");
    exit();
}

$username_aktif = $_SESSION['username'];
$pesan_sukses = "";
$pesan_error = "";

// mengambil data user yang sedang login
$query_user = "SELECT * FROM pengguna WHERE username = '$username_aktif' LIMIT 1";
$result_user = mysqli_query($database, $query_user);
$data_user = mysqli_fetch_assoc($result_user);

//proses tombol perbarui password
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $password_lama_input = $_POST['password_lama'];
    $password_baru = $_POST['password_baru'];
    $konfirmasi_password = $_POST['konfirmasi_password'];

    //mengecek apakah password lama sedang di input sesuai dengan database
    if ($password_lama_input !== $data_user['password']) {
        $pesan_error = "Password lama yang anda masukan salah";
    } elseif ($password_baru !== $konfirmasi_password) {
        $pesan_error = "Konfirmasi password baru tidak cocok";
    } else {
        $query_update = "UPDATE pengguna SET password = '$password_baru' WHERE username = '$username_aktif'";
        $update_execute = mysqli_query($database, $query_update);

        if ($update_execute) {
            $pesan_sukses = "Password berhasil diperbarui";
            // refresh data user agar password ikut ter update
            $result_user = mysqli_query($database, $query_user);
            $data_user = mysqli_fetch_assoc($result_user);
        } else {
            $pesan_error = "Gagal memperbarui password: " . mysqli_error($database);
        }
    } 
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manager Kedai Kopi Senja</title>
    <style>
        /* Reset CSS & Styling Umum */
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
        /* Sidebar Navigasi */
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
        /* Konten Utama */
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
        /* Layout 2 Kolom (Form di Kiri, Info Password Lama di Sisi Kanan) */
        .content-wrapper {
            display: flex;
            gap: 20px;
            align-items: flex-start;
            flex-wrap: wrap;
        }
        .card {
            background-color: #fff;
            padding: 25px;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
            border: 1px solid #e8e0d5;
            flex: 1;
            min-width: 320px;
            max-width: 500px;
        }
        .info-card {
            background-color: #faf8f5;
            padding: 25px;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
            border: 1px solid #e8e0d5;
            width: 300px;
        }
        .info-card h3 {
            font-size: 16px;
            color: #2c221e;
            margin-bottom: 12px;
            border-bottom: 1px solid #e8e0d5;
            padding-bottom: 8px;
        }
        .info-item {
            margin-bottom: 12px;
            font-size: 14px;
            color: #555;
        }
        .info-item span {
            display: block;
            font-weight: bold;
            color: #2c221e;
            margin-top: 4px;
            background-color: #fff;
            padding: 8px 12px;
            border-radius: 6px;
            border: 1px dashed #b86b35;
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
        input[type="password"] {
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
    </style>
</head>
<body>
    <!-- tampilan sidebar -->
    <div class="sidebar">
        <div class="brand-header">
            <img src="../asset/logo_senja.png" alt="Logo Kedai Kopi Senja">
            <span>Manager Kopi</span>
        </div>
        <ul>
            <li><a href="menu.php">Menu</a></li>
            <li><a href="bahan.php">Bahan</a></li>
            <li><a href="stok_masuk.php">Stok Masuk</a></li>
            <li><a href="laporan_penjualan.php">Laporan Penjualan</a></li>
            <li><a href="bahan_menipis.php">Bahan Menipis</a></li>
            <li><a href="margin_menu.php">Margin Menu</a></li>
            <li><a href="ganti_password.php" class="active">Ganti Password</a></li>
        </ul>
        <a href="logout.php" class="logout-button">Keluar</a>
    </div>

    <!-- tampilan utama -->
    <div class="main-content">
        <div class="section-title">Ganti Password Akun</div>
    
    
        <div class="content-wrapper">
            <!-- ganti password -->
            <div class="card">
                <form action="" method="POST">
                    <div class="form-group">
                        <label for="password_lama">Password Lama:</label>
                        <input type="password" name="password_lama" id="password_lama" placeholder="Masukan Password Lama" required>
                    </div>
                    <div class="form-group">
                        <label for="password_baru">Password Baru:</label>
                        <input type="password" name="password_baru" id="password_baru" placeholder="Masukan Password Baru" required>
                    </div>
                    <div class="form-group">
                        <label for="konfirmasi_password">Konfirmasi Password Baru:</label>
                        <input type="password" name="konfirmasi_password" id="konfirmasi_password" placeholder="Ulangi Password Baru" required>
                    </div>
                    <div style="margin-top: 20px;">
                        <button type="submite" class="btn-submit">Perbarui Password</button>
                    </div>
                </form>
            </div>

            <!-- info akun lama saat ini -->
            <div class="info-card">
                <h3>Akun Saat Ini</h3>
                <div class="info-item">
                    Username:
                    <span><?php echo htmlspecialchars($data_user['username']); ?></span> 
                    <!-- menampilkan username dari database ke halaman -->
                </div>
                <div class="info-item">
                    Password Saat Ini:
                    <span><?php echo htmlspecialchars($data_user['password']); ?></span>
                    <!-- menampilkan password dari database ke halaman -->
                </div>
            </div>
        </div>
    </div>
    

    
</body>
</html>