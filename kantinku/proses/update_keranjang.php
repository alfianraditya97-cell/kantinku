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

$aksi = $_POST['aksi'] ?? '';

if ($keranjang_id <= 0 || !in_array($aksi, ['tambah', 'kurang'])) {
    $_SESSION['pesan_keranjang'] = "Permintaan tidak valid.";
    header("Location: ../user/keranjang.php");
    exit;
}

// Ambil data produk dalam keranjang
$stmt = mysqli_prepare(
    $conn,
    "SELECT keranjang.jumlah, produk.stok
     FROM keranjang
     JOIN produk ON keranjang.produk_id = produk.id
     WHERE keranjang.id = ? AND keranjang.session_id = ?"
);

mysqli_stmt_bind_param($stmt, "is", $keranjang_id, $session_id);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$data = mysqli_fetch_assoc($result);

if (!$data) {
    $_SESSION['pesan_keranjang'] = "Produk tidak ditemukan.";
    header("Location: ../user/keranjang.php");
    exit;
}

$jumlah = (int) $data['jumlah'];
$stok = (int) $data['stok'];

if ($aksi === 'tambah') {

    if ($jumlah < $stok) {
        $jumlah++;
        $_SESSION['pesan_keranjang'] = "Jumlah produk berhasil ditambahkan.";
    } else {
        $_SESSION['pesan_keranjang'] = "Jumlah sudah mencapai batas stok.";
    }

} elseif ($aksi === 'kurang') {

    if ($jumlah > 1) {
        $jumlah--;
        $_SESSION['pesan_keranjang'] = "Jumlah produk berhasil dikurangi.";
    } else {
        $_SESSION['pesan_keranjang'] = "Jumlah minimal produk adalah 1.";
    }
}

// Update database
$stmt_update = mysqli_prepare(
    $conn,
    "UPDATE keranjang
     SET jumlah = ?
     WHERE id = ? AND session_id = ?"
);

mysqli_stmt_bind_param(
    $stmt_update,
    "iis",
    $jumlah,
    $keranjang_id,
    $session_id
);

mysqli_stmt_execute($stmt_update);

header("Location: ../user/keranjang.php");
exit;
?>