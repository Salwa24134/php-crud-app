<?php
// db.php
$host = 'localhost';
$user = 'root';
$pass = '';
$dbname = 'db_crud_example';

$conn = mysqli_connect($host, $user, $pass, $dbname);

if (!$conn) {
    die('Koneksi gagal: ' . mysqli_connect_error());
}

// set charset agar utf8
mysqli_set_charset($conn, "utf8mb4");
?>
