<?php
session_start();
include "../config/database.php";

if (!isset($_SESSION['cart_id'])) {
    header("Location: ../user/keranjang.php");
    exit;
}

$session_id = $_SESSION['cart_id'];

$keranjang_id = isset($_POST['keranjang_id'])
    ? (int) $_POST['keranjang_id']
    : 0;

if ($keranjang_id <= 0) {
    $_SESSION['pesan_keranjang'] = "Data produk tidak valid.";
    header("Location: ../user/keranjang.php");
    exit;
}

$stmt = mysqli_prepare(
    $conn,
    "DELETE FROM keranjang
     WHERE id = ? AND session_id = ?"
);

mysqli_stmt_bind_param(
    $stmt,
    "is",
    $keranjang_id,
    $session_id
);

mysqli_stmt_execute($stmt);

if (mysqli_stmt_affected_rows($stmt) > 0) {
    $_SESSION['pesan_keranjang'] = "Produk berhasil dihapus.";
} else {
    $_SESSION['pesan_keranjang'] = "Produk tidak ditemukan.";
}

header("Location: ../user/keranjang.php");
exit;
?>