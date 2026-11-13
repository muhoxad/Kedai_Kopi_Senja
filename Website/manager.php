<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manajer Senja</title>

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
            box-shadow: 2px 0 5px rgba(0, 0, 0, 0.1);
        }
        .brand-header {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 30px;
        }
        .brand-header img {
            width: 50px;
            height: 50px;
            object-fit: contain;
        }
        .brand-header span {
            font-size: 20px;
            font-weight: bold;
            color: #333;
        }
        .sidebar ui {
            list-style-type: none;
        }
        .sidebar li {
            margin-bottom: 15px;
        }
        .sidebar a {
            text-decoration: none;
            color: #ffffff;
            font-size: 16px;
            transition: color 0.3s;
        }
        .sidebar a:hover {
            color: #007BFF;
        }
        .logout-button {
            display: block;
            margin-top: 20px;
            padding: 10px;
            background-color: #ff4d4d;
            color: #fff;
            text-align: center;
            border-radius: 5px;
            text-decoration: none;
            transition: background-color 0.3s;
        }
        .logout-button:hover {
            background-color: #ff1a1a;
        }
        .main-content {
            flex: 1;
            padding: 30px;
            background-color: #f7f3ec;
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
            color: #333;
        }
        .info_card {
            background-color: #fff;
            padding: 15px;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            margin-bottom: 20px;
            color: #555;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            background-color: #fff;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
        }
        th, td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }
        th {
            background-color: #f2f2f2;
            color: #333;
        }
        .btn-table {
            padding: 8px 12px;
            background-color: #007BFF;
            color: #fff;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            transition: background-color 0.3s;
        }

        
    </style>
</head>
<body>
    <!-- //tampilan sidebar -->
    <div class="sidebar">
        <div class="brand-header">
            <img src="asset/logo_senja.png" alt="Logo Kedai Kopi Senja" class="logo">
            <span>Manager Senja</span>
        </div>

        <ui> 
            <li><a href="manager.php">Menu</a></li>
            <li><a href="bahan.php">Bahan</a></li>
            <li><a href="stok.php">Stok Menu</a></li>
            <li><a href="laporan.php">Laporan Penjualan</a></li>
            <li><a href="bahan_menipis.php">Bahan Menipis</a></li>
            <li><a href="margin_menu.php">Margin Menu</a></li>
            <li><a href="ganti_password.php">Ganti Password</a></li>
        </ui>
        <a href="logout.php" class="logout-button">Logout</a>
    </div>

    <div class="main-content">
        <div class="header-top">
            <div class="section-title">Bahan dan Harga Supplier</div>
        </div>
        
        <div class="info_card">
            Harga per satuan,terakhir diperbarui pada tanggal 13 september 2026
        </div>
        
        <table>
            <thead>
                <tr>
                    <th>Bahan</th>
                    <th>Satuan Dasar</th>
                    <th>Harga/Satuan</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td><strong>Biji Kopi</strong></td>
                    <td>g</td>
                    <td>Rp 160</td>
                    <td><button class="btn-table">Ubah</button></td>
                </tr>
                <tr>
                    <td><strong>Susu UHT</strong></td>
                    <td>ml</td>
                    <td>Rp 18</td>
                    <td><button class="btn-table">Ubah</button></td>
                </tr>
            </tbody>
        </table>
    </div>
    
    

</body>
</html>