<?php
$host = "localhost";
$user = "root";
$pass = "";
$db   = "db_kedai_kopi_senja";

$database =  mysqli_connect($host, $user, $pass, $db);

if (!$database) {
    die("Koneksi gagal: " . mysqli_connect_error());
}

// supplier API kedai kopi senja
define('SUPPLIER_API_KEY', 'lVWMc6V2SXhkeXjRMioax61WUuRhy2VW');
define('SUPPLIER_API_URL', 'https://ukksmkn1katapang.next-it.co.id/kafe/harga-bahan');

?>
