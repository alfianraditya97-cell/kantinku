<?php

$host = "127.0.0.1";
$user = "root";
$password = "";
$database = "kantinku_db";
$port = 8111;

$conn = mysqli_connect(
    $host,
    $user,
    $password,
    $database,
    $port
);

if (!$conn) {
    die("Koneksi database gagal: " . mysqli_connect_error());
}

?>