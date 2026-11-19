<?php
session_start();
require_once 'koneksi.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = trim ($_POST['username']);
    $password = trim ($_POST['password']);
    // mengambil data dari database untuk memverifikasi login
    $query = "SELECT * FROM pengguna WHERE username = '$username' AND password = '$password'";
    $hasil = mysqli_query($database, $query);

    // simpan data pengguna ke dalam session jika login berhasil
    if (mysqli_num_rows($hasil) === 1) {
        $row = mysqli_fetch_assoc($hasil);

        if ($password === $row['password']) {
            $_SESSION['username'] = $row['username'];
            $_SESSION['peran'] = $row['peran'];

            if ($row['peran'] === 'Kasir') {
                header("Location: ../kasir/buat_pesanan.php");
                exit();
            }elseif ($row['peran'] === 'Manajer') {
                header("Location: menu.php");
                exit();
            }
        } else {
            $error_message = "Password anda salah";
        }
    } else {
        $error_message = "Username tidak ditemukan";

    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kedai kopi Senja</title>

    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            
        }
        body {
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
            background-color: #f7f3ec;
        }
        .login-card {
            background-color: #fff;
            padding: 40px;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
            width: 370px;
            text-align: center;
        }
        .brand-header {
            display: flex;
            align-items: center;
            gap: 7px;
            margin-bottom: 25px;
        }
        .brand-header img {
            width: 40px;
            height: 40px;
            object-fit: contain;
        }
        .brand-header h2 {
            font-size: 18px;
            color: #333;
        }
        h2.title {
            font-size: 26px;
            color: #1a1a1a;
            margin-bottom: 24px;
        }
        .form-group {
            margin-bottom: 15px;
            text-align: left;
        }
        .form-group label {
            display: block;
            margin-bottom: 5px;
            color: #333;
        }
        .form-group input {
            width: 100%;
            padding: 8px;
            border: 1px solid #ccc;
            border-radius: 5px;
        }
        .btn-submite {
            width: 100%;
            padding: 10px;
            background-color: #a05929;
            color: #fff;
            border: none;
            border-radius: 5px;
            cursor: pointer;
        }
        
    </style>


</head>
<body>
    <center>
    <div class="login-card">
        <div class="brand-header">
            <img src="../asset/logo_senja.png" alt="Logo Senja">
            <h2>Kedai Kopi Senja</h2>
        </div>

        <h2 class="title">Login</h2>

        <form action="" method="POST">
            <div class="form-group">
            <label for="username">Username:</label>
            <input type="text" id="username" name="username" placeholder="Enter your username" required>
            <br><br>
            </div>
            <div class="form-group">
            <label for="password">Password:</label>
            <input type="password" id="password" name="password" placeholder="Enter your password" required>
            <br><br>
            </div>
            <button type="submit" name="login" class="btn-submite">Login</button>
        </form>
    </div>
    </center>
</body>
</html>

